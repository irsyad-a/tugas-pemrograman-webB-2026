<?php
/**
 * Contoh konfigurasi koneksi database lokal (opsional).
 *
 * Salin file ini menjadi `database.local.php` di folder yang sama
 * (file `database.local.php` diabaikan oleh Git) atau gunakan
 * environment variable `DB_PASSWORD` tanpa menyalin file ini.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_ppdb_smk');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_CHARSET', 'utf8mb4');
