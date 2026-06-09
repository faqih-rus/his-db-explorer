<?php
/** @var \App\Datasource\DataSource $ds @var \App\Policy\ColumnPolicy $policy @var string $db @var string $table */
$cols = $ds->getColumns($db, $table);
?>
<div class="panel">
  <div class="panel-head"><h3>Struktur Tabel · <span class="mono"><?= e($table) ?></span></h3>
    <div class="right"><span style="font-size:11.5px;color:#64748b">👁 visible · 🔒 masked · ⛔ blocked</span></div>
  </div>
  <div class="gridwrap"><table class="grid">
    <thead><tr><th>#</th><th>Kolom</th><th>Tipe</th><th>Key</th><th>Visibilitas</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php foreach ($cols as $i => $c):
        $kind = $policy->classify($c['name']);
        $flagClass = $kind === 'blocked' ? 'flag-block' : ($kind === 'masked' || ($kind==='name' && $policy->isMasked($c['name'])) ? 'flag-mask' : 'flag-vis');
        $note = $kind === 'blocked' ? 'nilai tidak pernah dikirim'
              : ($kind === 'identifier' ? 'identifier operasional/audit'
              : ($kind === 'masked' ? 'kontak — tersamar di server'
              : ($kind === 'name' ? 'nama pasien (config-driven)' : '')));
    ?>
      <tr>
        <td class="mono" style="color:#94a3b8"><?= $i + 1 ?></td>
        <td class="mono" style="font-weight:600"><?= e($c['name']) ?></td>
        <td class="mono" style="color:#475569"><?= e($c['type']) ?></td>
        <td><?php if (!empty($c['key'])): ?><span class="keytag <?= $c['key']==='UNI'?'uni':($c['key']==='MUL'?'mul':'') ?>"><?= e($c['key']) ?></span><?php else: ?><span style="color:#cbd5e1">—</span><?php endif; ?></td>
        <td><span class="flag <?= $flagClass ?>"><?= e($policy->label($c['name'])) ?></span></td>
        <td style="color:#64748b;font-size:12px"><?= e($note) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<div style="margin-top:12px;font-size:12px;color:#64748b;display:flex;gap:8px;align-items:flex-start">
  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" style="flex:none;margin-top:1px"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
  Kolom <b>blocked</b> tampil namanya agar diketahui keberadaannya, tetapi nilainya tidak pernah dikirim ke browser/export. Tabel credential/config disembunyikan total dari sidebar.
</div>
