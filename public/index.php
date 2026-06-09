<?php
declare(strict_types=1);

use App\Auth\ItAdminGuard;
use App\Audit\AuditLogger;
use App\Audit\OrgMapper;
use App\Policy\ColumnPolicy;
use App\Query\IdentifierWhitelist;
use App\Query\OperatorAllowlist;
use App\Search\SearchToFilter;
use App\Export\CsvExporter;
use App\Audit\FilterSummary;
use App\Support\H;

[$config, $whitelist, $conn, $ROOT] = require dirname(__DIR__) . '/src/bootstrap.php';

session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$CSRF = $_SESSION['csrf'];

// ---- OTORISASI: satu level (keanggotaan IT Administrator). STUB di dummy. ----
if (!ItAdminGuard::authorize()) {
    http_response_code(403);
    echo '<h1>403</h1><p>Akses ditolak. Hanya grup IT Administrator.</p>';
    exit;
}
$user = ItAdminGuard::currentUser();

// ---- Konteks audit (asal organisasi = AUDIT-only, bukan hak akses) ----
$org = (new OrgMapper())->map($user['email'] ?? null, $user['username'] ?? null);
$site = $config['site'];
$auditCtx = [
    'username'          => $user['username'],
    'nama_lengkap'      => $user['nama_lengkap'],
    'user_origin'       => $org['user_origin'],
    'organization_type' => $org['organization_type'],
    'organization_name' => $org['organization_name'],
    'group_level'       => $user['group_level'] ?? 'IT Administrator',
    'ip'                => $_SERVER['REMOTE_ADDR'] ?? '',
    // Site / connection profile (untuk akuntabilitas lintas RS/lingkungan)
    'site_code'         => $site['site_code'],
    'site_name'         => $site['site_name'],
    'environment_type'  => $site['environment_type'],
    'connection_label'  => $site['connection_label'],
    'db_name'           => $site['db_name'],
    'datasource'        => $config['datasource'],
];

$ds     = dbx_datasource($config, $whitelist, $conn);
$policy = new ColumnPolicy($whitelist);
$idw    = new IdentifierWhitelist($whitelist);
$audit  = new AuditLogger($config['audit']);

// ---- Routing ----
$db     = isset($_GET['db'])    ? (string)$_GET['db']    : '';
$table  = isset($_GET['table']) ? (string)$_GET['table'] : '';
$tab    = isset($_GET['tab'])   ? (string)$_GET['tab']   : 'struktur';
$action = isset($_GET['action'])? (string)$_GET['action']: '';

// Validasi db/table terhadap whitelist (server-side)
if ($db !== '' && !$idw->isDatabaseAllowed($db)) { $db = ''; $table = ''; }
if ($table !== '' && !$idw->isTableAllowed($db, $table)) { $table = ''; }

// Helper: ambil kondisi filter dari request (cond_col[],cond_op[],cond_val[])
function dbx_conditions_from_request(): array {
    $cols = $_REQUEST['cond_col'] ?? [];
    $ops  = $_REQUEST['cond_op']  ?? [];
    $vals = $_REQUEST['cond_val'] ?? [];
    $out = [];
    for ($i = 0; $i < count($cols); $i++) {
        $col = trim((string)($cols[$i] ?? ''));
        if ($col === '') continue; // slot kosong diabaikan
        $op = (string)($ops[$i] ?? '=');
        // CATATAN: operator invalid TIDAK dibuang di sini — diteruskan ke validator agar -> 422.
        $val = $vals[$i] ?? '';
        if ($op !== 'IS NULL' && trim((string)$val) === '') continue;
        $out[] = ['col' => $col, 'op' => $op, 'val' => $val];
    }
    return $out;
}

