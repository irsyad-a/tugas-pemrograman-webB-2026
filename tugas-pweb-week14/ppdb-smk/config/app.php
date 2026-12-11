<?php
/**
 * Konfigurasi dasar aplikasi.
 *
 * Berisi konstanta yang dipakai seluruh aplikasi:
 * - APP_BASE         : prefix URL folder aplikasi (tanpa garis miring di akhir)
 * - APP_TAHUN_AJARAN : tahun ajaran aktif
 * - APP_NAME         : nama sekolah untuk judul & kop laporan PDF
 *
 * APP_BASE tidak ditulis manual. Nilainya ditentukan dari lokasi folder
 * aplikasi dibandingkan DOCUMENT_ROOT server, sehingga aplikasi tetap benar
 * ketika foldernya dipindah atau diganti nama (mis. "/ppdb-smk" menjadi
 * "/tugas_week_12-14/ppdb-smk") tanpa perlu menyunting kode.
 */

// Override manual untuk server yang tidak bisa dideteksi otomatis.
// Salin config/app.example.php menjadi config/app.local.php lalu isi nilainya.
if (is_file(__DIR__ . '/app.local.php')) {
    require_once __DIR__ . '/app.local.php';
}

if (!defined('APP_BASE')) {
    $base = getenv('APP_BASE');

    if ($base === false || $base === '') {
        // Bandingkan folder aplikasi dengan DOCUMENT_ROOT; selisihnya = prefix.
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
            ? realpath($_SERVER['DOCUMENT_ROOT'])
            : false;
        $appDir  = realpath(__DIR__ . '/..');
        $base    = '/ppdb-smk';

        if ($docRoot && $appDir && stripos($appDir, $docRoot) === 0) {
            $rel = str_replace('\\', '/', substr($appDir, strlen($docRoot)));
            $base = rtrim($rel, '/');
        }
    }

    // Normalisasi separator: nilai dari environment variable bisa memakai
    // backslash Windows, sedangkan URL harus memakai garis miring.
    define('APP_BASE', rtrim(str_replace('\\', '/', $base), '/'));
}

if (!defined('APP_TAHUN_AJARAN')) {
    define('APP_TAHUN_AJARAN', '2026/2027');
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'SMK Nusantara');
}

/**
 * Bangun URL absolut dari path relatif terhadap folder aplikasi.
 * url('admin/siswa.php') -> url('admin/siswa.php')
 */
function url(string $path = ''): string {
    $base = APP_BASE;
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . $path;
}
