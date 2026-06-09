<?php
/** @var array $config @var array $whitelist @var \App\Datasource\DataSource $ds
 *  @var \App\Policy\ColumnPolicy $policy @var \App\Query\IdentifierWhitelist $idw
 *  @var string $db @var string $table @var string $tab @var array $conds
 *  @var array $user @var array $org @var string $CSRF */
if (!function_exists('e')) { function e($v){ return \App\Support\H::esc($v); } }

$site = $site ?? ($config['site'] ?? []);
$envType  = $site['environment_type'] ?? 'dummy';
$isOper   = !empty($site['is_operational']);
$envBadge = ['dummy' => 'DUMMY', 'replica' => 'REPLICA', 'operational' => 'OPERATIONAL'][$envType] ?? strtoupper($envType);
$envClass = $isOper ? 'env-oper' : ($envType === 'replica' ? 'env-replica' : 'env-dummy');
$dsTag    = $config['datasource'] === 'mysqli' ? 'mysqli (4B)' : 'mock (4A)';
$limits = $config['limits'];
$pageSize = isset($_GET['ps']) && in_array((int)$_GET['ps'], $limits['page_size_options'], true)
    ? (int)$_GET['ps'] : $limits['default_page_size'];
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HIS DB Explorer — View-Only (<?= e($envBadge) ?>)</title>
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<?php ?>
<div class="env-banner <?= $envClass ?>" role="<?= $isOper ? 'alert' : 'note' ?>">
  <b class="env-badge"><?= e($envBadge) ?></b>
  <span class="env-site"><?= e($site['site_code']) ?> · <?= e($site['site_name']) ?></span>
  <span class="env-conn"><?= e($site['connection_label']) ?> · db: <?= e($site['db_name']) ?> · <?= e($dsTag) ?></span>
  <?php if ($isOper): ?>
    <span class="env-warn">⚠ LINGKUNGAN OPERASIONAL — semua export WAJIB filter. Bertindak hati-hati.</span>
  <?php else: ?>
    <span class="env-note">Lingkungan non-operasional · read-only · otorisasi: keanggotaan IT Administrator (satu level)</span>
  <?php endif; ?>
</div>
<style>
  .env-banner{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:8px 16px;font-size:12px;border-bottom:1px solid rgba(0,0,0,.08)}
  .env-banner .env-badge{font-weight:800;letter-spacing:.5px;padding:2px 8px;border-radius:5px}
  .env-banner .env-site{font-weight:600}
  .env-banner .env-conn{color:#475569;font-family:var(--mono,monospace);font-size:11px}
  .env-dummy{background:#ecfeff;color:#155e75}.env-dummy .env-badge{background:#06b6d4;color:#fff}
  .env-replica{background:#eff6ff;color:#1e3a8a}.env-replica .env-badge{background:#3b82f6;color:#fff}
  .env-oper{background:#fef2f2;color:#7f1d1d;border-bottom:2px solid #dc2626}
  .env-oper .env-badge{background:#dc2626;color:#fff}
  .env-oper .env-warn{font-weight:700;color:#b91c1c}
</style>

<?php require __DIR__ . '/partials/topbar.php'; ?>

<div class="shell">
  <?php require __DIR__ . '/partials/sidebar.php'; ?>
  <main class="main">
    <?php
    if ($db === '') {
        require __DIR__ . '/landing.php';
    } else {
        if ($table === '') {
            require __DIR__ . '/pick_table.php';
        } else {
            require __DIR__ . '/partials/tabs.php';
            echo '<div class="content">';
            if ($tab === 'index')        require __DIR__ . '/indexes.php';
            elseif ($tab === 'cari')     require __DIR__ . '/search.php';
            elseif ($tab === 'browse')   require __DIR__ . '/browse.php';
            else                         require __DIR__ . '/structure.php';
            echo '</div>';
        }
    }
    ?>
  </main>
</div>

<?php if ($table !== '' && $tab === 'browse') require __DIR__ . '/partials/export_modal.php'; ?>

<script>
// JS minimal (vanilla) — interaksi UI saja; SEMUA guardrail ditegakkan server-side.
function dbxOpenExport(){var o=document.getElementById('exportOverlay');if(o)o.classList.add('show');}
function dbxCloseExport(){var o=document.getElementById('exportOverlay');if(o)o.classList.remove('show');}
document.addEventListener('input',function(ev){
  if(ev.target&&ev.target.id==='reason'){
    var b=document.getElementById('btnDownload'); if(b) b.disabled = ev.target.value.trim().length<3;
  }
});
document.addEventListener('click',function(ev){ if(ev.target&&ev.target.id==='exportOverlay') dbxCloseExport(); });
</script>
</body>
</html>
