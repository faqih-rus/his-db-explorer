<?php
/** @var \App\Datasource\DataSource $ds @var \App\Policy\ColumnPolicy $policy
 *  @var string $db @var string $table @var array $conds @var array $config @var string $CSRF */
$allColsMeta = $ds->getColumns($db, $table);
$expCols = array_values(array_filter($allColsMeta, fn($c) => $policy->isExportable($c['name'])));
$filterSummary = $conds ? implode(' AND ', array_map(fn($c) => $c['op']==='IS NULL' ? "{$c['col']} IS NULL" : "{$c['col']} {$c['op']} " . (is_array($c['val'])?'':$c['val']), $conds)) : '—';
$rowOpts = $config['export']['row_options'];
?>
<div class="overlay" id="exportOverlay">
  <form class="modal" method="post" action="?action=export&db=<?= e(rawurlencode($db)) ?>&table=<?= e(rawurlencode($table)) ?>">
    <div class="modal-head">
      <div class="mic"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg></div>
      <div><h3>Konfirmasi Export CSV</h3><p>Controlled CSV Export · hanya hasil terfilter · server-side</p></div>
      <button type="button" class="x" onclick="dbxCloseExport()">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" name="csrf" value="<?= e($CSRF) ?>">
      <?php foreach ($conds as $c): ?>
        <input type="hidden" name="cond_col[]" value="<?= e($c['col']) ?>">
        <input type="hidden" name="cond_op[]" value="<?= e($c['op']) ?>">
        <input type="hidden" name="cond_val[]" value="<?= e(is_array($c['val'])?'':$c['val']) ?>">
      <?php endforeach; ?>

      <div class="kv">
        <div class="k">Database</div><div class="v mono"><?= e($db) ?></div>
        <div class="k">Tabel</div><div class="v mono"><?= e($table) ?></div>
        <div class="k">Filter aktif</div><div class="v mono"><?= e($filterSummary) ?></div>
        <div class="k">Format</div><div class="v mono">CSV (Excel-compatible · UTF-8<?= $config['csv']['bom'] ? '+BOM' : '' ?>)</div>
      </div>

      <label class="fieldlbl">Jumlah baris</label>
      <div class="rowopts">
        <?php foreach ($rowOpts as $i => $opt): ?>
          <label class="ropt <?= $i===0?'active':'' ?>">
            <input type="radio" name="rows" value="<?= (int)$opt ?>" <?= $i===0?'checked':'' ?> style="display:none" onchange="document.querySelectorAll('.ropt').forEach(x=>x.classList.remove('active'));this.parentNode.classList.add('active')">
            <?= number_format($opt, 0, ',', '.') ?><small><?= $i===0?'default':'perlu alasan' ?></small>
          </label>
        <?php endforeach; ?>
      </div>

      <label class="fieldlbl">Kolom yang diekspor</label>
      <div class="collist">
        <?php foreach ($expCols as $c): $m = $policy->isMasked($c['name']); ?>
          <span class="coltag <?= $m?'m':'' ?>"><?= e($c['name']) . ($m?' 🔒':'') ?></span>
        <?php endforeach; ?>
      </div>

      <label class="fieldlbl" for="reason">Alasan / Keperluan Export <span class="req">*</span></label>
      <textarea class="reason" id="reason" name="reason" placeholder="mis. audit sampling, investigasi klaim, validasi data pasien, pengecekan data BPJS"></textarea>
      <div class="reason-hint">Wajib diisi (divalidasi server-side) — terutama bila memilih 500/1.000. Bukan nomor tiket; tidak ada sistem tiket di v1.</div>

      <div class="notice warn-n">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <span>File CSV dapat berisi data pasien dan hanya boleh digunakan untuk kebutuhan investigasi/audit internal. Aktivitas export tercatat di audit log.</span>
      </div>
      <div class="notice info-n">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <span>CSV export maksimal 1.000 baris dan tercatat di audit log. Kolom diblokir tidak ikut; kolom masked tetap tersamar; NIK/NoKA ikut sebagai visible.</span>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" onclick="dbxCloseExport()">Batal</button>
      <button type="submit" class="btn btn-primary" id="btnDownload" disabled>
        <span class="ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg></span>
        Download CSV
      </button>
    </div>
  </form>
</div>
