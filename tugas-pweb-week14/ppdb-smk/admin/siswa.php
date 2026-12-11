<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/laporan.php';
requireAdmin();

// Data siswa diambil dari lapis data bersama yang sama dengan PDF
// "Data Siswa", supaya isi layar dan isi PDF tidak pernah berbeda.
// Query lama dipindah ke includes/laporan.php (fungsi laporanSiswa).
// Halaman ini hanya memfilter berdasarkan pencarian; tahun ajaran,
// jurusan, dan status mengikuti tahun ajaran aktif agar tautan PDF
// "Data Siswa" (yang hanya membawa kata kunci pencarian) selalu sama
// dengan isi layar.
$filter = laporanFilters();
$filter['tahun_ajaran'] = APP_TAHUN_AJARAN;
$filter['jurusan']      = '';
$filter['status']       = '';
$q      = $filter['q'];

$siswaList = laporanSiswa($filter, LAPORAN_MAX_BARIS);
$totalSiswa = laporanHitungSiswa($filter);
$terpotong  = laporanTerpotong(count($siswaList)) && $totalSiswa > count($siswaList);

$pageTitle = 'Data Siswa | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';
?>

<?php
$brandUrl = url('admin/dashboard.php');
include __DIR__ . '/../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav = 'siswa';
  include __DIR__ . '/../includes/sidebar.php';
  ?>

  <main>
    <h1 class="page-title">Data Calon Siswa</h1>

    <form method="GET" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap">
      <label for="q" class="visually-hidden">Cari siswa</label>
      <input type="search" id="q" name="q" class="form-control"
             value="<?= e($q) ?>" placeholder="Cari nama, NISN, atau email..."
             style="max-width:320px;border-radius:10px;border:1.5px solid var(--line);padding:8px 12px;font-size:13px">
      <button type="submit" class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:13px">Cari</button>
      <a class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:13px"
         href="<?= e(url('admin/laporan/data-siswa.pdf.php') . ($q !== '' ? '?q=' . urlencode($q) : '')) ?>">Unduh PDF</a>
      <?php if ($q): ?><a href="<?= e(url('admin/siswa.php')) ?>" style="font-size:13px;color:var(--blue);display:flex;align-items:center">Reset</a><?php endif ?>
    </form>

    <div class="card-ppdb" style="overflow-x:auto">
      <p style="font-size:12px;color:var(--muted);margin:0 0 10px">
        <?= count($siswaList) ?> data ditemukan<?= $q ? " untuk \"" . e($q) . "\"" : '' ?>
      </p>
      <?php if ($terpotong): ?>
        <p style="font-size:12px;color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:8px 10px;margin:0 0 10px">
          Daftar dipangkas pada batas <?= (int) LAPORAN_MAX_BARIS ?> baris.
          Total data yang cocok: <?= (int) $totalSiswa ?> data. Sempitkan pencarian untuk melihat seluruh data.
        </p>
      <?php endif; ?>
      <?php if ($siswaList): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr><th>NISN</th><th>Nama Lengkap</th><th>Jenis Kelamin</th><th>Asal Sekolah</th><th>Email</th><th>Status PPDB</th></tr>
          </thead>
          <tbody>
            <?php foreach ($siswaList as $s): ?>
            <tr>
              <td><?= e($s['nisn'] ?? '-') ?></td>
              <td><?= e($s['nama_lengkap']) ?></td>
              <td><?= e($s['jenis_kelamin']) ?></td>
              <td><?= e($s['asal_sekolah'] ?? '-') ?></td>
              <td><?= e($s['email']) ?></td>
              <td>
                <?php if ($s['status_pend']): ?>
                  <span class="badge-ppdb badge-<?= strtolower(str_replace(' ','',$s['status_pend'])) ?>">
                    <?= e($s['status_pend']) ?>
                  </span>
                <?php else: ?>
                  <span style="font-size:11px;color:var(--muted)">Belum daftar</span>
                <?php endif ?>
              </td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">Tidak ada data siswa<?= $q ? " yang cocok." : '.' ?></p>
      <?php endif ?>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

