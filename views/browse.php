<?php
/** @var \App\Datasource\DataSource $ds @var \App\Policy\ColumnPolicy $policy
 *  @var array $whitelist @var string $db @var string $table @var array $conds
 *  @var array $config @var int $pageSize @var array $limits @var string $CSRF */
$allColsMeta = $ds->getColumns($db, $table);
$allCols = array_map(fn($c) => $c['name'], $allColsMeta);
$dispCols = array_values(array_filter($allColsMeta, fn($c) => $policy->isExportable($c['name']))); // blocked di-drop
$ops = \App\Query\OperatorAllowlist::OPERATORS; // single source of truth
$filterableCols = array_values(array_filter($allCols, fn($c) => $policy->classify($c) !== 'blocked'));

$isBig = $ds->isBigTable($db, $table);
$bigUnfiltered = $isBig && empty($conds);

$dispColNames = array_map(fn($c) => $c['name'], $dispCols);
$rows = $bigUnfiltered ? $ds->browseColumns($db, $table, $dispColNames, [], $pageSize) : $ds->browseColumns($db, $table, $dispColNames, $conds, $pageSize);
$exportDisabled = (count($rows) === 0) || $bigUnfiltered;

// prefill 3 slot kondisi
$slots = [];
for ($i = 0; $i < 3; $i++) $slots[$i] = $conds[$i] ?? ['col' => $filterableCols[0] ?? '', 'op' => '=', 'val' => ''];

// query preview (display only)
$selCols = implode(', ', array_map(fn($c) => $c['name'], $dispCols));
$where = $conds ? ' WHERE ' . implode(' AND ', array_map(fn($c) => $c['op'] === 'IS NULL' ? "{$c['col']} IS NULL" : "{$c['col']} {$c['op']} " . (is_array($c['val']) ? '' : $c['val']), $conds)) : '';
$qprev = "SELECT $selCols FROM {$db}.{$table}{$where} LIMIT {$pageSize};";
?>

<!-- FILTER -->
<form class="toolbar" method="get">
  <input type="hidden" name="db" value="<?= e($db) ?>">
  <input type="hidden" name="table" value="<?= e($table) ?>">
  <input type="hidden" name="tab" value="browse">
  <input type="hidden" name="ps" value="<?= (int)$pageSize ?>">
  <div class="toolbar-top"><h4>Filter terstruktur</h4><span class="and">AND saja</span>
    <span style="margin-left:auto;font-size:11.5px;color:#64748b">tanpa raw SQL · operator dari allowlist</span></div>
  <?php foreach ($slots as $i => $cnd): ?>
    <div class="fcond">
      <span class="andlabel"><?= $i === 0 ? 'WHERE' : 'AND' ?></span>
      <select class="col" name="cond_col[]">
        <option value="">— kolom —</option>
        <?php foreach ($filterableCols as $fc): ?><option <?= $cnd['col']===$fc?'selected':'' ?>><?= e($fc) ?></option><?php endforeach; ?>
      </select>
      <select class="op" name="cond_op[]"><?php foreach ($ops as $o): ?><option <?= $cnd['op']===$o?'selected':'' ?>><?= e($o) ?></option><?php endforeach; ?></select>
      <input class="val" name="cond_val[]" value="<?= e(is_array($cnd['val'])?'':$cnd['val']) ?>" placeholder="nilai (kosong = abaikan)">
    </div>
  <?php endforeach; ?>
  <div class="toolbar-actions">
    <span style="font-size:11.5px;color:#64748b">3 slot kondisi (kosong diabaikan server-side)</span>
    <span style="flex:1"></span>
    <a class="btn" href="?db=<?= e(rawurlencode($db)) ?>&table=<?= e(rawurlencode($table)) ?>&tab=browse">Reset</a>
    <button class="btn btn-primary" type="submit">Terapkan filter</button>
  </div>
</form>

<!-- QUERY PREVIEW (display only) -->
<div class="qprev">
  <span class="lock">🔒</span>
  <div style="white-space:pre-wrap;flex:1"><?= e($qprev) ?></div>
  <span class="tagro">Preview query otomatis — bukan input SQL</span>
