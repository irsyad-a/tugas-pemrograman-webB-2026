<?php
/**
 * Buat berkas pas foto untuk data dummy.
 *
 * Berkas `ppdb-smk/db_seed_dummy.sql` memasukkan baris tabel `berkas`
 * untuk pas foto, tetapi berkas gambarnya sendiri tidak ikut, karena folder
 * `ppdb-smk/uploads/` tidak masuk Git. Skrip ini menggambar gambar pengganti
 * (abu-abu dengan inisial nama) untuk setiap baris pas foto dummy, lalu
 * memperbarui kolom `ukuran_file`.
 *
 * Berkas yang sudah ada tidak ditimpa, jadi skrip aman dijalankan berulang
 * kali. Kolom `nama_file` yang diproses hanya yang berawalan `dummy-`.
 *
 * Cara pakai:
 *   php tools/seed_dummy_foto.php
 */

require_once __DIR__ . '/../ppdb-smk/config/database.php';

if (!extension_loaded('gd')) {
    fwrite(STDERR, "Ekstensi GD belum aktif. Aktifkan extension=gd pada php.ini.\n");
    exit(1);
}

$folder = __DIR__ . '/../ppdb-smk/uploads/foto';
if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
    fwrite(STDERR, "Folder uploads/foto tidak dapat dibuat: $folder\n");
    exit(1);
}

$stmt = getDB()->query("
    SELECT b.id_berkas, b.nama_file, s.nama_lengkap
    FROM berkas b
    JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
    JOIN siswa s       ON s.id_siswa      = p.id_siswa
    WHERE b.jenis_berkas = 'Foto' AND b.nama_file LIKE 'dummy-%'
");
$baris = $stmt->fetchAll();

if (!$baris) {
    echo "Tidak ada baris pas foto dummy di database.\n";
    echo "Jalankan dulu: mysql -u root -p db_ppdb_smk < ppdb-smk/db_seed_dummy.sql\n";
    exit(0);
}

/** Gambar pengganti berformat 3x4 dengan inisial nama. */
function gambarPengganti(string $inisial): GdImage {
    $lebar = 480;
    $tinggi = 600;

    $gambar = imagecreatetruecolor($lebar, $tinggi);
    $latar  = imagecolorallocate($gambar, 240, 241, 244);
    $bentuk = imagecolorallocate($gambar, 203, 207, 214);
    $teks   = imagecolorallocate($gambar, 118, 123, 132);
    $garis  = imagecolorallocate($gambar, 222, 225, 230);

    imagefilledrectangle($gambar, 0, 0, $lebar, $tinggi, $latar);
    imagefilledellipse($gambar, 240, 210, 150, 150, $bentuk);
    imagefilledellipse($gambar, 240, 520, 300, 260, $bentuk);
    imagerectangle($gambar, 1, 1, $lebar - 2, $tinggi - 2, $garis);

    $kecil = imagecreatetruecolor(60, 14);
    imagefilledrectangle($kecil, 0, 0, 59, 13, $latar);
    imagestring($kecil, 5, 22, 0, $inisial, $teks);
    imagecopyresampled($gambar, $kecil, 205, 285, 0, 0, 70, 18, 60, 14);

    return $gambar;
}

/** Huruf awal nama: satu huruf dari kata pertama dan satu dari kata kedua. */
function inisial(string $nama): string {
    $kata = preg_split('/\s+/', trim($nama)) ?: [];
    $a = mb_substr($kata[0] ?? '?', 0, 1);
    $b = count($kata) > 1 ? mb_substr($kata[1], 0, 1) : '';
    return mb_strtoupper($a . $b);
}

$dibuat = 0;
$ada   = 0;
$db    = getDB();
$upd   = $db->prepare('UPDATE berkas SET ukuran_file = ? WHERE id_berkas = ?');

foreach ($baris as $b) {
    $tujuan = $folder . '/' . basename($b['nama_file']);

    if (is_file($tujuan)) {
        $ada++;
        continue;
    }

    $gambar = gambarPengganti(inisial($b['nama_lengkap']));
    imagepng($gambar, $tujuan);
    imagedestroy($gambar);

    $upd->execute([filesize($tujuan), $b['id_berkas']]);
    $dibuat++;
    echo "Dibuat: {$b['nama_file']} ({$b['nama_lengkap']})\n";
}

echo "\nSelesai. Dibuat: $dibuat, sudah ada: $ada.\n";
