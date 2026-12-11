<?php
// Koneksi ke database menggunakan PDO.
// Untuk override konfigurasi lokal tanpa mengubah file ini, salin
// `database.example.php` menjadi `database.local.php` (diabaikan Git),
// atau atur environment variable DB_PASSWORD.

if (is_file(__DIR__ . '/database.local.php')) {
    require_once __DIR__ . '/database.local.php';
}

if (!defined('DB_HOST'))    define('DB_HOST', getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost');
if (!defined('DB_NAME'))    define('DB_NAME', getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'db_ppdb_smk');
if (!defined('DB_USER'))    define('DB_USER', getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
if (!defined('DB_PASS'))    define('DB_PASS', getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Jangan tampilkan detail koneksi ke browser.
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(503);
        exit('Layanan tidak tersedia. Coba beberapa saat lagi.');
    }
    return $pdo;
}
