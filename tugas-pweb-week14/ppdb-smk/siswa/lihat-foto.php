<?php
/**
 * lihat-foto.php — Private image server untuk pas foto pendaftar.
 *
 * Hanya bisa diakses oleh siswa yang memiliki foto tersebut.
 * Tidak ada HTML output — hanya binary image dengan header yang benar.
 */

require_once __DIR__ . '/../includes/auth.php';
requireSiswa();

$user = currentUser();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$db = getDB();

// Verifikasi kepemilikan: berkas milik pendaftaran milik siswa yang login
$stmt = $db->prepare("
    SELECT b.nama_file, b.mime_type
    FROM berkas b
    INNER JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
    INNER JOIN siswa       s ON s.id_siswa       = p.id_siswa
    WHERE b.id_berkas   = :id
      AND b.jenis_berkas = 'Foto'
      AND s.id_user     = :uid
    LIMIT 1
");
$stmt->execute(['id' => $id, 'uid' => $user['id_user']]);
$berkas = $stmt->fetch();

if (!$berkas || !in_array($berkas['mime_type'], ['image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    exit('Foto tidak ditemukan atau akses ditolak.');
}

$filename = basename((string)$berkas['nama_file']);
$path     = __DIR__ . '/../uploads/foto/' . $filename;

if (!is_file($path)) {
    http_response_code(404);
    exit('File foto tidak tersedia di server.');
}

// Output binary image
header('Content-Type: '        . $berkas['mime_type']);
header('Content-Length: '      . (string)filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Disposition: inline; filename="foto-pendaftar"');
readfile($path);
exit;
