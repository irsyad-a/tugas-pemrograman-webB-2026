<?php

require_once __DIR__ . '/../config/app.php';
// Top bar (header) bersama untuk halaman dashboard.
//
// Cara pakai (set variabel sebelum include):
//   $brandUrl   = url('admin/dashboard.php');   // tujuan logo
//   $topbarText = 'Admin: Budi Santoso';             // teks di tengah (boleh kosong)

$brandUrl   = $brandUrl   ?? url('');
$topbarText = $topbarText ?? '';
?>
<header class="site-header">
  <div class="nav-wrap">
    <a class="brand" href="<?= e($brandUrl) ?>"><span class="brand-mark" aria-hidden="true">
      <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round">
        <path d="M5 20 24 6l19 14v22H5z"/><path d="M18 42V27h12v15M11 23h26" stroke-linecap="round"/>
      </svg></span><span>SMK Nusantara</span>
    </a>
    <?php if ($topbarText !== ''): ?>
      <span style="color:#e8f5ff;font-size:13px"><?= e($topbarText) ?></span>
    <?php endif ?>
    <a class="nav-cta" href="<?= e(url('auth/logout.php')) ?>">Keluar</a>
  </div>
</header>
