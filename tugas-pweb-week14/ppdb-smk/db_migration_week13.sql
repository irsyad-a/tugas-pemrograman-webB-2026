-- ============================================================
-- MIGRATION WEEK 13 — Multi-User Login, RBAC & Manajemen Pengguna
-- Project : PPDB Online SMK Nusantara
-- Target  : database `db_ppdb_smk` (MySQL 8 / MariaDB 10.4)
-- ------------------------------------------------------------
-- PERINGATAN: jalankan blok backup di bawah sebelum migration.
-- Migration ini TIDAK menghapus tabel dan TIDAK menghapus data.
-- Data akun, siswa, pendaftaran, berkas, dan riwayat_status tetap utuh.
--
-- CATATAN: migration ini untuk database Week 12 yang SUDAH ADA.
-- Database yang diimpor dari db_ppdb_smk.sql versi terbaru sudah memuat
-- skema Week 13 (4 role + status + updated_at) — jangan jalankan file ini
-- pada database tersebut, karena LANGKAH 1 & 2 akan gagal (kolom sudah ada).
-- ============================================================

USE `db_ppdb_smk`;

-- ------------------------------------------------------------
-- LANGKAH 0 — BACKUP (WAJIB)
-- ------------------------------------------------------------
-- Jalankan di Command Prompt (folder XAMPP/mysql/bin):
--   mysqldump -u root --single-transaction db_ppdb_smk > db_ppdb_smk_backup.sql
--
-- Restore bila perlu:
--   mysql -u root db_ppdb_smk < db_ppdb_smk_backup.sql
--
-- lewat phpMyAdmin: menu Export -> Format SQL -> Go, simpan hasilnya.

-- ------------------------------------------------------------
-- LANGKAH 1 — ROLE: 2 role menjadi 4 role
-- ------------------------------------------------------------
-- Nilai ENUM lama ('siswa','admin') tetap valid dan tidak berubah.
-- MySQL memetakan ulang nilai enum berdasarkan NAMA, bukan urutan,
-- sehingga aman dijalankan pada tabel yang sudah berisi data.
--
-- CATATAN: blok ini dijalankan SATU KALI saja. Bila kolom sudah ada,
-- lewati blok LANGKAH 1 & 2 dan langsung ke LANGKAH 3.

ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin','panitia','verifikator','siswa') NOT NULL DEFAULT 'siswa';

-- ------------------------------------------------------------
-- LANGKAH 2 — STATUS AKUN + WAKTU PEMBARUAN
-- ------------------------------------------------------------
-- `status` dipakai untuk menonaktifkan akun tanpa menghapusnya,
-- sehingga riwayat pendaftaran siswa tetap utuh.
-- Default 'aktif' => seluruh akun lama langsung aktif (tidak perlu di-update).

ALTER TABLE `users`
  ADD COLUMN `status`     ENUM('aktif','nonaktif')  NOT NULL DEFAULT 'aktif' AFTER `role`,
  ADD COLUMN `updated_at` TIMESTAMP                 NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- ------------------------------------------------------------
-- LANGKAH 3 — SEED AKUN PANITIA & VERIFIKATOR
-- ------------------------------------------------------------
-- Password (bcrypt, cost 12) — ganti setelah login pertama:
--   Panitia PPDB     : panitia@smknusantara.sch.id      / Panitia123
--   Verifikator PPDB : verifikator@smknusantara.sch.id  / Verifikator123
--
-- INSERT memakai "SELECT ... WHERE NOT EXISTS" supaya migration
-- aman dijalankan berulang kali tanpa error duplikat email.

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

-- ------------------------------------------------------------
-- VERIFIKASI HASIL MIGRATION (jalankan, lalu pastikan output benar)
-- ------------------------------------------------------------
-- SELECT role, status, COUNT(*) AS jumlah FROM users GROUP BY role, status;
-- Expected: admin=1, panitia=1, verifikator=1, siswa=5, semua status 'aktif'.

-- ============================================================
-- ROLLBACK (bila perlu kembali ke Week 12)
-- ============================================================
--   DELETE FROM `users` WHERE `email` IN ('panitia@smknusantara.sch.id',
--                                          'verifikator@smknusantara.sch.id');
--   ALTER TABLE `users` DROP COLUMN `updated_at`, DROP COLUMN `status`;
--   ALTER TABLE `users` MODIFY COLUMN `role` ENUM('siswa','admin') NOT NULL DEFAULT 'siswa';
--   (Data akun lama tidak pernah hilang, jadi rollback ini aman.)
