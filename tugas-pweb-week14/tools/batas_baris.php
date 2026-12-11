<?php
/**
 * Cetak batas baris laporan yang sedang berlaku.
 *
 * Dipakai skrip pengujian untuk menghitung berapa baris yang seharusnya
 * tampil pada halaman laporan dan PDF. Nilai bisa dikoverride lewat
 * environment variable LAPORAN_MAX_BARIS (dipakai pada pengujian saja).
 */

require_once __DIR__ . '/../ppdb-smk/includes/laporan.php';

echo LAPORAN_MAX_BARIS, "\n";
