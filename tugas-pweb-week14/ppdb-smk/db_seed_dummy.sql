-- ============================================================
-- DATA DUMMY PPDB — SMK Nusantara
--
-- Isi: 12 akun siswa, 12 baris biodata, 12 pendaftaran, berkas
-- (pas foto, KK, akta, rapor), dan riwayat perubahan status.
--
-- Pakai untuk demo dasbor, laporan PDF, dan uji tampilan.
-- Jangan dipakai pada database produksi.
--
-- Cara pakai:
--   mysql -u root -p db_ppdb_smk < db_seed_dummy.sql
--   (atau phpMyAdmin -> Import -> pilih berkas ini)
--
-- Setelah itu, buat berkas pas foto dummy:
--   php tools/seed_dummy_foto.php
--
-- Semua akun dummy memakai password: Siswa1234
--
-- Menghapus data dummy (jalankan berurutan, paling bawah ke atas):
--   DELETE FROM `riwayat_status` WHERE `id_pendaftaran` BETWEEN 101 AND 112;
--   DELETE FROM `berkas`         WHERE `id_pendaftaran` BETWEEN 101 AND 112;
--   DELETE FROM `pendaftaran`    WHERE `id_pendaftaran` BETWEEN 101 AND 112;
--   DELETE FROM `siswa`          WHERE `id_siswa`      BETWEEN 101 AND 112;
--   DELETE FROM `users`          WHERE `id_user`       BETWEEN 101 AND 112;
-- ============================================================

USE `db_ppdb_smk`;