</div>

<?php if ($bigUnfiltered): ?>
<div class="warn">
  <span class="wic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span>
  <div><h4>Tabel besar — gunakan filter spesifik</h4>
    <p>Untuk menjaga performa, gunakan filter pada kolom ber-index:</p>
    <div class="cols">RegID · NoReg · MEDRECID/NoRM · Tanggal · DepartemenID</div>
    <p style="margin-top:4px">Tampilan dibatasi <?= (int)$pageSize ?> baris pertama. <b>Export CSV dinonaktifkan</b> sampai filter diterapkan.</p>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="metastrip">
    <span class="limit">Menampilkan <b><?= count($rows) ?></b> baris · ter-limit (browse maks <b><?= (int)$limits['browse_hard_cap'] ?></b>)</span>
    <form method="get" class="ps" style="margin:0">
      <input type="hidden" name="db" value="<?= e($db) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="tab" value="browse">
      <?php foreach ($conds as $c): ?>
        <input type="hidden" name="cond_col[]" value="<?= e($c['col']) ?>"><input type="hidden" name="cond_op[]" value="<?= e($c['op']) ?>"><input type="hidden" name="cond_val[]" value="<?= e(is_array($c['val'])?'':$c['val']) ?>">
      <?php endforeach; ?>
      Page size
      <select name="ps" onchange="this.form.submit()">
        <?php foreach ($limits['page_size_options'] as $opt): ?><option <?= $pageSize===$opt?'selected':'' ?>><?= $opt ?></option><?php endforeach; ?>
      </select>
    </form>
    <span class="legend"><span>👁 NIK/NoKA visible (diaudit)</span><span>🔒 alamat/HP/email masked</span></span>
    <span class="right">
      <button class="btn btn-primary" <?= $exportDisabled ? 'disabled' : '' ?> onclick="dbxOpenExport()"
        title="<?= $bigUnfiltered ? 'Terapkan filter dulu untuk mengaktifkan export' : (count($rows)===0 ? 'Belum ada data' : 'Export hasil terfilter ke CSV') ?>">
        <span class="ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg></span>
        Export CSV
      </button>
    </span>
  </div>

  <?php if (count($rows) === 0): ?>
    <div class="state empty"><div class="ico" style="font-size:24px">🔍</div>
      <h3>Tidak ada data yang cocok</h3><p>Coba ubah nilai filter atau kurangi kondisi.</p>
      <a class="btn" href="?db=<?= e(rawurlencode($db)) ?>&table=<?= e(rawurlencode($table)) ?>&tab=browse">Reset filter</a>
    </div>
  <?php else: ?>
    <div class="gridwrap"><table class="grid">
      <thead><tr><?php foreach ($dispCols as $c):
          $k = $policy->classify($c['name']);
          $fl = $k === 'masked' ? ' 🔒' : ($k === 'identifier' ? ' 👁' : '');
      ?><th><?= e($c['name']) . $fl ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><?php foreach ($dispCols as $c):
            $name = $c['name']; $val = $r[$name] ?? null; $k = $policy->classify($name);
            if ($policy->isMasked($name)) { echo '<td class="cell-mask">' . e($policy->maskValue($name, (string)$val)) . '</td>'; }
            elseif ($k === 'identifier') { echo '<td class="cell-id">' . e($val) . '</td>'; }
            elseif (in_array($name, ['status','status_bayar','status_klaim'], true)) {
                $cls = ['open'=>'pill-open','closed'=>'pill-closed','pending'=>'pill-pending','void'=>'pill-void','paid'=>'pill-open','approved'=>'pill-open'][$val] ?? 'pill-closed';
                echo '<td><span class="pill ' . $cls . '">' . e($val) . '</span></td>';
            } else { echo '<td>' . e($val) . '</td>'; }
        endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="pager">
      <span class="pno">1</span>
      <span class="pinfo">menampilkan <?= count($rows) ?> baris</span>
      <span class="note">tanpa total absolut · tidak ada COUNT(*) penuh</span>
    </div>
  <?php endif; ?>
</div>
