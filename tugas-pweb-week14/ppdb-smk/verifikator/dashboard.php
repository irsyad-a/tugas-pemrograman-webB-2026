<?php
/**
 * Verifikator dashboard — daftar pendaftaran yang perlu diperiksa.
 *
 * Verifikator hanya berwenang memeriksa dokumen dan memperbarui status
 * verifikasi. Modul administrasi lain (jurusan, manajemen pengguna) tidak
 * dapat diakses dari role ini.
 */

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'verifikator');

$db   = getDB();
$user = currentUser();

// Statistik khusus pekerjaan verifikasi.
$menunggu    = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "' AND status='Menunggu'")->fetchColumn();
$terverifikasi = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "' AND status='Diverifikasi'")->fetchColumn();
$selesai     = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE tahun_ajaran='" . APP_TAHUN_AJARAN . "' AND status IN ('Diterima','Ditolak')")->fetchColumn();

// Pendaftaran yang statusnya masih Menunggu.
$antrian = $db->query("
    SELECT p.id_pendaftaran, p.no_pendaftaran, p.status, p.tanggal_daftar,
           s.nama_lengkap, s.asal_sekolah,
           j.kode_jurusan,
           b.id_berkas AS foto_id
    FROM pendaftaran p
    JOIN siswa   s ON s.id_siswa   = p.id_siswa
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    LEFT JOIN berkas b ON b.id_pendaftaran = p.id_pendaftaran AND b.jenis_berkas = 'Foto'
    WHERE p.tahun_ajaran = '" . APP_TAHUN_AJARAN . "' AND p.status = 'Menunggu'
    ORDER BY p.tanggal_daftar ASC
")->fetchAll();

$pageTitle = 'Dashboard Verifikator | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';
$flash_ok  = flashGet('ok');
$flash_err = flashGet('err');
?>

<?php
$brandUrl   = url('verifikator/dashboard.php');
$topbarText = 'Verifikator: ' . $user['nama'];
include __DIR__ . '/../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav = 'dashboard';
  include __DIR__ . '/../includes/sidebar.php';
  ?>

  <main>
    <h1 class="page-title">Dashboard Verifikator</h1>

    <?php if ($flash_ok):  ?><div class="flash flash-ok"  role="alert"><?= e($flash_ok)  ?></div><?php endif ?>
    <?php if ($flash_err): ?><div class="flash flash-err" role="alert"><?= e($flash_err) ?></div><?php endif ?>

    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-num" style="color:#d97706"><?= (int)$menunggu ?></div>
        <div class="stat-lbl">Menunggu Diperiksa</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#2563eb"><?= (int)$terverifikasi ?></div>
        <div class="stat-lbl">Sudah Diverifikasi</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#059669"><?= (int)$selesai ?></div>
        <div class="stat-lbl">Selesai (Diterima/Ditolak)</div>
      </div>
    </div>

    <div class="card-ppdb" style="overflow-x:auto">
      <h3>Antrean Pendaftaran Menunggu Verifikasi</h3>
      <?php if ($antrian): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr>
              <th>No. Pendaftaran</th><th>Nama Siswa</th><th>Asal Sekolah</th>
              <th>Jurusan</th><th>Pas Foto</th><th>Tanggal Daftar</th><th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($antrian as $a): ?>
            <tr>
              <td><?= e($a['no_pendaftaran']) ?></td>
              <td><?= e($a['nama_lengkap']) ?></td>
              <td><?= e($a['asal_sekolah'] ?? '-') ?></td>
              <td><?= e($a['kode_jurusan']) ?></td>
              <td>
                <?php if ($a['foto_id']): ?>
                  <a href="<?= e(url('admin/lihat-foto.php')) ?>"?id=<?= (int)$a['foto_id'] ?>
                     target="_blank" rel="noopener" title="Lihat foto <?= e($a['nama_lengkap']) ?>">
                    <img src="<?= e(url('admin/lihat-foto.php')) ?>"?id=<?= (int)$a['foto_id'] ?>
                         alt="Foto <?= e($a['nama_lengkap']) ?>"
                         class="admin-foto-thumb"
                         loading="lazy">
                  </a>
                <?php else: ?>
                  <span style="font-size:12px;color:#c05600">&#x26A0; Belum upload</span>
                <?php endif ?>
              </td>
              <td><?= e(date('d M Y', strtotime($a['tanggal_daftar']))) ?></td>
              <td>
                <a class="btn-ppdb btn-outline" style="padding:5px 10px;font-size:11px"
                   href="<?= e(url('admin/verifikasi.php')) ?>">Periksa</a>
              </td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">Tidak ada pendaftaran yang menunggu verifikasi.</p>
      <?php endif ?>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
