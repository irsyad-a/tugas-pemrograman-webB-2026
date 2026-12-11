<?php
/**
 * Manajemen Pengguna — daftar akun (READ).
 *
 * Hanya Administrator yang boleh membuka halaman ini.
 * Mendukung pencarian (nama, email, id pengguna) dan filter (role, status).
 */

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$db   = getDB();
$user = currentUser();

// Pencarian & filter
$q            = trim($_GET['q'] ?? '');
$filterRole   = $_GET['role']   ?? '';
$filterStatus = $_GET['status'] ?? '';

$sql = "
    SELECT u.id_user, u.nama, u.email, u.role, u.status, u.created_at,
           (SELECT COUNT(*) FROM siswa          WHERE id_user  = u.id_user) +
           (SELECT COUNT(*) FROM riwayat_status WHERE id_admin = u.id_user) AS jml_relasi
    FROM users u
    WHERE 1 = 1
";
$params = [];

if ($q !== '') {
    // Mencocokkan nama, email, atau id pengguna.
    $sql     .= " AND (u.nama LIKE ? OR u.email LIKE ? OR CAST(u.id_user AS CHAR) LIKE ?)";
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($filterRole, allRoles(), true)) {
    $sql     .= " AND u.role = ?";
    $params[] = $filterRole;
}
if (in_array($filterStatus, ['aktif', 'nonaktif'], true)) {
    $sql     .= " AND u.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY u.nama";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manajemen Pengguna | PPDB Online SMK Nusantara';
include __DIR__ . '/../../includes/header.php';
$flash_ok  = flashGet('ok');
$flash_err = flashGet('err');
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
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
      <h1 class="page-title" style="margin-bottom:0">Manajemen Pengguna</h1>
      <a class="btn-ppdb btn-blue" style="padding:9px 16px;font-size:13px"
         href="<?= e(url('admin/users/tambah.php')) ?>">+ Tambah Pengguna</a>
    </div>

    <?php if ($flash_ok):  ?><div class="flash flash-ok"  role="alert" style="margin-top:14px"><?= e($flash_ok)  ?></div><?php endif ?>
    <?php if ($flash_err): ?><div class="flash flash-err" role="alert" style="margin-top:14px"><?= e($flash_err) ?></div><?php endif ?>

    <!-- Pencarian & filter -->
    <form method="GET" style="margin:16px 0;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <label for="q" class="visually-hidden">Cari pengguna</label>
      <input type="search" id="q" name="q" class="form-control"
             value="<?= e($q) ?>" placeholder="Cari nama, email, atau ID pengguna..."
             style="max-width:300px;border-radius:10px;border:1.5px solid var(--line);padding:8px 12px;font-size:13px">

      <label for="role" class="visually-hidden">Filter role</label>
      <select id="role" name="role" class="form-control"
              style="width:auto;font-size:13px;border-radius:8px;border:1.5px solid var(--line);padding:6px 10px">
        <option value="">Semua role</option>
        <?php foreach (allRoles() as $r): ?>
          <option value="<?= e($r) ?>" <?= $filterRole === $r ? 'selected' : '' ?>><?= e(roleLabel($r)) ?></option>
        <?php endforeach ?>
      </select>

      <label for="status" class="visually-hidden">Filter status</label>
      <select id="status" name="status" class="form-control"
              style="width:auto;font-size:13px;border-radius:8px;border:1.5px solid var(--line);padding:6px 10px">
        <option value="">Semua status</option>
        <option value="aktif"    <?= $filterStatus === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
        <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
      </select>

      <button type="submit" class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:13px">Terapkan</button>
      <?php if ($q !== '' || $filterRole !== '' || $filterStatus !== ''): ?>
        <a href="<?= e(url('admin/users/index.php')) ?>" style="font-size:13px;color:var(--blue)">Reset</a>
      <?php endif ?>
    </form>

    <div class="card-ppdb" style="overflow-x:auto">
      <p style="font-size:12px;color:var(--muted);margin:0 0 10px">
        <?= count($users) ?> akun ditemukan
        <?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?>
      </p>

      <?php if ($users): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr>
              <th style="width:40px">No.</th>
              <th>Nama Lengkap</th>
              <th>Email</th>
              <th>Role</th>
              <th>Dibuat</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $no = 1; foreach ($users as $u): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= e($u['nama']) ?></td>
              <td><?= e($u['email']) ?></td>
              <td><span class="badge-ppdb badge-role-<?= e($u['role']) ?>"><?= e(roleLabel($u['role'])) ?></span></td>
              <td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
              <td>
                <span class="badge-ppdb badge-<?= $u['status'] === 'aktif' ? 'diterima' : 'ditolak' ?>">
                  <?= $u['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <a class="btn-ppdb btn-outline" style="padding:5px 10px;font-size:11px"
                   href="<?= e(url('admin/users/detail.php')) ?>"?id=<?= (int)$u['id_user'] ?>>Detail</a>
                <a class="btn-ppdb btn-outline" style="padding:5px 10px;font-size:11px"
                   href="<?= e(url('admin/users/edit.php')) ?>"?id=<?= (int)$u['id_user'] ?>>Edit</a>

                <?php if ((int)$u['jml_relasi'] > 0): ?>
                  <!-- Akun yang punya data terkait tidak boleh dihapus permanen. -->
                  <form method="POST" action="<?= e(url('admin/users/status.php')) ?>" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                    <input type="hidden" name="status" value="<?= $u['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                    <button type="submit" class="btn-ppdb btn-outline"
                            style="padding:5px 10px;font-size:11px"
                            data-confirm="Ubah status akun ini?">
                      <?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <form method="POST" action="<?= e(url('admin/users/hapus.php')) ?>" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                    <button type="submit" class="btn-ppdb btn-outline btn-danger"
                            style="padding:5px 10px;font-size:11px"
                            data-confirm="Hapus akun ini? Tindakan ini tidak dapat dibatalkan.">
                      Hapus
                    </button>
                  </form>
                <?php endif ?>
              </td>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">
          Tidak ada akun<?= $q !== '' || $filterRole !== '' || $filterStatus !== '' ? ' yang cocok dengan filter.' : '.' ?>
        </p>
      <?php endif ?>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
