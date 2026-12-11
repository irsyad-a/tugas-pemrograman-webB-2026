<?php
/**
 * Contoh override lokal untuk config/app.php (opsional).
 *
 * Salin file ini menjadi `config/app.local.php` di folder yang sama
 * (file `app.local.php` diabaikan oleh Git) bila APP_BASE tidak bisa
 * dideteksi otomatis, atau environment variable APP_BASE tidak tersedia.
 *
 * Nilai di bawah dipakai hanya bila folder aplikasi benar-benar berada
 * di '/ppdb-smk' pada document root server.
 */

define('APP_BASE', '/ppdb-smk');
