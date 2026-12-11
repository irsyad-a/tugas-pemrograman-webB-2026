<?php
require_once __DIR__ . '/../includes/auth.php';
requireSiswa();

$db     = getDB();
$user   = currentUser();

// Data biodata
$bio = $db->prepare("SELECT * FROM siswa WHERE id_user = ?");
$bio->execute([$user['id_user']]);
$biodata = $bio->fetch();

// Data pendaftaran aktif
$pend = null;
if ($biodata) {
    $ps = $db->prepare("
        SELECT p.*, j.nama_jurusan, j.kode_jurusan
        FROM pendaftaran p
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        WHERE p.id_siswa = ? AND p.tahun_ajaran = '" . APP_TAHUN_AJARAN . "'
    ");
    $ps->execute([$biodata['id_siswa']]);
    $pend = $ps->fetch();
}

$pageTitle = 'Dashboard Siswa | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';

$flash_ok  = flashGet('ok');
$flash_err = flashGet('err');
?>

<?php
$brandUrl   = url('');
$topbarText = 'Halo, ' . $user['nama'];
include __DIR__ . '/../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav   = 'dashboard';
  $roleLabel   = 'Calon Siswa';
  $sidebarIcon = '&#x1F393;';
  include __DIR__ . '/../includes/sidebar.php';
  ?>

  <!-- Konten utama -->
  <main>
    <h1 class="page-title">Dashboard Siswa</h1>

    <?php if ($flash_ok):  ?><div class="flash flash-ok"  role="alert"><?= e($flash_ok)  ?></div><?php endif ?>
    <?php if ($flash_err): ?><div class="flash flash-err" role="alert"><?= e($flash_err) ?></div><?php endif ?>

    <!-- Status pendaftaran -->
    <div class="card-ppdb">
      <h3>Status Pendaftaran</h3>
      <?php if ($pend): ?>
        <p style="margin:0 0 12px">
          <a class="btn-ppdb btn-blue" style="padding:9px 18px;font-size:13px"
             href="<?= e(url('siswa/bukti-pendaftaran.pdf.php')) ?>">Unduh Bukti Pendaftaran</a>
        </p>
        <table class="tbl-ppdb">
          <tr><th style="width:180px">No. Pendaftaran</th><td><?= e($pend['no_pendaftaran']) ?></td></tr>
          <tr><th>Jurusan</th><td><?= e($pend['kode_jurusan']) ?> — <?= e($pend['nama_jurusan']) ?></td></tr>
          <tr><th>Tanggal Daftar</th><td><?= e(date('d M Y', strtotime($pend['tanggal_daftar']))) ?></td></tr>
          <tr><th>Status</th><td>
            <span class="badge-ppdb badge-<?= strtolower(str_replace(' ','',$pend['status'])) ?>">
              <?= e($pend['status']) ?>
            </span>
          </td></tr>
        </table>
      <?php elseif ($biodata): ?>
        <p style="color:var(--muted);font-size:14px">Biodata sudah diisi. Lanjutkan ke halaman <a href="<?= e(url('siswa/pendaftaran.php')) ?>">Pendaftaran</a>.</p>
      <?php else: ?>
        <p style="color:var(--muted);font-size:14px">Lengkapi <a href="<?= e(url('siswa/biodata.php')) ?>">biodata</a> terlebih dahulu sebelum mendaftar.</p>
      <?php endif ?>
    </div>

    <!-- Card Status Pas Foto -->
    <?php
    $dashFotoRec = null;
    if ($pend) {
        $dashFotoStmt = $db->prepare("SELECT id_berkas, nama_file_asli, status_verifikasi FROM berkas WHERE id_pendaftaran = ? AND jenis_berkas = 'Foto' LIMIT 1");
        $dashFotoStmt->execute([$pend['id_pendaftaran']]);
        $dashFotoRec = $dashFotoStmt->fetch();
    }
    $fotoStatusMap = ['pending'=>['Menunggu verifikasi','#f59e0b'],'valid'=>['Disetujui ✓','#16a34a'],'invalid'=>['Ditolak ✗','#dc2626']];
    ?>
    <div class="card-ppdb" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
      <div style="font-size:36px;line-height:1">&#x1F4F7;</div>
      <div style="flex:1">
        <h3 style="margin:0 0 4px;font-size:14px">Pas Foto Pendaftar</h3>
        <?php if ($dashFotoRec): ?>
          <?php $fs = $fotoStatusMap[$dashFotoRec['status_verifikasi']] ?? ['Tidak diketahui','#888']; ?>
          <p style="margin:0;font-size:13px;color:var(--muted)">
            Foto telah diunggah.
            Status: <b style="color:<?= $fs[1] ?>"><?= $fs[0] ?></b>
          </p>
        <?php elseif ($pend): ?>
          <p style="margin:0;font-size:13px;color:#c05600">Pas foto belum diunggah. Segera lengkapi pendaftaran Anda.</p>
        <?php else: ?>
          <p style="margin:0;font-size:13px;color:var(--muted)">Selesaikan pendaftaran terlebih dahulu.</p>
        <?php endif ?>
      </div>
      <a href="<?= e(url('siswa/upload-foto.php')) ?>" class="btn-ppdb btn-blue" style="padding:9px 18px;font-size:13px">
        <?= $dashFotoRec ? 'Lihat / Ganti Foto' : 'Upload Foto' ?>
      </a>
    </div>

    <!-- Jadwal singkat -->
    <div class="card-ppdb">
      <h3>Jadwal PPDB <?= e(APP_TAHUN_AJARAN) ?></h3>
      <div class="schedule" style="margin:0;padding:12px 16px">
        <div class="timeline" style="flex:1">
          <div class="timeline-item"><i class="dot dot-blue"></i><b>Pendaftaran</b><small>1–20 Jun 2026</small></div>
          <div class="timeline-item"><i class="dot dot-green"></i><b>Verifikasi</b><small>1–22 Jun 2026</small></div>
          <div class="timeline-item"><i class="dot dot-orange"></i><b>Seleksi</b><small>23–25 Jun 2026</small></div>
          <div class="timeline-item"><i class="dot dot-pink"></i><b>Pengumuman</b><small>26 Jun 2026</small></div>
        </div>
      </div>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

