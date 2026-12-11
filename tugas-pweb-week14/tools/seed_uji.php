<?php
/**
 * Seed data uji untuk db_ppdb_smk_test.
 *
 * Hanya mengisi database uji; database produksi tidak disentuh.
 * Password semua akun uji: "Uji12345"
 *
 * Data sengaja dibuat banyak (ratusan baris) supaya laporan PDF benar-benar
 * berpindah halaman. Nama setiap siswa diberi awalan penanda unik "PJBxxx"
 * dan diakhiri kata "Pembungkusan" supaya pengujian otomatis bisa memastikan
 * tidak ada baris tabel yang terbelah antarhalaman.
 */

// Nama database uji bisa dioverride lewat environment variable DB_UJI
// supaya skrip pengujian dan skrip ini selalu memakai database yang sama.
$dbUji = (string) (getenv('DB_UJI') ?: 'db_ppdb_smk_test');

$db = new PDO("mysql:host=localhost;dbname=$dbUji;charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$hash = password_hash('Uji12345', PASSWORD_BCRYPT);

$akun = [
    ['Admin PPDB',       'admin@smknusantara.sch.id',      'admin'],
    ['Panitia PPDB',     'panitia@smknusantara.sch.id',    'panitia'],
    ['Verifikator PPDB', 'verifikator@smknusantara.sch.id', 'verifikator'],
];

$stmt = $db->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
foreach ($akun as $a) {
    $stmt->execute([$a[0], $a[1], $hash, $a[2]]);
}

// Siswa dengan nama panjang/beraksen supaya konversi karakter PDF ikut diuji.
$siswa = [
    ['Ahmad Fauzi Ramadhan',              'Laki-laki', 'SMP Negeri 1 Jakarta Pusat'],
    ['Siti Nurhaliza binti Muhammad A.', 'Perempuan', 'SMP Islam Terpadu Al-Falah'],
    ['Budi Santoso Prasetyo Wibowo',     'Laki-laki', 'SMP Negeri 3 Bandung'],
    ['Mélati Anggraini',                 'Perempuan', 'SMP Katolik Santo Yusuf'],
    ['Reza Kurniawan Pratama',           'Laki-laki', 'SMP Negeri 7 Semarang'],
    ['Zainal Abidin',                    'Laki-laki', 'SMP Negeri 2 Surabaya'],
];

$stmt  = $db->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'siswa')");
$stmtS = $db->prepare("INSERT INTO siswa (id_user, nisn, nama_lengkap, jenis_kelamin, asal_sekolah, agama, tempat_lahir, tanggal_lahir, alamat, no_hp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

/**
 * Nama uji: awalan penanda unik + nama asli + ekor panjang.
 * Penanda "PJBxxx" selalu di baris pertama sel, ekor "Pembungkusan" selalu
 * di baris kedua atau seterusnya.
 */
function namaUji(int $nomor, string $asli): string {
    return sprintf(
        'PJB%03d %s Siswa Pendaftaran Uji Nama Panjang Sekali Untuk Menguji Pembungkusan Baris',
        $nomor,
        $asli
    );
}

$no = 0;
foreach ($siswa as $s) {
    $no++;
    $email = 'siswa' . $no . '@smknusantara.sch.id';
    $stmt->execute([$s[0], $email, $hash]);
    $idUser = (int) $db->lastInsertId();
    $stmtS->execute([
        $idUser,
        '32165487' . str_pad((string) $no, 2, '0', STR_PAD_LEFT),
        namaUji($no, $s[0]),
        $s[1],
        $s[2],
        'Islam',
        'Jakarta',
        '2008-0' . $no . '-15',
        'Jl. Contoh Nomor ' . $no . ', Jakarta Pusat',
        '08120000000' . $no,
    ]);
}

// Pendaftaran: dua tahun ajaran, empat status, lima jurusan.
// Enam siswa pertama mendaftarkan diri pada kedua tahun ajaran.
$status  = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];
$jurusan = [1, 2, 3, 4, 5];
$tahun   = ['2026/2027', '2025/2026'];

