<?php
/**
 * Helper untuk tools/app_base_test.php.
 *
 * Menjalankan satu skenario konfigurasi dan mencetak hasilnya sebagai JSON.
 * Dipanggil sebagai proses terpisah supaya setiap skenario memakai konstanta
 * yang bersih (APP_BASE hanya bisa didefinisikan sekali per proses).
 *
 * Variabel lingkungan:
 *   APP_DIR      folder aplikasi yang dipakai (wajib)
 *   APP_DOCROOT  DOCUMENT_ROOT yang disimulasikan (kosong = tidak ada)
 */

$appDir = (string) (getenv('APP_DIR') ?: '');
if ($appDir === '') {
    fwrite(STDERR, "APP_DIR belum diisi\n");
    exit(1);
}

$docRoot = (string) (getenv('APP_DOCROOT') ?: '');
$_SERVER['DOCUMENT_ROOT'] = $docRoot;

require_once $appDir . '/config/app.php';

echo json_encode([
    'base'  => APP_BASE,
    'tahun' => APP_TAHUN_AJARAN,
    'nama'  => APP_NAME,
    'url1'  => url('admin/siswa.php'),
    'url2'  => url(),
    'url3'  => url('/admin/siswa.php'),
], JSON_UNESCAPED_SLASHES), "\n";
