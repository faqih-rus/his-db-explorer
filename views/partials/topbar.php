<?php /** @var array $site @var string $envBadge @var string $envClass @var bool $isOper @var array $user @var array $org */ ?>
<header class="topbar">
  <div class="brand">
    <div class="logo">DX</div>
    <div>
      <div>HIS DB Explorer</div>
      <div class="sub">View-Only Support Console</div>
    </div>
  </div>
  <div class="spacer"></div>
  <div class="badges">
    <span class="badge badge-view" title="VIEW-ONLY: Tidak ada operasi tulis."><span class="dot"></span>VIEW-ONLY</span>
    <span class="badge badge-read" title="READ-ONLY: Data hanya dibaca dari koneksi read-only."><span class="dot"></span>READ-ONLY</span>
    <span class="badge badge-env <?= e($envClass) ?><?= $isOper ? ' prod' : '' ?>" title="Lingkungan: <?= e($site['environment_type'] ?? '') ?> · sumber koneksi ditentukan konfigurasi server, bukan user."><span class="dot"></span><?= e($envBadge) ?><?php if (!empty($site['site_code']) && !$isOper): ?> · <?= e($site['site_code']) ?><?php endif; ?><?php if ($isOper): ?> ⚠<?php endif; ?></span>
  </div>
  <div class="userchip">
    <div class="av"><?= e(strtoupper(substr($user['username'] ?? 'U',0,2))) ?></div>
    <div>
      <div class="nm"><?= e($user['nama_lengkap'] ?? $user['username'] ?? 'User') ?></div>
      <div class="org"><?= e(($org['organization_name'] ?? 'unknown')) ?> · IT Administrator</div>
    </div>
  </div>
</header>
<style>
  .badge-env.env-dummy{background:#ecfeff;color:#155e75}
  .badge-env.env-replica{background:#eff6ff;color:#1e3a8a}
  .badge-env.env-oper,.badge-env.prod{background:#fef2f2;color:#b91c1c;font-weight:700}
</style>
