<?php
/** @var string $db @var string $table @var string $tab @var \App\Datasource\DataSource $ds */
$cntCol = count($ds->getColumns($db, $table));
$cntIdx = count($ds->getIndexes($db, $table));
$mk = function (string $id, string $label, ?int $cnt = null) use ($db, $table, $tab) {
    $active = $tab === $id ? 'active' : '';
    $url = '?db=' . rawurlencode($db) . '&table=' . rawurlencode($table) . '&tab=' . $id;
    $badge = $cnt !== null ? '<span class="cnt">' . $cnt . '</span>' : '';
    return "<a class=\"tab $active\" href=\"$url\">" . e($label) . " $badge</a>";
};
?>
<div class="crumb">
  <span><?= e($db) ?></span>
  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
  <span class="cur"><?= e($table) ?></span>
</div>
<div class="tabs">
  <?= $mk('struktur', 'Struktur', $cntCol) ?>
  <?= $mk('index', 'Index', $cntIdx) ?>
  <?= $mk('cari', 'Cari') ?>
  <?= $mk('browse', 'Browse') ?>
</div>
<style>.tab{text-decoration:none}</style>