$stmtP = $db->prepare("INSERT INTO pendaftaran (no_pendaftaran, id_siswa, id_jurusan, tahun_ajaran, tanggal_daftar, status) VALUES (?, ?, ?, ?, ?, ?)");

$jumlah = 0;
foreach ($tahun as $ti => $th) {
    foreach (range(1, 6) as $s) {
        $jumlah++;
        $idSiswa  = $s;
        $idJurusan = $jurusan[($jumlah - 1) % 5];
        $st       = $status[($jumlah - 1) % 4];
        $tanggal  = sprintf('2026-%02d-%02d 08:00:00', ($jumlah % 12) + 1, ($jumlah % 28) + 1);
        $stmtP->execute([
            sprintf('PPDB-%s-%04d', substr($th, 0, 4), $jumlah),
            $idSiswa,
            $idJurusan,
            $th,
            $tanggal,
            $st,
        ]);
    }
}

// Siswa tambahan supaya laporan PDF benar-benar berpindah halaman.
// Seluruhnya mendaftar pada tahun ajaran aktif.
$tambahan = (int) (getenv('SEED_TAMBAHAN') ?: 140);

for ($i = 0; $i < $tambahan; $i++) {
    $no++;
    $email = 'siswa' . $no . '@smknusantara.sch.id';
    $stmt->execute(['Siswa Uji Nomor ' . $no, $email, $hash]);
    $idUser = (int) $db->lastInsertId();
    $stmtS->execute([
        $idUser,
        '3' . str_pad((string) (16548700 + $no), 9, '0', STR_PAD_LEFT),
        namaUji($no, 'Siswa Uji Nomor ' . $no),
        $i % 2 === 0 ? 'Laki-laki' : 'Perempuan',
        'SMP Negeri ' . (($i % 20) + 1) . ' Jakarta',
        'Islam',
        'Jakarta',
        sprintf('2008-%02d-%02d', ($i % 12) + 1, ($i % 28) + 1),
        'Jl. Contoh Nomor ' . $no . ', Jakarta Pusat',
        '0812000' . str_pad((string) $no, 4, '0', STR_PAD_LEFT),
    ]);

    $jumlah++;
    $stmtP->execute([
        sprintf('PPDB-2026-%04d', $jumlah),
        $no,
        $jurusan[($jumlah - 1) % 5],
        '2026/2027',
        sprintf('2026-%02d-%02d 09:00:00', ($jumlah % 12) + 1, ($jumlah % 28) + 1),
        $status[($jumlah - 1) % 4],
    ]);
}

// Satu siswa tanpa pendaftaran — untuk menguji tombol bukti yang harus absen.
$stmt->execute(['Siswa Tanpa Pendaftaran', 'tanpapendaftaran@smknusantara.sch.id', $hash]);
$idUser = (int) $db->lastInsertId();
$stmtS->execute([$idUser, '3216548799', 'Siswa Tanpa Pendaftaran', 'Perempuan', 'SMP Negeri 9', 'Islam', 'Jakarta', '2008-09-09', 'Jl. Kosong', '08120000099']);

// Satu berkas pas foto milik siswa pertama, supaya pemeriksaan kepemilikan
// berkas foto (siswa lain tidak boleh melihatnya) ikut teruji.
$stmtB = $db->prepare(
    "INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file, nama_file_asli, mime_type, ukuran_file, status_verifikasi)
     VALUES (?, 'Foto', ?, 'foto-uji.jpg', 'image/jpeg', 1, 'pending')"
);
$stmtB->execute([1, 'uji-foto-siswa-1.jpg']);

printf(
    "seed selesai: %d pendaftaran, %d siswa, 3 petugas\n",
    $jumlah,
    $no + 1
);
