-- ============================================================
-- Database: db_ppdb_smk
-- SMK Nusantara - PPDB Online
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_ppdb_smk`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_ppdb_smk`;

-- ------------------------------------------------------------
-- 1. users — akun login (admin, panitia, verifikator, siswa)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id_user`     INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nama`        VARCHAR(128)    NOT NULL,
  `email`       VARCHAR(128)    NOT NULL,
  `password`    VARCHAR(255)    NOT NULL,
  `role`        ENUM('admin','panitia','verifikator','siswa') NOT NULL DEFAULT 'siswa',
  `status`      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. siswa — biodata calon siswa (1:1 dengan users)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `siswa` (
  `id_siswa`      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `id_user`       INT UNSIGNED  NOT NULL,
  `nisn`          VARCHAR(10)   DEFAULT NULL,
  `nama_lengkap`  VARCHAR(128)  NOT NULL,
  `jenis_kelamin` ENUM('Laki-laki','Perempuan') NOT NULL,
  `tempat_lahir`  VARCHAR(64)   DEFAULT NULL,
  `tanggal_lahir` DATE          DEFAULT NULL,
  `agama`         ENUM('Islam','Kristen','Katolik','Hindu','Buddha','Konghucu') DEFAULT NULL,
  `alamat`        TEXT          DEFAULT NULL,
  `asal_sekolah`  VARCHAR(128)  DEFAULT NULL,
  `no_hp`         VARCHAR(16)   DEFAULT NULL,
  `updated_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_siswa`),
  UNIQUE KEY `uq_id_user` (`id_user`),
  UNIQUE KEY `uq_nisn`    (`nisn`),
  CONSTRAINT `fk_siswa_user` FOREIGN KEY (`id_user`)
    REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. jurusan — program keahlian
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jurusan` (
  `id_jurusan`   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `kode_jurusan` VARCHAR(8)    NOT NULL,
  `nama_jurusan` VARCHAR(100)  NOT NULL,
  `kuota`        SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `deskripsi`    TEXT          DEFAULT NULL,
  `aktif`        TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_jurusan`),
  UNIQUE KEY `uq_kode` (`kode_jurusan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed jurusan awal
INSERT INTO `jurusan` (`kode_jurusan`, `nama_jurusan`, `kuota`, `deskripsi`) VALUES
  ('RPL',  'Rekayasa Perangkat Lunak',          36, 'Mempelajari pengembangan perangkat lunak dan aplikasi berbasis web maupun mobile.'),
  ('TKJ',  'Teknik Komputer dan Jaringan',      36, 'Mempelajari instalasi, konfigurasi, dan pemeliharaan jaringan komputer.'),
  ('AKL',  'Akuntansi dan Keuangan Lembaga',    30, 'Mempelajari pencatatan keuangan, perpajakan, dan akuntansi perusahaan.'),
  ('DKV',  'Desain Komunikasi Visual',          36, 'Mempelajari desain grafis, animasi, fotografi, videografi, dan media komunikasi visual.'),
  ('TKR',  'Teknik Kendaraan Ringan',            30, 'Mempelajari perawatan dan perbaikan kendaraan bermotor roda empat.');

-- ------------------------------------------------------------
-- 4. pendaftaran — transaksi pendaftaran siswa
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pendaftaran` (
  `id_pendaftaran`  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `no_pendaftaran`  VARCHAR(20)   NOT NULL,
  `id_siswa`        INT UNSIGNED  NOT NULL,
  `id_jurusan`      INT UNSIGNED  NOT NULL,
  `tahun_ajaran`    VARCHAR(9)    NOT NULL DEFAULT '2026/2027',
  `tanggal_daftar`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status`          ENUM('Menunggu','Diverifikasi','Diterima','Ditolak')
                    NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_pendaftaran`),
  UNIQUE KEY `uq_no_pendaftaran` (`no_pendaftaran`),
  UNIQUE KEY `uq_siswa_tahun`    (`id_siswa`, `tahun_ajaran`),
  CONSTRAINT `fk_pend_siswa`   FOREIGN KEY (`id_siswa`)   REFERENCES `siswa`    (`id_siswa`)   ON DELETE CASCADE,
  CONSTRAINT `fk_pend_jurusan` FOREIGN KEY (`id_jurusan`) REFERENCES `jurusan`  (`id_jurusan`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. berkas — metadata dokumen yang diunggah
--    Week 12: ditambahkan kolom nama_file_asli, mime_type,
--             ukuran_file, status_verifikasi untuk fitur upload foto
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `berkas` (
  `id_berkas`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `id_pendaftaran`      INT UNSIGNED  NOT NULL,
  `jenis_berkas`        ENUM('KK','Akta','Rapor','Foto','Ijazah') NOT NULL,
  `nama_file`           VARCHAR(255)  NOT NULL,
  `nama_file_asli`      VARCHAR(255)  NOT NULL DEFAULT '',
  `mime_type`           VARCHAR(100)  NOT NULL DEFAULT '',
  `ukuran_file`         INT UNSIGNED  NOT NULL DEFAULT 0,
  `status_verifikasi`   ENUM('pending','valid','invalid') NOT NULL DEFAULT 'pending',
  `tanggal_upload`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_berkas`),
  CONSTRAINT `fk_berkas_pend` FOREIGN KEY (`id_pendaftaran`)
    REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. riwayat_status — audit trail perubahan status
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `riwayat_status` (
  `id_riwayat`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `id_pendaftaran`    INT UNSIGNED  NOT NULL,
  `status_sebelumnya` VARCHAR(20)   DEFAULT NULL,
  `status_baru`       VARCHAR(20)   NOT NULL,
  `catatan`           TEXT          DEFAULT NULL,
  `id_admin`          INT UNSIGNED  DEFAULT NULL,
  `tanggal_perubahan` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_riwayat`),
  CONSTRAINT `fk_riwayat_pend`  FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE,
  CONSTRAINT `fk_riwayat_admin` FOREIGN KEY (`id_admin`)       REFERENCES `users`        (`id_user`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Akun default — ganti password setelah import!
--   admin      : admin@smknusantara.sch.id      / admin123
--   panitia    : panitia@smknusantara.sch.id    / Panitia123
--   verifikator: verifikator@smknusantara.sch.id / Verifikator123
-- Semua password di-hash bcrypt. INSERT memakai "WHERE NOT EXISTS"
-- supaya import berulang kali tidak menghasilkan error email duplikat.
-- ------------------------------------------------------------
INSERT INTO `users` (`nama`, `email`, `password`, `role`, `status`)
SELECT 'Admin PPDB', 'admin@smknusantara.sch.id',
       '$2y$10$jfUKUv915jMveSOYZT7Ob./8Wf2ZLuly6zV45hLEvsJmB2SCEgAi6',
       'admin', 'aktif'
WHERE NOT EXISTS (
    SELECT 1 FROM `users` WHERE `email` = 'admin@smknusantara.sch.id'
);

INSERT INTO `users` (`nama`, `email`, `password`, `role`, `status`)
SELECT 'Panitia PPDB', 'panitia@smknusantara.sch.id',
       '$2y$12$HSFPsJOFmElySRLOnfq0eemeVHn21zA0IeAOTR6WtGiaOtJd2/VAq',
       'panitia', 'aktif'
WHERE NOT EXISTS (
    SELECT 1 FROM `users` WHERE `email` = 'panitia@smknusantara.sch.id'
);

INSERT INTO `users` (`nama`, `email`, `password`, `role`, `status`)
SELECT 'Verifikator PPDB', 'verifikator@smknusantara.sch.id',
       '$2y$12$fxKAXRuFJdB9MzCgPGqVVe1tZEw9IwztyReGDsZjmEQ8RD6beCpIS',
       'verifikator', 'aktif'
WHERE NOT EXISTS (
    SELECT 1 FROM `users` WHERE `email` = 'verifikator@smknusantara.sch.id'
);


-- ============================================================
-- MIGRATION WEEK 12 — Jalankan pada database yang sudah ada
--   dari Week 11 (jika tabel berkas sudah ada tanpa kolom baru).
-- ============================================================
-- Jalankan blok di bawah ini HANYA jika berkas sudah ada.
-- Jika import database.sql segar (baru), abaikan blok ini
-- karena CREATE TABLE IF NOT EXISTS di atas sudah mencakup kolom-kolom baru.

-- ALTER TABLE `berkas`
--   ADD COLUMN `nama_file_asli`    VARCHAR(255)                        NOT NULL DEFAULT '' AFTER `nama_file`,
--   ADD COLUMN `mime_type`         VARCHAR(100)                        NOT NULL DEFAULT '' AFTER `nama_file_asli`,
--   ADD COLUMN `ukuran_file`       INT UNSIGNED                        NOT NULL DEFAULT 0  AFTER `mime_type`,
--   ADD COLUMN `status_verifikasi` ENUM('pending','valid','invalid')   NOT NULL DEFAULT 'pending' AFTER `ukuran_file`,
--   MODIFY COLUMN `jenis_berkas`   ENUM('KK','Akta','Rapor','Foto','Ijazah') NOT NULL;

