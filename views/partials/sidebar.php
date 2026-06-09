<?php
/** @var \App\Datasource\DataSource $ds @var array $whitelist @var string $db @var string $table @var array $limits */
$dbs = $ds->listDatabases();
$q = isset($_GET['tq']) ? trim((string)$_GET['tq']) : '';
$minChars = $limits['table_search_min_chars'];
$maxRes = $limits['table_search_max_results'];
$tables = [];
$hint = '';
if ($db !== '') {
    $all = $ds->listTables($db);
    if ($q === '') { $tables = array_slice($all, 0, $maxRes); $hint = count($all) . ' tabel · maks ' . $maxRes . ' hasil'; }
    elseif (mb_strlen($q) < $minChars) { $tables = []; $hint = 'ketik ≥' . $minChars . ' huruf untuk mencari…'; }
    else {
        $tables = array_slice(array_values(array_filter($all, fn($t) => stripos($t, $q) !== false)), 0, $maxRes);
        $hint = count($tables) . ' hasil (maks ' . $maxRes . ')';
    }
}
?>
<aside class="sidebar">
  <div class="side-sec">
    <div class="side-label">Database</div>
    <ul class="db-list" style="display:block">
      <?php foreach ($dbs as $d): ?>
        <li class="<?= $d === $db ? 'active' : '' ?>" onclick="location.href='?db=<?= e(rawurlencode($d)) ?>'">
          <span class="nm">▣ <?= e($d) ?></span>
        </li>
      <?php endforeach; ?>
      <?php if (!$dbs): ?><li style="color:#64748b;cursor:default">— tidak ada database whitelist —</li><?php endif; ?>
    </ul>
  </div>

  <div class="side-sec" style="padding-top:4px;flex:1;display:flex;flex-direction:column;min-height:0">
    <div class="side-label">Tabel</div>
    <?php if ($db !== ''): ?>
      <form method="get" class="tbl-search-wrap" style="margin:0 0 6px">
        <input type="hidden" name="db" value="<?= e($db) ?>">
        <span class="si">🔍</span>
        <input class="tbl-search" type="text" name="tq" value="<?= e($q) ?>" placeholder="cari tabel… (≥<?= $minChars ?> huruf)" autocomplete="off">
      </form>
      <div class="search-hint"><?= e($hint) ?></div>
      <ul class="tbl-list">
        <?php foreach ($tables as $t):
            $big = $ds->isBigTable($db, $t); ?>
          <li class="<?= $t === $table ? 'active' : '' ?>" onclick="location.href='?db=<?= e(rawurlencode($db)) ?>&table=<?= e(rawurlencode($t)) ?>&tab=struktur'">
            <span class="tic">▤</span><?= e($t) ?><?php if ($big): ?><span class="big">BIG</span><?php endif; ?>
          </li>
        <?php endforeach; ?>
        <?php if ($db !== '' && !$tables && $q !== '' && mb_strlen($q) >= $minChars): ?>
          <li style="color:#64748b;cursor:default">— tidak ada tabel cocok —</li>
        <?php endif; ?>
      </ul>
    <?php else: ?>
      <div class="search-hint" style="opacity:.6">pilih database dulu</div>
    <?php endif; ?>
  </div>

  <div class="side-note">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <span>Tabel kredensial/config/koneksi/session/key bridging disembunyikan total.</span>
  </div>
</aside>