/**
 * P2/P5 — Validasi kondisi (server-side). Mengembalikan null bila aman, atau
 * ['code'=>..., 'col'=>...] bila harus ditolak 422.
 *  - kolom harus ada di skema tabel (dan nama aman)
 *  - operator harus allowlist
 *  - kolom TIDAK boleh classified 'blocked' (cegah side-channel via filter)
 *  - tabel besar: LIKE leading wildcard '%term%' ditolak (risiko full scan); 'term%' boleh
 */
function dbx_validate_conditions(array $conds, array $allCols, ColumnPolicy $policy, bool $isBig): ?array {
    foreach ($conds as $c) {
        $col = (string)$c['col']; $op = (string)$c['op'];
        if (!OperatorAllowlist::isAllowed($op)) return ['code' => 'operator_not_allowed', 'col' => $col];
        if (!preg_match('/^[A-Za-z0-9_]+$/', $col) || !in_array($col, $allCols, true))
            return ['code' => 'unknown_column', 'col' => $col];
        if ($policy->classify($col) === 'blocked') return ['code' => 'blocked_column', 'col' => $col];
        if ($isBig && $op === 'LIKE') {
            $v = is_array($c['val']) ? '' : (string)$c['val'];
            if ($v !== '' && $v[0] === '%') return ['code' => 'leading_wildcard_big_table', 'col' => $col];
        }
    }
    return null;
}

function dbx_422(array $err): void {
    $map = [
        'operator_not_allowed'        => 'Operator tidak diizinkan.',
        'unknown_column'              => 'Kolom tidak dikenal pada tabel ini.',
        'blocked_column'              => 'Kolom diblokir tidak dapat digunakan sebagai filter.',
        'leading_wildcard_big_table'  => 'Pada tabel besar, pencarian "mengandung" (%term%) tidak diizinkan; gunakan awalan (term%).',
    ];
    http_response_code(422);
    $msg = $map[$err['code']] ?? 'Kondisi filter ditolak.';
    echo $msg . ' [' . H::esc($err['col']) . ']';
}

