<?php
/**
 * Panitia dashboard — ringkasan dan rekapitulasi pendaftaran.
 *
 * Panitia hanya boleh melihat data. Tidak ada aksi ubah status di halaman ini.
 */

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'panitia');

$db   = getDB();
$user = currentUser();

// Statistik pendaftaran tahun ajaran berjalan.
$total    = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "'")->fetchColumn();
$menunggu = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "' AND status='Menunggu'")->fetchColumn();
$diterima = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "' AND status='Diterima'")->fetchColumn();
$ditolak  = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "' AND status='Ditolak'")->fetchColumn();

// Rekapitulasi per jurusan.
$rekap = $db->query("
    SELECT j.kode_jurusan, j.nama_jurusan, j.kuota,
           COUNT(p.id_pendaftaran) AS jumlah_daftar
    FROM jurusan j
    LEFT JOIN pendaftaran p ON p.id_jurusan = j.id_jurusan AND p.tahun_ajaran = '" . APP_TAHUN_AJARAN . "'
    WHERE j.aktif = 1
    GROUP BY j.id_jurusan
    ORDER BY j.kode_jurusan
")->fetchAll();

// 5 pendaftar terbaru.
$terbaru = $db->query("
    SELECT p.no_pendaftaran, s.nama_lengkap, j.kode_jurusan, p.status, p.tanggal_daftar
    FROM pendaftaran p
    JOIN siswa   s ON s.id_siswa   = p.id_siswa
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    WHERE p.tahun_ajaran = '" . APP_TAHUN_AJARAN . "'
    ORDER BY p.tanggal_daftar DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard Panitia | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';
$flash_ok  = flashGet('ok');
$flash_err = flashGet('err');
?>

<?php
$brandUrl   = url('panitia/dashboard.php');
$topbarText = 'Panitia: ' . $user['nama'];
include __DIR__ . '/../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav = 'dashboard';
  include __DIR__ . '/../includes/sidebar.php';
  ?>

  <main>
    <h1 class="page-title">Dashboard Panitia</h1>

    <?php if ($flash_ok):  ?><div class="flash flash-ok"  role="alert"><?= e($flash_ok)  ?></div><?php endif ?>
    <?php if ($flash_err): ?><div class="flash flash-err" role="alert"><?= e($flash_err) ?></div><?php endif ?>

    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-num"><?= (int)$total ?></div>
        <div class="stat-lbl">Total Pendaftar</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#d97706"><?= (int)$menunggu ?></div>
        <div class="stat-lbl">Menunggu Verifikasi</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#059669"><?= (int)$diterima ?></div>
        <div class="stat-lbl">Diterima</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#dc2626"><?= (int)$ditolak ?></div>
        <div class="stat-lbl">Ditolak</div>
      </div>
    </div>

    <!-- Rekapitulasi per jurusan -->
    <div class="card-ppdb">
      <h3>Rekapitulasi Pendaftaran per Jurusan</h3>
      <?php if ($rekap): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr><th>Kode</th><th>Jurusan</th><th>Kuota</th><th>Jumlah Pendaftar</th><th>Keterangan</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rekap as $r): ?>
            <tr>
              <td><?= e($r['kode_jurusan']) ?></td>
              <td><?= e($r['nama_jurusan']) ?></td>
              <td><?= (int)$r['kuota'] ?></td>
              <td><?= (int)$r['jumlah_daftar'] ?></td>
              <td>
                <?php if ((int)$r['jumlah_daftar'] > (int)$r['kuota']): ?>
                  <span class="badge-ppdb badge-ditolak">Melebihi Kuota</span>
                <?php else: ?>
                  <span class="badge-ppdb badge-diterima">Normal</span>
                <?php endif ?>
              </td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">Belum ada jurusan aktif.</p>
      <?php endif ?>
    </div>

    <!-- Pendaftar terbaru -->
    <div class="card-ppdb">
      <h3>5 Pendaftar Terbaru</h3>
      <?php if ($terbaru): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr><th>No. Pendaftaran</th><th>Nama</th><th>Jurusan</th><th>Status</th><th>Tanggal</th></tr>
          </thead>
          <tbody>
            <?php foreach ($terbaru as $t): ?>
            <tr>
              <td><?= e($t['no_pendaftaran']) ?></td>
              <td><?= e($t['nama_lengkap']) ?></td>
              <td><?= e($t['kode_jurusan']) ?></td>
              <td><span class="badge-ppdb badge-<?= strtolower(str_replace(' ','',$t['status'])) ?>"><?= e($t['status']) ?></span></td>
              <td><?= e(date('d M Y', strtotime($t['tanggal_daftar']))) ?></td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
        <a href="<?= e(url('panitia/pendaftaran.php')) ?>" style="font-size:13px;color:var(--blue);display:inline-block;margin-top:10px">Lihat semua data pendaftaran</a>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">Belum ada pendaftar untuk tahun ajaran <?= e(APP_TAHUN_AJARAN) ?>.</p>
      <?php endif ?>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
