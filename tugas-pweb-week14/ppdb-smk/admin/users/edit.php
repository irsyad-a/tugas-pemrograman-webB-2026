<?php
/**
 * Manajemen Pengguna — Edit Akun (UPDATE).
 *
 * Password bersifat opsional: bila dikosongkan, password lama dipertahankan.
 * Email divalidasi unik dengan mengecualikan akun yang sedang diedit.
 */

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$db   = getDB();
$user = currentUser();

$id       = (int)($_GET['id'] ?? $_POST['id_user'] ?? 0);
$errors   = [];
$old      = ['nama' => '', 'email' => '', 'role' => ''];
$target   = null;

if ($id > 0) {
    $stmt = $db->prepare("SELECT id_user, nama, email, role, status FROM users WHERE id_user = ?");
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
        flashSet('err', 'Pengguna yang dimaksud tidak ditemukan.');
        header('Location: ' . url('admin/users/index.php'));
        exit;
    }
    $old = ['nama' => $target['nama'], 'email' => $target['email'], 'role' => $target['role']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $target) {
    verifyCsrf();

    $old['nama']  = trim($_POST['nama']  ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['role']  = $_POST['role'] ?? '';
    $password     = $_POST['password'] ?? '';

    if ($old['nama'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($old['nama']) > 128) {
        $errors[] = 'Nama lengkap maksimal 128 karakter.';
    }

    if ($old['email'] === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } else {
        // Email harus unik, kecuali email milik akun yang sedang diedit.
        $cek = $db->prepare("SELECT id_user FROM users WHERE email = ? AND id_user <> ?");
        $cek->execute([$old['email'], $id]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah digunakan akun lain.';
        }
    }

    if (!in_array($old['role'], allRoles(), true)) {
        $errors[] = 'Role tidak dikenal.';
    }

    // Admin tidak boleh mengubah role akunnya sendiri agar tidak terkunci.
    if ((int)$id === (int)$user['id_user'] && $old['role'] !== $target['role']) {
        $errors[] = 'Role akun sendiri tidak dapat diubah.';
    }

    // Password hanya diganti bila field diisi.
    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }

    if (!$errors) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $upd  = $db->prepare("UPDATE users SET nama = ?, email = ?, role = ?, password = ? WHERE id_user = ?");
            $upd->execute([$old['nama'], $old['email'], $old['role'], $hash, $id]);
        } else {
            $upd = $db->prepare("UPDATE users SET nama = ?, email = ?, role = ? WHERE id_user = ?");
            $upd->execute([$old['nama'], $old['email'], $old['role'], $id]);
        }

        flashSet('ok', 'Data pengguna "' . $old['nama'] . '" berhasil diperbarui.');
        header('Location: ' . url('admin/users/index.php'));
        exit;
    }
}

$pageTitle = 'Edit Pengguna | PPDB Online SMK Nusantara';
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
    <h1 class="page-title">Edit Pengguna</h1>

    <?php if (!$target): ?>
      <div class="flash flash-err" role="alert">Pengguna tidak ditemukan.</div>
    <?php else: ?>
      <?php if ($errors): ?>
        <div class="flash flash-err" role="alert">
          <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach ?>
        </div>
      <?php endif ?>

      <div class="card-ppdb" style="max-width:640px">
        <form class="form-ppdb" method="POST" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id_user" value="<?= (int)$id ?>">

          <div class="mb-field">
            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" class="form-control"
                   value="<?= e($old['nama']) ?>" required>
          </div>

          <div class="mb-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= e($old['email']) ?>" autocomplete="off" required>
          </div>

          <div class="mb-field">
            <label for="role">Role</label>
            <select id="role" name="role" class="form-control" required>
              <?php foreach (allRoles() as $r): ?>
                <option value="<?= e($r) ?>" <?= $old['role'] === $r ? 'selected' : '' ?>>
                  <?= e(roleLabel($r)) ?>
                </option>
              <?php endforeach ?>
            </select>
          </div>

          <div class="mb-field">
            <label for="password">Password Baru <small style="font-weight:400;color:var(--muted)">(kosongkan bila tidak diubah)</small></label>
            <input type="password" id="password" name="password" class="form-control"
                   autocomplete="new-password" minlength="8">
          </div>

          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button type="submit" class="btn-ppdb btn-blue">Simpan Perubahan</button>
            <a class="btn-ppdb btn-white" style="border:1.5px solid var(--line)" href="<?= e(url('admin/users/index.php')) ?>">Batal</a>
          </div>
        </form>
      </div>
    <?php endif ?>
  </main>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
