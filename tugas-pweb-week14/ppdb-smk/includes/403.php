<?php
// Halaman penolakan akses (HTTP 403).
// Dipanggil oleh denyAccess() di includes/auth.php saat pengguna yang
// login membuka halaman di luar kewenangannya.
// Halaman ini tidak punya guard sendiri karena dipanggil dari auth.php.

if (!function_exists('currentUser')) {
    require_once __DIR__ . '/auth.php';
}

$user = currentUser();

$pageTitle = 'Akses Ditolak | PPDB Online SMK Nusantara';
$bodyClass = 'auth-page';
include __DIR__ . '/header.php';
?>

<div class="auth-wrap">
  <div class="auth-box">
    <div class="auth-logo">
      <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round">
        <path d="M5 20 24 6l19 14v22H5z"/>
        <path d="M18 42V27h12v15M11 23h26M20 14h8" stroke-linecap="round"/>
      </svg>
      <b>SMK Nusantara</b>
    </div>

    <h1>Akses Ditolak</h1>

    <div class="flash flash-err" role="alert">
      Halaman ini hanya dapat diakses oleh role yang berwenang.
    </div>

    <p style="font-size:14px;color:var(--muted)">
      Anda saat ini masuk sebagai <b><?= e(roleLabel($user['role'])) ?></b>.
      Jika merasa ini keliru, hubungi administrator sekolah.
    </p>

    <a class="btn-ppdb btn-blue" style="width:100%;justify-content:center"
       href="<?= e(dashboardUrlFor($user['role'])) ?>">
      Kembali ke Dashboard
    </a>

    <p class="auth-link"><a href="<?= e(url('auth/logout.php')) ?>">Ganti akun</a></p>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
