<?php
/**
 * admin/lihat-foto.php — Private image server untuk admin.
 *
 * Admin dan Verifikator dapat melihat foto pas pendaftar manapun
 * (tanpa cek kepemilikan siswa).
 */

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin', 'verifikator');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT nama_file, mime_type
    FROM berkas
    WHERE id_berkas = ? AND jenis_berkas = 'Foto'
    LIMIT 1
");
$stmt->execute([$id]);
$berkas = $stmt->fetch();

if (!$berkas || !in_array($berkas['mime_type'], ['image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$filename = basename((string)$berkas['nama_file']);
$path     = __DIR__ . '/../uploads/foto/' . $filename;

if (!is_file($path)) {
    http_response_code(404);
    exit('File foto tidak tersedia di server.');
}

header('Content-Type: '        . $berkas['mime_type']);
header('Content-Length: '      . (string)filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Disposition: inline; filename="foto-pendaftar"');
readfile($path);
exit;
