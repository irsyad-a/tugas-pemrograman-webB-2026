<?php
/**
 * Manajemen Pengguna — Hapus Akun (DELETE).
 *
 * Penghapusan selalu memakai POST. Akun yang masih punya data terkait
 * tidak boleh dihapus permanen; administrator menonaktifkannya saja.
 */

require_once __DIR__ . '/../../includes/user.php';
requireRole('admin');

$db   = getDB();
$user = currentUser();

// Halaman ini hanya boleh dipanggil lewat POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /ppdb-smk/admin/users/index.php');
    exit;
}

verifyCsrf();

$id     = (int) ($_POST['id_user'] ?? 0);
$target = $id > 0 ? findUser($db, $id) : null;

if (!$target) {
    flashSet('err', 'Pengguna yang dimaksud tidak ditemukan.');
} elseif ((int) $id === (int) $user['id_user']) {
    // Melindungi akun yang sedang dipakai, termasuk admin terakhir.
    flashSet('err', 'Akun yang sedang Anda gunakan tidak dapat dihapus.');
} elseif (userHasRelasi($db, $id)) {
    // Menghapus akun ini akan ikut menghapus riwayat pendaftaran siswa.
    flashSet('err', 'Akun masih memiliki data pendaftaran atau riwayat sehingga tidak dapat dihapus. Gunakan tombol Nonaktifkan.');
} elseif ($target['role'] === 'admin' && countAdminAktifLain($db, $id) === 0) {
    flashSet('err', 'Akun admin terakhir tidak dapat dihapus.');
} else {
    $del = $db->prepare("DELETE FROM users WHERE id_user = ?");
    $del->execute([$id]);
    flashSet('ok', 'Pengguna "' . $target['nama'] . '" berhasil dihapus.');
}

header('Location: /ppdb-smk/admin/users/index.php');
exit;