-- ------------------------------------------------------------
-- 1. Akun siswa (id 101-112)
-- ------------------------------------------------------------
INSERT IGNORE INTO `users` (`id_user`, `nama`, `email`, `password`, `role`, `status`) VALUES
  (101, 'Ahmad Fauzi Ramadhan',   'ahmad.fauzi.ramadhan@student.smk-nusantara.sch.id',   '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (102, 'Siti Nurhaliza Putri',  'siti.nurhaliza.putri@student.smk-nusantara.sch.id',  '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (103, 'Bagus Pratama',         'bagus.pratama@student.smk-nusantara.sch.id',         '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (104, 'Putri Ayu Lestari',     'putri.ayu.lestari@student.smk-nusantara.sch.id',     '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (105, 'Rizky Maulana',         'rizky.maulana@student.smk-nusantara.sch.id',         '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (106, 'Nabila Zahra',          'nabila.zahra@student.smk-nusantara.sch.id',          '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (107, 'Dimas Prasetyo',        'dimas.prasetyo@student.smk-nusantara.sch.id',        '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (108, 'Anindya Kusuma',        'anindya.kusuma@student.smk-nusantara.sch.id',        '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (109, 'Rizky Firmansyah',      'rizky.firmansyah@student.smk-nusantara.sch.id',      '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (110, 'Gita Anindita',         'gita.anindita@student.smk-nusantara.sch.id',         '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (111, 'Fajar Nugroho',         'fajar.nugroho@student.smk-nusantara.sch.id',         '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'aktif'),
  (112, 'Widya Ningrum',         'widya.ningrum@student.smk-nusantara.sch.id',         '$2y$12$MEfkh7hOa1FkzRvZv32n0etG/W0zL2gd0gAh/drDmHr1xR061bM4W', 'siswa', 'nonaktif');

-- ------------------------------------------------------------
-- 2. Biodata siswa (id_siswa 101-112)
-- ------------------------------------------------------------
INSERT IGNORE INTO `siswa`
  (`id_siswa`, `id_user`, `nisn`, `nama_lengkap`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`,
   `agama`, `alamat`, `asal_sekolah`, `no_hp`) VALUES
  (101, 101, '0081234567', 'Ahmad Fauzi Ramadhan',   'Laki-laki', 'Surabaya',        '2008-03-12', 'Islam',   'Jl. Kenanga No. 12 RT 03 RW 05, Kel. Pedurungan, Kec. Pedurungan, Surabaya 60239',                    'SMPN 2 Surabaya',     '081234560101'),
  (102, 102, '0081234568', 'Siti Nurhaliza Putri', 'Perempuan', 'Malang',          '2008-07-25', 'Islam',   'Jl. Ijen No. 45 RT 01 RW 02, Kel. Oro-oro Dowo, Kec. Klojen, Malang 65119',                         'SMPN 1 Malang',       '081234560102'),
  (103, 103, '0081234569', 'Bagus Pratama',        'Laki-laki', 'Yogyakarta',      '2008-11-03', 'Islam',   'Jl. Kaliurang KM 5 No. 8 RT 05 RW 01, Kel. Tirta, Kec. Depok, Sleman 55281',                     'MTs Negeri 1 Sleman', '081234560103'),
  (104, 104, '0081234570', 'Putri Ayu Lestari',     'Perempuan', 'Bandung',         '2009-01-19', 'Islam',   'Jl. Cikutra No. 78 RT 06 RW 03, Kel. Cikutra, Kec. Cibeunying Kidul, Bandung 40124',               'SMPN 5 Bandung',      '081234560104'),
  (105, 105, '0081234571', 'Rizky Maulana',        'Laki-laki', 'Surabaya',        '2008-05-30', 'Islam',   'Jl. Darmo Permai III No. 9 RT 04 RW 06, Kel. Pradah Kali Kendal, Kec. Sukoharjo, Surabaya 60227', 'SMPN 8 Surabaya',    '081234560105'),
  (106, 106, '0081234572', 'Nabila Zahra',         'Perempuan', 'Jakarta Selatan', '2008-09-14', 'Islam',   'Jl. Tebet Barat Dalam No. 17 RT 02 RW 08, Kel. Tebet Barat, Kec. Tebet, Jakarta Selatan 12810',    'SMPN 3 Tebet',       '081234560106'),
  (107, 107, '0081234573', 'Dimas Prasetyo',       'Laki-laki', 'Semarang',        '2008-02-08', 'Kristen', 'Jl. Majapahit No. 30 RT 03 RW 04, Kel. Pedurungan, Kec. Pedurungan, Semarang 50235',              'SMPN 3 Semarang',    '081234560107'),
  (108, 108, '0081234574', 'Anindya Kusuma',       'Perempuan', 'Surakarta',       '2008-12-01', 'Islam',   'Jl. Slamet Riyadi No. 210 RT 06 RW 03, Kel. Sri Manahan, Kec. Laweyan, Surakarta 57131',              'SMPN 2 Surakarta',   '081234560108'),
  (109, 109, '0081234575', 'Rizky Firmansyah',     'Laki-laki', 'Bekasi',          '2009-03-22', 'Islam',   'Jl. Ahmad Yani No. 5 RT 01 RW 04, Kel. Cikarang Baru, Kec. Cikarang Barat, Bekasi 17530',               'SMPN 1 Cikarang',    '081234560109'),
  (110, 110, '0081234576', 'Gita Anindita',        'Perempuan', 'Bogor',           '2008-06-17', 'Islam',   'Jl. Pajajaran No. 88 RT 05 RW 02, Kel. Bantar Kemang, Kec. Bogor Tengah, Bogor 16153',              'SMPN 3 Bogor',       '081234560110'),
  (111, 111, '0081234577', 'Fajar Nugroho',        'Laki-laki', 'Yogyakarta',      '2008-08-25', 'Islam',   'Jl. Malioboro No. 12 RT 02 RW 05, Kel. Kraton, Kec. Gondomanan, Yogyakarta 50162',                  'SMPN 5 Yogyakarta',  '081234560111'),
  (112, 112, '0081234578', 'Widya Ningrum',        'Perempuan', 'Surabaya',        '2008-10-09', 'Islam',   'Jl. Rungkut Industri No. 14 RT 07 RW 02, Kel. Kalianget, Kec. Tegalsari, Surabaya 60272',           'SMPN 7 Surabaya',    '081234560112');

-- ------------------------------------------------------------
-- 3. Pendaftaran tahun ajaran 2026/2027
--    id_jurusan diambil dari kode jurusan, jadi tetap benar walau
--    urutan id_jurusan pada tabel jurusan berubah.
-- ------------------------------------------------------------
INSERT IGNORE INTO `pendaftaran`
  (`id_pendaftaran`, `no_pendaftaran`, `id_siswa`, `id_jurusan`, `tahun_ajaran`, `tanggal_daftar`, `status`) VALUES
  (101, 'PPDB-2026-01001', 101, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'RPL'), '2026/2027', '2026-06-15 09:12:00', 'Diterima'),
  (102, 'PPDB-2026-01002', 102, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'DKV'), '2026/2027', '2026-06-16 10:05:00', 'Diterima'),
  (103, 'PPDB-2026-01003', 103, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'TKJ'), '2026/2027', '2026-06-18 13:40:00', 'Diverifikasi'),
  (104, 'PPDB-2026-01004', 104, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'AKL'), '2026/2027', '2026-06-20 08:55:00', 'Diterima'),
  (105, 'PPDB-2026-01005', 105, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'TKJ'), '2026/2027', '2026-06-22 15:20:00', 'Ditolak'),
  (106, 'PPDB-2026-01006', 106, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'RPL'), '2026/2027', '2026-06-25 19:30:00', 'Menunggu'),
  (107, 'PPDB-2026-01007', 107, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'TKR'), '2026/2027', '2026-06-27 07:45:00', 'Diterima'),
  (108, 'PPDB-2026-01008', 108, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'DKV'), '2026/2027', '2026-07-02 11:10:00', 'Diverifikasi'),
  (109, 'PPDB-2026-01009', 109, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'AKL'), '2026/2027', '2026-07-05 16:25:00', 'Ditolak'),
  (110, 'PPDB-2026-01010', 110, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'RPL'), '2026/2027', '2026-07-08 14:05:00', 'Diterima'),
  (111, 'PPDB-2026-01011', 111, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'TKJ'), '2026/2027', '2026-07-12 09:00:00', 'Menunggu'),
  (112, 'PPDB-2026-01012', 112, (SELECT `id_jurusan` FROM `jurusan` WHERE `kode_jurusan` = 'TKR'), '2026/2027', '2026-07-15 10:35:00', 'Diterima');

-- ------------------------------------------------------------
-- 4. Berkas KK, akta, dan rapor untuk seluruh dummy siswa
--    Baris lama untuk pendaftaran dummy dibuang lebih dulu, supaya
--    berkas ini bisa dijalankan berulang kali.
-- ------------------------------------------------------------
DELETE FROM `berkas`         WHERE `id_pendaftaran` BETWEEN 101 AND 112;
DELETE FROM `riwayat_status` WHERE `id_pendaftaran` BETWEEN 101 AND 112;

INSERT INTO `berkas`
  (`id_pendaftaran`, `jenis_berkas`, `nama_file`, `nama_file_asli`, `mime_type`, `ukuran_file`, `status_verifikasi`, `tanggal_upload`)
SELECT p.`id_pendaftaran`,
       d.`jenis_berkas`,
       CONCAT('dummy-', RIGHT(p.`no_pendaftaran`, 5), '-', d.`jenis_berkas`, '.pdf'),
       CONCAT(d.`jenis_berkas`, ' ', s.`nama_lengkap`, '.pdf'),
       'application/pdf',
       0,
       CASE
         WHEN d.`jenis_berkas` = 'Rapor' AND p.`id_pendaftaran` IN (106, 111, 112) THEN 'pending'
         WHEN d.`jenis_berkas` = 'Rapor' AND p.`id_pendaftaran` = 105 THEN 'invalid'
         ELSE 'valid'
       END,
       p.`tanggal_daftar`
FROM `pendaftaran` p
JOIN `siswa` s ON s.`id_siswa` = p.`id_siswa`
JOIN (
  SELECT 'KK' AS `jenis_berkas`
  UNION ALL SELECT 'Akta'
  UNION ALL SELECT 'Rapor'
) AS d
WHERE p.`id_pendaftaran` BETWEEN 101 AND 112;

-- ------------------------------------------------------------
-- 5. Pas foto
--    Berkas foto dibuat oleh tools/seed_dummy_foto.php supaya
--    thumbnail di halaman verifikasi tidak broken.
-- ------------------------------------------------------------
INSERT INTO `berkas`
  (`id_pendaftaran`, `jenis_berkas`, `nama_file`, `nama_file_asli`, `mime_type`, `ukuran_file`, `status_verifikasi`, `tanggal_upload`)
SELECT p.`id_pendaftaran`,
       'Foto',
       CONCAT('dummy-foto-', RIGHT(p.`no_pendaftaran`, 5), '.png'),
       CONCAT('pas foto ', s.`nama_lengkap`, '.png'),
       'image/png',
       0,
       CASE
         WHEN p.`id_pendaftaran` = 105 THEN 'invalid'
         WHEN p.`id_pendaftaran` = 106 THEN 'pending'
         ELSE 'valid'
       END,
       p.`tanggal_daftar`
FROM `pendaftaran` p
JOIN `siswa` s ON s.`id_siswa` = p.`id_siswa`
WHERE p.`id_pendaftaran` BETWEEN 101 AND 112
  AND p.`id_pendaftaran` NOT IN (104, 109, 111);

-- ------------------------------------------------------------
-- 6. Riwayat perubahan status
-- ------------------------------------------------------------
INSERT INTO `riwayat_status`
  (`id_pendaftaran`, `status_sebelumnya`, `status_baru`, `catatan`, `id_admin`, `tanggal_perubahan`)
SELECT p.`id_pendaftaran`,
       'Menunggu',
       'Diverifikasi',
       'Berkas pendaftaran lengkap.',
       1,
       p.`tanggal_daftar` + INTERVAL 2 DAY
FROM `pendaftaran` p
WHERE p.`id_pendaftaran` BETWEEN 101 AND 112
  AND p.`status` IN ('Diverifikasi', 'Diterima');

INSERT INTO `riwayat_status`
  (`id_pendaftaran`, `status_sebelumnya`, `status_baru`, `catatan`, `id_admin`, `tanggal_perubahan`)
SELECT p.`id_pendaftaran`,
       'Diverifikasi',
       p.`status`,
       CASE p.`id_pendaftaran`
         WHEN 105 THEN 'Foto pendaftar tidak terbaca, berkas tidak dapat diverifikasi.'
         WHEN 109 THEN 'Nilai rapor tidak memenuhi syarat jalur pendaftaran.'
         ELSE 'Pendaftar dinyatakan lolos seleksi.'
       END,
       1,
       p.`tanggal_daftar` + INTERVAL 4 DAY
FROM `pendaftaran` p
WHERE p.`id_pendaftaran` BETWEEN 101 AND 112
  AND p.`status` IN ('Diterima', 'Ditolak');
