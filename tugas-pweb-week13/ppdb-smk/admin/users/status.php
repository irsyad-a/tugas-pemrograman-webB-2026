<?php
/**
 * Manajemen Pengguna — Aktif / Nonaktifkan Akun.
 *
 * Menonaktifkan akun dipakai sebagai alternatif aman menghapus akun:
 * data dan riwayat pendaftaran tetap tersimpan, akun tidak bisa login.
 */

require_once __DIR__ . '/../../includes/user.php';
requireRole('admin');

$db   = getDB();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /ppdb-smk/admin/users/index.php');
    exit;
}

verifyCsrf();

$id        = (int) ($_POST['id_user'] ?? 0);
$statusBaru = $_POST['status'] ?? '';
$target    = $id > 0 ? findUser($db, $id) : null;

if (!$target) {
    flashSet('err', 'Pengguna yang dimaksud tidak ditemukan.');
} elseif (!in_array($statusBaru, ['aktif', 'nonaktif'], true)) {
    flashSet('err', 'Status tidak valid.');
} elseif ($target['status'] === $statusBaru) {
    flashSet('err', 'Status akun sudah ' . ($statusBaru === 'aktif' ? 'aktif' : 'nonaktif') . '.');
} elseif ($statusBaru === 'nonaktif' && $target['role'] === 'admin' && countAdminAktifLain($db, $id) === 0) {
    // Jangan sampai tidak ada admin aktif sama sekali.
    flashSet('err', 'Admin aktif terakhir tidak dapat dinonaktifkan.');
} elseif ((int) $id === (int) $user['id_user']) {
    flashSet('err', 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.');
} else {
    $upd = $db->prepare("UPDATE users SET status = ? WHERE id_user = ?");
    $upd->execute([$statusBaru, $id]);
    flashSet('ok', 'Status akun "' . $target['nama'] . '" diubah menjadi ' . $statusBaru . '.');
}

header('Location: /ppdb-smk/admin/users/index.php');
exit;
