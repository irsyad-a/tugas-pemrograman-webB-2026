<?php
/**
 * Manajemen Pengguna — Tambah Akun (CREATE).
 *
 * Hanya Administrator. Password disimpan sebagai hash bcrypt, tidak pernah
 * plaintext. Role divalidasi terhadap daftar role yang diizinkan.
 */

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$db   = getDB();
$user = currentUser();

$errors = [];
$old    = ['nama' => '', 'email' => '', 'role' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $old['nama']  = trim($_POST['nama']  ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['role']  = $_POST['role'] ?? '';
    $password     = $_POST['password']  ?? '';
    $password2    = $_POST['password2'] ?? '';

    // Validasi server-side.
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
        $cek = $db->prepare("SELECT id_user FROM users WHERE email = ?");
        $cek->execute([$old['email']]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if ($password === '') {
        $errors[] = 'Password wajib diisi.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $password2) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (!in_array($old['role'], allRoles(), true)) {
        $errors[] = 'Role tidak dikenal.';
    }

    if (!$errors) {
        // Password disimpan sebagai hash, bukan teks biasa.
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins  = $db->prepare("INSERT INTO users (nama, email, password, role, status) VALUES (?, ?, ?, ?, 'aktif')");
        $ins->execute([$old['nama'], $old['email'], $hash, $old['role']]);

        flashSet('ok', 'Pengguna "' . $old['nama'] . '" berhasil ditambahkan.');
        header('Location: ' . url('admin/users/index.php'));
        exit;
    }
}

$pageTitle = 'Tambah Pengguna | PPDB Online SMK Nusantara';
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
    <h1 class="page-title">Tambah Pengguna</h1>

    <?php if ($errors): ?>
      <div class="flash flash-err" role="alert">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach ?>
      </div>
    <?php endif ?>

    <div class="card-ppdb" style="max-width:640px">
      <form class="form-ppdb" method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="mb-field">
          <label for="nama">Nama Lengkap</label>
          <input type="text" id="nama" name="nama" class="form-control"
                 value="<?= e($old['nama']) ?>" autocomplete="name" required>
        </div>

        <div class="mb-field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" class="form-control"
                 value="<?= e($old['email']) ?>" autocomplete="off" required>
        </div>

        <div class="mb-field">
          <label for="password">Password <small style="font-weight:400;color:var(--muted)">(min. 8 karakter)</small></label>
          <input type="password" id="password" name="password" class="form-control"
                 autocomplete="new-password" required minlength="8">
        </div>

        <div class="mb-field">
          <label for="password2">Konfirmasi Password</label>
          <input type="password" id="password2" name="password2" class="form-control"
                 autocomplete="new-password" required minlength="8">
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
          <small style="color:var(--muted);font-size:12px">
            Role menentukan dashboard dan hak akses akun tersebut.
          </small>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button type="submit" class="btn-ppdb btn-blue">Simpan Pengguna</button>
          <a class="btn-ppdb btn-white" style="border:1.5px solid var(--line)" href="<?= e(url('admin/users/index.php')) ?>">Batal</a>
        </div>
      </form>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
