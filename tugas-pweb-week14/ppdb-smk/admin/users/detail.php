<?php
/**
 * Manajemen Pengguna — Detail Akun.
 *
 * Menampilkan data akun beserta data terkait (biodata siswa, pendaftaran,
 * dan berkas yang diunggah) bila ada.
 */

require_once __DIR__ . '/../../includes/user.php';
requireRole('admin');

$db   = getDB();
$user = currentUser();

$id     = (int) ($_GET['id'] ?? 0);
$target = $id > 0 ? findUser($db, $id) : null;

// Data terkait (hanya untuk akun siswa).
$biodata     = null;
$pendaftaran = [];
$jumlahBerkas = 0;

if ($target && $target['role'] === 'siswa') {
    $st = $db->prepare("SELECT * FROM siswa WHERE id_user = ?");
    $st->execute([$id]);
    $biodata = $st->fetch() ?: null;

    if ($biodata) {
        $sp = $db->prepare("
            SELECT p.no_pendaftaran, p.status, p.tahun_ajaran, p.tanggal_daftar, j.kode_jurusan
            FROM pendaftaran p
            JOIN jurusan j ON j.id_jurusan = p.id_jurusan
            WHERE p.id_siswa = ?
            ORDER BY p.tanggal_daftar DESC
        ");
        $sp->execute([$biodata['id_siswa']]);
        $pendaftaran = $sp->fetchAll();
    }

    $sb = $db->prepare("
        SELECT COUNT(*) FROM berkas b
        JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
        JOIN siswa       s ON s.id_siswa       = p.id_siswa
        WHERE s.id_user = ?
    ");
    $sb->execute([$id]);
    $jumlahBerkas = (int) $sb->fetchColumn();
}

$pageTitle = 'Detail Pengguna | PPDB Online SMK Nusantara';
include __DIR__ . '/../../includes/header.php';
?>

<?php
$brandUrl   = url('admin/dashboard.php');
$topbarText = 'Admin: ' . $user['nama'];
include __DIR__ . '/../../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav = 'pengguna';
  include __DIR__ . '/../../includes/sidebar.php';
  ?>

  <main>
    <h1 class="page-title">Detail Pengguna</h1>

    <?php if (!$target): ?>
      <div class="flash flash-err" role="alert">Pengguna tidak ditemukan.</div>
      <a class="btn-ppdb btn-white" style="border:1.5px solid var(--line);display:inline-block;margin-top:12px"
         href="<?= e(url('admin/users/index.php')) ?>">Kembali ke daftar</a>
    <?php else: ?>

      <div class="card-ppdb">
        <h3>Informasi Akun</h3>
        <table class="tbl-ppdb">
          <tr><th style="width:200px">ID Pengguna</th><td><?= (int)$target['id_user'] ?></td></tr>
          <tr><th>Nama Lengkap</th><td><?= e($target['nama']) ?></td></tr>
          <tr><th>Email</th><td><?= e($target['email']) ?></td></tr>
          <tr><th>Role</th><td><span class="badge-ppdb badge-role-<?= e($target['role']) ?>"><?= e(roleLabel($target['role'])) ?></span></td></tr>
          <tr><th>Status</th><td>
            <span class="badge-ppdb badge-<?= $target['status'] === 'aktif' ? 'diterima' : 'ditolak' ?>">
              <?= $target['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </td></tr>
          <tr><th>Dibuat Pada</th><td><?= e(date('d M Y H:i', strtotime($target['created_at']))) ?></td></tr>
          <tr><th>Terakhir Diperbarui</th><td><?= e(date('d M Y H:i', strtotime($target['updated_at']))) ?></td></tr>
        </table>

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
          <a class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:13px"
             href="<?= e(url('admin/users/edit.php')) ?>"?id=<?= (int)$target['id_user'] ?>>Edit Data</a>
          <a class="btn-ppdb btn-white" style="padding:8px 16px;font-size:13px;border:1.5px solid var(--line)"
             href="<?= e(url('admin/users/index.php')) ?>">Kembali ke daftar</a>
        </div>
      </div>

      <?php if ($target['role'] === 'siswa'): ?>
        <div class="card-ppdb">
          <h3>Biodata Siswa</h3>
          <?php if ($biodata): ?>
            <table class="tbl-ppdb">
              <tr><th style="width:200px">NISN</th><td><?= e($biodata['nisn'] ?? '-') ?></td></tr>
              <tr><th>Jenis Kelamin</th><td><?= e($biodata['jenis_kelamin']) ?></td></tr>
              <tr><th>Tempat, Tanggal Lahir</th><td><?= e($biodata['tempat_lahir'] ?? '-') ?>, <?= e($biodata['tanggal_lahir'] ? date('d M Y', strtotime($biodata['tanggal_lahir'])) : '-') ?></td></tr>
              <tr><th>Agama</th><td><?= e($biodata['agama'] ?? '-') ?></td></tr>
              <tr><th>Asal Sekolah</th><td><?= e($biodata['asal_sekolah'] ?? '-') ?></td></tr>
              <tr><th>Alamat</th><td><?= e($biodata['alamat'] ?? '-') ?></td></tr>
              <tr><th>Nomor HP</th><td><?= e($biodata['no_hp'] ?? '-') ?></td></tr>
            </table>
          <?php else: ?>
            <p style="font-size:14px;color:var(--muted)">Siswa ini belum mengisi biodata.</p>
          <?php endif ?>
        </div>

        <div class="card-ppdb">
          <h3>Riwayat Pendaftaran (<?= count($pendaftaran) ?>) &mdash; <?= (int)$jumlahBerkas ?> berkas</h3>
          <?php if ($pendaftaran): ?>
            <table class="tbl-ppdb">
              <thead>
                <tr><th>No. Pendaftaran</th><th>Jurusan</th><th>Tahun Ajaran</th><th>Status</th><th>Tanggal Daftar</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendaftaran as $p): ?>
                <tr>
                  <td><?= e($p['no_pendaftaran']) ?></td>
                  <td><?= e($p['kode_jurusan']) ?></td>
                  <td><?= e($p['tahun_ajaran']) ?></td>
                  <td><span class="badge-ppdb badge-<?= strtolower(str_replace(' ','',$p['status'])) ?>"><?= e($p['status']) ?></span></td>
                  <td><?= e(date('d M Y', strtotime($p['tanggal_daftar']))) ?></td>
                </tr>
                <?php endforeach ?>
              </tbody>
            </table>
            <p style="font-size:12px;color:var(--muted);margin-top:10px">
              Akun dengan riwayat pendaftaran tidak dapat dihapus permanen. Gunakan tombol Nonaktifkan.
            </p>
          <?php else: ?>
            <p style="font-size:14px;color:var(--muted)">Belum ada pendaftaran.</p>
          <?php endif ?>
        </div>
      <?php endif ?>

    <?php endif ?>
  </main>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
