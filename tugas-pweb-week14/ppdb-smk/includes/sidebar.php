<?php

require_once __DIR__ . '/../config/app.php';
// Sidebar bersama untuk semua halaman dashboard.
//
// Cara pakai (set variabel sebelum include):
//   $activeNav   = 'dashboard';                       // key menu yang sedang aktif
//   $sidebarIcon = '&#x1F4CB;';                       // ikon besar di atas nama
//
// Nama jabatan di bawah nama diambil otomatis dari role pengguna.
// Menu juga diambil otomatis dari menuForRole() sesuai role pengguna.

require_once __DIR__ . '/menu.php';

$user        = currentUser();
$activeNav   = $activeNav   ?? '';
$roleLabel   = $roleLabel   ?? roleLabel($user['role']);
$sidebarIcon = $sidebarIcon ?? '&#x1F4CB;';
$menu        = menuForRole($user['role']);
?>
  <aside class="sidebar" aria-label="Menu utama">
    <div class="sidebar-brand">
      <div style="font-size:36px"><?= $sidebarIcon ?></div>
      <b><?= e($user['nama']) ?></b><small><?= e($roleLabel) ?></small>
    </div>
    <ul class="sidebar-nav">
      <?php foreach ($menu as $m): ?>
        <li><a href="<?= e($m['url']) ?>"<?= $activeNav === $m['key'] ? ' class="active"' : '' ?>><i class="nav-icon"><?= $m['icon'] ?></i><?= e($m['label']) ?></a></li>
      <?php endforeach ?>
      <li><a href="<?= e(url('auth/logout.php')) ?>"><i class="nav-icon">&#x21B0;</i>Keluar</a></li>
    </ul>
  </aside>
