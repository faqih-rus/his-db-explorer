<?php
/** @var \App\Datasource\DataSource $ds @var array $whitelist @var string $db @var string $table */
$allColsMeta = $ds->getColumns($db, $table);
$allCols = array_map(fn($c) => $c['name'], $allColsMeta);
$has = fn($c) => in_array($c, $allCols, true);
$ops = \App\Query\OperatorAllowlist::OPERATORS; // single source of truth
$filterableCols = array_values(array_filter($allCols, fn($c) => $policy->classify($c) !== 'blocked'));
$idxCols = [];
foreach ($ds->getIndexes($db, $table) as $ix) foreach (explode(',', $ix['cols']) as $cc) $idxCols[trim($cc)] = true;
$isBig = $ds->isBigTable($db, $table);

$quick = [
    'RegID' => 'RegID', 'NoReg' => 'NoReg', 'MEDRECID' => 'MEDRECID / NoRM',
    'NIK' => 'NIK', 'NoKA' => 'NoKA / BPJS', 'DepartemenID' => 'DepartemenID',
];
?>
<form method="get">
  <input type="hidden" name="db" value="<?= e($db) ?>">
  <input type="hidden" name="table" value="<?= e($table) ?>">
  <input type="hidden" name="from" value="cari">

  <div class="toolbar">
    <div class="toolbar-top"><h4>Pencarian Cepat Identitas</h4>
      <span style="margin-left:auto;font-size:11.5px;color:#64748b">tabel aktif saja · bukan SQL · hasil → Browse</span></div>
    <div class="qgrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">
      <?php foreach ($quick as $col => $label): if (!$has($col)) continue; $ix = isset($idxCols[$col]); ?>
        <div class="qf"><label><?= e($label) ?> <?php if ($ix): ?><span class="ixb">indexed</span><?php endif; ?></label>
          <input name="q_<?= e($col) ?>" placeholder="nilai persis" value="<?= e($_GET['q_'.$col] ?? '') ?>"></div>
      <?php endforeach; ?>

      <?php if ($has('nama_pasien')): $ixn = isset($idxCols['nama_pasien']); ?>
        <div class="qf"><label>Nama pasien — awalan nama <span class="pfxb">awalan · LIKE 'term%'</span></label>
          <input name="q_nama_pasien" placeholder="contoh: DIDIN" value="<?= e($_GET['q_nama_pasien'] ?? '') ?>">
          <span class="qcap">Memakai <b>awalan</b> agar dapat memakai index. "Mengandung" (<code>%term%</code>) = lanjutan / izin DBA (berisiko full scan).</span>
        </div>
      <?php endif; ?>

      <?php if ($has('Tanggal')): $ixt = isset($idxCols['Tanggal']); ?>
        <div class="qf"><label>Tanggal (rentang) <?php if ($ixt): ?><span class="ixb">indexed</span><?php endif; ?></label>
          <div class="qrange" style="display:flex;align-items:center;gap:6px">
            <input name="q_Tanggal_from" placeholder="dari (YYYY-MM-DD)" value="<?= e($_GET['q_Tanggal_from'] ?? '') ?>"><span>…</span>
            <input name="q_Tanggal_to" placeholder="sampai" value="<?= e($_GET['q_Tanggal_to'] ?? '') ?>">
          </div></div>
      <?php endif; ?>
    </div>

    <?php if ($isBig): ?>
    <div class="perfwarn" style="margin-top:10px">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      <span>Tabel besar: utamakan kolom <b>ber-index</b>. Nama memakai <b>awalan</b> (<code>term%</code>); pola "mengandung" (<code>%term%</code>) cenderung full scan.</span>
    </div>
    <?php endif; ?>
  </div>

  <div class="toolbar">
    <div class="toolbar-top"><h4>Pencarian Lanjutan</h4><span class="and">AND saja</span></div>
    <?php for ($i = 0; $i < 3; $i++): ?>
      <div class="fcond">
        <span class="andlabel"><?= $i === 0 ? 'WHERE' : 'AND' ?></span>
        <select class="col" name="cond_col[]"><option value="">— kolom —</option>
          <?php foreach ($filterableCols as $fc): ?><option><?= e($fc) ?></option><?php endforeach; ?></select>
        <select class="op" name="cond_op[]"><?php foreach ($ops as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select>
        <input class="val" name="cond_val[]" placeholder="nilai (kosong = abaikan)">
      </div>
    <?php endfor; ?>
    <div class="toolbar-actions">
      <span style="font-size:11.5px;color:#64748b">UX wrapper Structured Filter — guardrail sama</span>
      <span style="flex:1"></span>
      <button class="btn btn-primary" type="submit">Cari Data →</button>
    </div>
  </div>
</form>
