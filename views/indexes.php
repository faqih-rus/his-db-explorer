<?php
/** @var \App\Datasource\DataSource $ds @var string $db @var string $table */
$idx = $ds->getIndexes($db, $table);
?>
<div class="panel">
  <div class="panel-head"><h3>Index Tabel · <span class="mono"><?= e($table) ?></span></h3></div>
  <div class="gridwrap"><table class="grid">
    <thead><tr><th>Nama Index</th><th>Kolom</th><th>Unik?</th><th>Tipe</th></tr></thead>
    <tbody>
    <?php foreach ($idx as $ix): ?>
      <tr>
        <td class="mono" style="font-weight:600"><?= e($ix['name']) ?></td>
        <td class="mono" style="color:#475569"><?= e($ix['cols']) ?></td>
        <td><?php if (!empty($ix['unique'])): ?><span class="flag flag-vis">Ya</span><?php else: ?><span class="flag" style="background:#f1f5f9;color:#475569">Tidak</span><?php endif; ?></td>
        <td class="mono" style="color:#64748b"><?= e($ix['type'] ?? 'BTREE') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$idx): ?><tr><td colspan="4" style="color:#64748b">— tidak ada index —</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<div class="warn" style="margin-top:14px;background:#eef2ff;border-color:#c7d2fe">
  <span class="wic" style="color:#4f46e5">💡</span>
  <div><h4 style="color:#3730a3">Tips filter cepat</h4>
  <p style="color:#3730a3">Gunakan kolom ber-index sebagai filter agar query cepat & tidak membebani server:
  <span class="cols" style="color:#4338ca"><?= e(implode(' · ', array_map(fn($i)=>$i['cols'], $idx))) ?></span></p>
  <p style="color:#3730a3;margin-top:4px">Catatan LIKE: prefix <code>'term%'</code> dapat memakai index; <code>'%term%'</code> (contains) cenderung full scan.</p></div>
</div>
