<?php
/**
 * Panitia — Data Pendaftaran (hanya baca).
 *
 * Panitia memantau dan melihat rekapitulasi pendaftaran.
 * Tombol ubah status TIDAK ada di halaman ini; pengubahan status
 * hanya dilakukan oleh Administrator dan Verifikator.
 */

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'panitia');

$db   = getDB();
$user = currentUser();

// Pencarian dan filter.
$q             = trim($_GET['q'] ?? '');
$filterStatus  = $_GET['status'] ?? '';
$validStatus   = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];

$sql = "
    SELECT p.id_pendaftaran, p.no_pendaftaran, p.status, p.tanggal_daftar,
           s.nama_lengkap, s.nisn, s.asal_sekolah,
           j.kode_jurusan, j.nama_jurusan
    FROM pendaftaran p
    JOIN siswa   s ON s.id_siswa   = p.id_siswa
    JOIN jurusan j ON j.id_jurusan = p.id_jurusan
    WHERE p.tahun_ajaran = '" . APP_TAHUN_AJARAN . "'
";
$params = [];

if ($q !== '') {
    $sql     .= " AND (s.nama_lengkap LIKE ? OR s.nisn LIKE ? OR p.no_pendaftaran LIKE ?)";
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($filterStatus !== '' && in_array($filterStatus, $validStatus, true)) {
    $sql     .= " AND p.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY p.tanggal_daftar DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$pendaftaran = $stmt->fetchAll();

$pageTitle = 'Data Pendaftaran | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';
?>

<?php
$brandUrl   = url('panitia/dashboard.php');
$topbarText = 'Panitia: ' . $user['nama'];
include __DIR__ . '/../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav = 'pendaftaran';
  include __DIR__ . '/../includes/sidebar.php';
  ?>

  <main>
    <h1 class="page-title">Data Pendaftaran</h1>

    <p style="font-size:13px;color:var(--muted);margin:0 0 14px">
      Halaman ini bersifat hanya baca. Pengubahan status pendaftaran dilakukan
      oleh Administrator dan Verifikator.
    </p>

    <form method="GET" style="margin-bottom:16px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <label for="q" class="visually-hidden">Cari pendaftar</label>
      <input type="search" id="q" name="q" class="form-control"
             value="<?= e($q) ?>" placeholder="Cari nama, NISN, atau no. pendaftaran..."
             style="max-width:320px;border-radius:10px;border:1.5px solid var(--line);padding:8px 12px;font-size:13px">
      <label for="status" style="font-size:13px;font-weight:700">Status:</label>
      <select id="status" name="status" class="form-control" style="width:auto;font-size:13px;border-radius:8px;border:1.5px solid var(--line);padding:6px 10px">
        <option value="">Semua</option>
        <?php foreach ($validStatus as $vs): ?>
          <option value="<?= e($vs) ?>" <?= $filterStatus === $vs ? 'selected' : '' ?>><?= e($vs) ?></option>
        <?php endforeach ?>
      </select>
      <button type="submit" class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:13px">Terapkan</button>
      <?php
      // Filter aktif diteruskan ke PDF laporan.
      $qsEkspor = [];
      if ($q !== '')            { $qsEkspor['q']      = $q; }
      if ($filterStatus !== '') { $qsEkspor['status'] = $filterStatus; }
      $qsEkspor['urut'] = 'tanggal';
      ?>
      <a class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:13px"
         href="<?= e(url('admin/laporan/pendaftaran.pdf.php') . '?' . http_build_query($qsEkspor)) ?>">Unduh PDF</a>
      <?php if ($q !== '' || $filterStatus !== ''): ?>
        <a href="<?= e(url('panitia/pendaftaran.php')) ?>" style="font-size:13px;color:var(--blue)">Reset</a>
      <?php endif ?>
    </form>

    <div class="card-ppdb" style="overflow-x:auto">
      <p style="font-size:12px;color:var(--muted);margin:0 0 10px">
        <?= count($pendaftaran) ?> data ditemukan<?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?>
      </p>
      <?php if ($pendaftaran): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr>
              <th>No. Pendaftaran</th><th>Nama Siswa</th><th>NISN</th>
              <th>Asal Sekolah</th><th>Jurusan</th><th>Status</th><th>Tanggal Daftar</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendaftaran as $p): ?>
            <tr>
              <td><?= e($p['no_pendaftaran']) ?></td>
              <td><?= e($p['nama_lengkap']) ?></td>
              <td><?= e($p['nisn'] ?? '-') ?></td>
              <td><?= e($p['asal_sekolah'] ?? '-') ?></td>
              <td><?= e($p['kode_jurusan']) ?></td>
              <td>
                <span class="badge-ppdb badge-<?= strtolower(str_replace(' ','',$p['status'])) ?>">
                  <?= e($p['status']) ?>
                </span>
              </td>
              <td><?= e(date('d M Y', strtotime($p['tanggal_daftar']))) ?></td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">Tidak ada data pendaftaran<?= $q !== '' || $filterStatus !== '' ? ' yang cocok.' : '.' ?></p>
      <?php endif ?>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