// ====== EXPORT (server-side enforcement) ======
if ($action === 'export' && $table !== '') {
  try {
    // CSRF wajib (acceptance T12)
    if (($_POST['csrf'] ?? '') !== $CSRF) { http_response_code(400); echo 'CSRF invalid'; exit; }

    $allCols    = array_map(fn($c) => $c['name'], $ds->getColumns($db, $table));
    $exportCols = array_values(array_filter($allCols, fn($c) => $policy->isExportable($c))); // blocked di-drop
    $conds      = dbx_conditions_from_request();

    $rowsReq = (int)($_POST['rows'] ?? 100);
    $maxRows = (int)$config['export']['max_rows'];
    $rowOpts = $config['export']['row_options'];
    $limit   = in_array($rowsReq, $rowOpts, true) ? $rowsReq : 100;
    if ($limit > $maxRows) $limit = $maxRows; // ceiling 1000

    $reason = trim((string)($_POST['reason'] ?? ''));
    $isBig  = $ds->isBigTable($db, $table);

    // Pre-write audit (filter_summary AMAN; reason dipotong ≤255)
    $gid = $audit->exportAttempt($auditCtx, [
        'db_name' => $db, 'table_name' => $table,
        'filter_summary' => FilterSummary::safe($conds, $policy),
        'columns_exported' => implode(',', $exportCols),
        'row_count' => $limit, 'file_format' => 'CSV',
        'nik_noka_included' => (int)(in_array('NIK', $exportCols, true) || in_array('NoKA', $exportCols, true)),
        'reason_text' => FilterSummary::reason($reason),
    ]);

    // P2/P5 — validasi kondisi (kolom blocked/unknown/operator/leading-wildcard) -> 422
    if ($err = dbx_validate_conditions($conds, $allCols, $policy, $isBig)) {
        $audit->exportFailed($auditCtx, $gid, $err['code'], ['column' => $err['col']]);
        dbx_422($err); exit;
    }
    // Penegakan server-side lain:
    if ($config['export']['require_reason'] && $reason === '') {
        $audit->exportFailed($auditCtx, $gid, 'reason_required');
        http_response_code(422); echo 'Alasan/Keperluan Export wajib diisi.'; exit;
    }
    if ($isBig && empty($conds) && $config['export']['require_filter_for_big_tables']) {
        $audit->exportFailed($auditCtx, $gid, 'filter_required_big_table');
        http_response_code(422); echo 'Tabel besar wajib difilter sebelum export.'; exit;
    }
    // Policy per-environment untuk tabel KECIL tanpa filter:
    //  - operational: WAJIB filter (semua export) -> tolak
    //  - dummy/replica: boleh tanpa filter (mengikuti allow_unfiltered_small_tables)
    if (!$isBig && empty($conds)) {
        $isOperational = !empty($config['site']['is_operational']);
        $allowSmall = ($config['export']['allow_unfiltered_small_tables'] ?? true);
        if ($isOperational) {
            $audit->exportFailed($auditCtx, $gid, 'filter_required_operational');
            http_response_code(422); echo 'Lingkungan operasional: semua export wajib menyertakan minimal 1 filter.'; exit;
        }
        if (!$allowSmall) {
            $audit->exportFailed($auditCtx, $gid, 'filter_required_small_table');
            http_response_code(422); echo 'Export tanpa filter tidak diizinkan oleh kebijakan saat ini.'; exit;
        }
    }

    // P3 — hanya SELECT kolom exportable (blocked tidak pernah ikut SELECT)
    $rows = $ds->browseColumns($db, $table, $exportCols, $conds, $limit);
    $exporter = new CsvExporter($policy, $config['csv']);
    $csv = $exporter->build($exportCols, $rows);
    $fname = $exporter->filename($user['username'], $table);

    // P7 — fail-closed: sukses audit HARUS tertulis sebelum file diserahkan
    $audit->exportSuccess($auditCtx, $gid, ['row_count' => count($rows)]);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    echo $csv;
    exit;
  } catch (\Throwable $e) {
    // Audit gagal (mis. file tak bisa ditulis) -> JANGAN serahkan file. Fail-closed.
    if (!headers_sent()) http_response_code(503);
    error_log('[DBX export fail-closed] ' . $e->getMessage());
    echo 'Export dibatalkan: audit tidak dapat ditulis (fail-closed). Coba lagi atau hubungi admin.';
    exit;
  }
}

// ====== Tab Cari -> bangun kondisi -> tampilkan Browse ======
$conds = [];
if ($table !== '') {
    if (($_GET['from'] ?? '') === 'cari') {
        $quick = [];
        foreach (array_merge(SearchToFilter::QUICK_IDENT, ['nama_pasien','nama','Tanggal_from','Tanggal_to']) as $f) {
            if (isset($_GET['q_' . $f])) $quick[$f] = (string)$_GET['q_' . $f];
        }
        $conds = SearchToFilter::toConditions($quick, dbx_conditions_from_request());
        $tab = 'browse';
    } elseif ($tab === 'browse') {
        $conds = dbx_conditions_from_request();
    }
    // P2/P5 — validasi server-side (blocked/unknown/operator/leading-wildcard) -> 422
    if ($conds) {
        $allCols = array_map(fn($c) => $c['name'], $ds->getColumns($db, $table));
        if ($err = dbx_validate_conditions($conds, $allCols, $policy, $ds->isBigTable($db, $table))) {
            dbx_422($err); exit;
        }
    }
}

// audit akses (browse/struktur/index/filter) — filter_summary AMAN (P4)
if ($table !== '') {
    $audit->logAccess($auditCtx, $conds ? 'filter' : $tab, [
        'db_name' => $db, 'table_name' => $table, 'filter_summary' => FilterSummary::safe($conds, $policy),
    ]);
}

// ---- Render ----
$VIEW = compact('config','whitelist','ds','policy','idw','db','table','tab','conds','user','org','CSRF');
require $ROOT . '/views/layout.php';
