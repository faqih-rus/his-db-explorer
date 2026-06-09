<?php /** @var \App\Datasource\DataSource $ds */ $dbs = $ds->listDatabases(); ?>
<div class="landing">
  <h2>Pilih database untuk mulai investigasi</h2>
  <p class="lead">Anda memiliki akses ke <?= count($dbs) ?> database (whitelist). Semua koneksi bersifat read-only.</p>
  <div class="dbcards">
    <?php foreach ($dbs as $d): ?>
      <a class="dbcard" href="?db=<?= e(rawurlencode($d)) ?>" style="text-decoration:none">
        <div class="top"><span class="ic">▣</span><span class="nm"><?= e($d) ?></span></div>
        <div class="ds">database whitelist (read-only)</div>
        <div class="meta">▤ <?= count($ds->listTables($d)) ?> tabel</div>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="infonote">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
    Database di luar daftar ini tidak dapat diakses (divalidasi server-side terhadap whitelist).
  </div>
</div>
