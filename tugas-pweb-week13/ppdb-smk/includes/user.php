<?php
// Helper untuk modul manajemen pengguna (admin/users/).
// Fungsi-fungsi ini hanya dipakai di dalam modul tersebut.

require_once __DIR__ . '/auth.php';

/**
 * Ambil satu data pengguna berdasarkan id.
 * Mengembalikan null bila id tidak ada.
 */
function findUser(PDO $db, int $id): ?array {
    $stmt = $db->prepare("SELECT id_user, nama, email, role, status, created_at, updated_at FROM users WHERE id_user = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ? $row : null;
}

/**
 * True bila akun masih punya data terkait:
 * biodata siswa atau riwayat perubahan status pendaftaran.
 * Akun seperti ini tidak boleh dihapus permanen agar riwayat tetap utuh.
 */
function userHasRelasi(PDO $db, int $id): bool {
    $stmt = $db->prepare("
        SELECT
            (SELECT COUNT(*) FROM siswa          WHERE id_user  = ?) +
            (SELECT COUNT(*) FROM riwayat_status WHERE id_admin = ?) AS total
    ");
    $stmt->execute([$id, $id]);
    return ((int) $stmt->fetchColumn()) > 0;
}

/**
 * Jumlah akun admin yang masih aktif, selain akun yang sedang diproses.
 * Dipakai agar admin aktif terakhir tidak hilang dari sistem.
 */
function countAdminAktifLain(PDO $db, int $id): int {
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'aktif' AND id_user <> ?");
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
}
