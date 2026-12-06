# Dokumentasi Week 13 — Login Multi-User, RBAC & CRUD Manajemen Pengguna

Project: **PPDB Online SMK Nusantara**
Aplikasi: `ppdb-smk/` (PHP native + MySQL/MariaDB + Bootstrap 5)
Tanggal: 6 Desember 2026

---

## 1. Ringkasan Perubahan

Pengembangan ini **memperluas** aplikasi Week 12 yang sudah berjalan. Tidak ada fitur
lama yang dihapus, tidak ada tabel yang ditulis ulang, dan tidak ada framework atau
library tambahan.

| Penugasan | Implementasi | Lokasi |
|---|---|---|
| Login multi-user level | Satu form login untuk 4 role, redirect ke dashboard per role | `ppdb-smk/auth/login.php` |
| Role-Based Access Control | Guard `requireRole()` + halaman 403 | `ppdb-smk/includes/auth.php`, `ppdb-smk/includes/403.php` |
| CRUD manajemen pengguna | Modul lengkap: list, tambah, edit, detail, hapus, status | `ppdb-smk/admin/users/` |
| Pengaturan hak akses per role | Matriks akses per halaman, divalidasi server-side | `ppdb-smk/includes/auth.php` |
| Dashboard per role | Dashboard admin, panitia, verifikator, siswa | `ppdb-smk/admin/`, `panitia/`, `verifikator/`, `siswa/` |
| Pencarian & filter pengguna | Cari nama/email/id, filter role, filter status | `ppdb-smk/admin/users/index.php` |

---

## 2. Sistem Role dan Hak Akses

### 2.1 Daftar Role

| Role | Label di antarmuka | Dashboard | Fokus tanggung jawab |
|---|---|---|---|
| `admin` | Administrator | `/ppdb-smk/admin/dashboard.php` | Seluruh administrasi, manajemen akun |
| `panitia` | Panitia | `/ppdb-smk/panitia/dashboard.php` | Memantau & rekapitulasi pendaftaran (hanya baca) |
| `verifikator` | Verifikator | `/ppdb-smk/verifikator/dashboard.php` | Memeriksa dokumen & memperbarui status verifikasi |
| `siswa` | Siswa | `/ppdb-smk/siswa/dashboard.php` | Biodata, pendaftaran, unggah dokumen, status |

### 2.2 Matriks Hak Akses

| Halaman | admin | panitia | verifikator | siswa |
|---|:-:|:-:|:-:|:-:|
| `admin/dashboard.php` | ✅ | ❌ | ❌ | ❌ |
| `admin/siswa.php` | ✅ | ❌ | ❌ | ❌ |
| `admin/jurusan.php` | ✅ | ❌ | ❌ | ❌ |
| `admin/verifikasi.php` | ✅ | ❌ | ✅ | ❌ |
| `admin/lihat-foto.php` | ✅ | ❌ | ✅ | ❌ |
| `admin/users/*` | ✅ | ❌ | ❌ | ❌ |
| `panitia/dashboard.php` | ✅ | ✅ | ❌ | ❌ |
| `panitia/pendaftaran.php` | ✅ | ✅ | ❌ | ❌ |
| `verifikator/dashboard.php` | ✅ | ❌ | ✅ | ❌ |
| `siswa/*` | ❌ | ❌ | ❌ | ✅ |

Catatan desain:

- `admin/verifikasi.php` dipakai bersama oleh Admin dan Verifikator karena keduanya
  berwenang mengubah status verifikasi. Verifikator tetap tidak dapat membuka modul
  administrasi lain (jurusan, manajemen pengguna).
- Menu sidebar tiap role ditentukan di satu fungsi (`menuForRole()` pada
  `includes/menu.php`), sehingga tidak ada menu yang bisa "bocor" ke role lain.
- Topbar dan sidebar digambar oleh dua include bersama (`includes/topbar.php` dan
  `includes/sidebar.php`) dan dipakai oleh 16 halaman dashboard. Sebelumnya setiap
  halaman menulis ulang ±15 baris HTML menu yang sama.
- Menu yang disembunyikan **bukan** mekanisme keamanan. Semua pemeriksaan hak akses
  dilakukan ulang di server pada setiap halaman terproteksi.

### 2.3 Alur Singkat

```
Login form (POST)
   └─> SELECT id_user, nama, email, password, role, status FROM users WHERE email = ?
        ├─ password_verify($password, $user['password'])  -> gagal = tolak
        ├─ status !== 'aktif'                            -> tolak (akun nonaktif)
        └─ sukses:
             session_regenerate_id(true)
             $_SESSION['id_user'], ['nama'], ['email'], ['role']
             header('Location: ' . dashboardUrlFor($role))

Halaman terproteksi
   └─> requireRole('admin', 'verifikator')
        ├─ belum login           -> redirect ke /ppdb-smk/auth/login.php
        └─ login, role tidak sesuai -> HTTP 403 + includes/403.php
```

---

## 3. Daftar File

### 3.1 File Baru

| File | Fungsi |
|---|---|
| `ppdb-smk/db_migration_week13.sql` | Migrasi 4 role, kolom `status` + `updated_at`, seed akun panitia/verifikator, catatan backup & rollback |
| `ppdb-smk/includes/menu.php` | Daftar menu sidebar untuk tiap role (`menuForRole()`) |
| `ppdb-smk/includes/sidebar.php` | Sidebar dashboard dipakai bersama semua role |
| `ppdb-smk/includes/topbar.php` | Header halaman dashboard dipakai bersama |
| `ppdb-smk/includes/user.php` | Helper akun: `findUser()`, `userHasRelasi()`, `countAdminAktifLain()` |
| `ppdb-smk/includes/403.php` | Halaman penolakan akses (HTTP 403) |
| `ppdb-smk/panitia/dashboard.php` | Dashboard panitia: statistik, rekap per jurusan, pendaftar terbaru |
| `ppdb-smk/panitia/pendaftaran.php` | Daftar pendaftaran read-only + pencarian + filter status |
| `ppdb-smk/verifikator/dashboard.php` | Antrean pendaftaran menunggu verifikasi + preview pas foto |
| `ppdb-smk/admin/users/index.php` | Daftar pengguna + pencarian + filter role/status |
| `ppdb-smk/admin/users/tambah.php` | Form tambah akun + validasi server-side |
| `ppdb-smk/admin/users/edit.php` | Form edit akun (password opsional) |
| `ppdb-smk/admin/users/detail.php` | Detail akun + data terkait (biodata, pendaftaran, berkas) |
| `ppdb-smk/admin/users/hapus.php` | Hapus akun (POST) + proteksi data |
| `ppdb-smk/admin/users/status.php` | Aktif/nonaktifkan akun (POST) |
| `tools/test_week13.sh` | Skrip pengujian otomatis 18 skenario penugasan |
| `DOKUMENTASI_WEEK13.md` | Dokumen ini |
| `tasks/plan.md`, `tasks/todo.md` | Rencana implementasi & daftar tugas (tidak ikut repo) |

### 3.2 File yang Diubah

| File | Perubahan |
|---|---|
| `ppdb-smk/includes/auth.php` | Tambah `allRoles()`, `roleLabel()`, `dashboardUrlFor()`, `hasRole()`, `requireRole()`, `denyAccess()`; `requireAdmin()`/`requireSiswa()` kini memakai `requireRole()`; `currentUser()` menambah email; `verifyCsrf()` diperketat |
| `ppdb-smk/auth/login.php` | Redirect per role, cek status akun, simpan email ke session |
| `ppdb-smk/admin/dashboard.php` | Pakai topbar & sidebar bersama; tautan ke Manajemen Pengguna |
| `ppdb-smk/admin/siswa.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/admin/jurusan.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/admin/verifikasi.php` | Pakai topbar & sidebar bersama; boleh diakses verifikator |
| `ppdb-smk/admin/lihat-foto.php` | Boleh diakses verifikator |
| `ppdb-smk/siswa/dashboard.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/siswa/biodata.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/siswa/pendaftaran.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/siswa/status.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/siswa/upload-foto.php` | Pakai topbar & sidebar bersama |
| `ppdb-smk/assets/css/main.css` | Tambah badge role per pengguna + tombol hapus bernada bahaya |
| `README.md` | Dokumentasi Week 13, matriks akses, akun uji, langkah migrasi |
| `.gitignore` | Abaikan `tasks/` (catatan kerja lokal); skrip pengujian tetap ikut repo |

> Tidak ada file existing yang dihapus atau diganti nama. Struktur folder
> `auth/`, `config/`, `includes/`, `admin/`, `siswa/`, dan `assets/` tetap sama;
> `includes/` hanya bertambah file baru (menu, sidebar, topbar, user, 403).

---

## 4. Perubahan Database

Berkas: `ppdb-smk/db_migration_week13.sql`

### 4.1 Ringkasan

| Objek | Sebelum | Sesudah |
|---|---|---|
| `users.role` | `ENUM('siswa','admin')` | `ENUM('admin','panitia','verifikator','siswa')` |
| `users.status` | *(tidak ada)* | `ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif'` |
| `users.updated_at` | *(tidak ada)* | `TIMESTAMP` otomatis ikut ter-update |

Tabel `siswa`, `jurusan`, `pendaftaran`, `berkas`, dan `riwayat_status` **tidak diubah**.

### 4.2 Alasan

- `role` diperluas agar satu tabel `users` bisa menampung empat role.
- `status` dibutuhkan agar akun dapat dinonaktifkan tanpa menghapus riwayat
  pendaftaran siswa yang berelasi.
- `updated_at` membantu administrator melihat kapan akun terakhir diubah.

### 4.3 Cara Menjalankan (phpMyAdmin)

1. **Backup dulu.** Di phpMyAdmin: buka database `db_ppdb_smk` → menu **Export** →
   Format **SQL** → **Go**, lalu simpan file `.sql` tersebut.
   Alternatif terminal: `mysqldump -u root --single-transaction db_ppdb_smk > db_ppdb_smk_backup.sql`
2. Buka phpMyAdmin → tab **Import** → pilih file `ppdb-smk/db_migration_week13.sql`
   → **Go**.
3. Verifikasi hasil:

```sql
SELECT role, status, COUNT(*) AS jumlah FROM users GROUP BY role, status;
-- Harus: admin=1, panitia=1, verifikator=1, siswa=5, semua status 'aktif'
```

### 4.4 Pembatalan (Rollback)

```sql
DELETE FROM `users` WHERE `email` IN ('panitia@smknusantara.sch.id',
                                      'verifikator@smknusantara.sch.id');
ALTER TABLE `users` DROP COLUMN `updated_at`, DROP COLUMN `status`;
ALTER TABLE `users` MODIFY COLUMN `role` ENUM('siswa','admin') NOT NULL DEFAULT 'siswa';
```

Data akun lama tidak pernah hilang, sehingga rollback ini aman.

---

## 5. Cara Menjalankan Aplikasi

1. Salin folder `tugas-pweb-week13/ppdb-smk/` ke `htdocs` XAMPP (hasilnya
   `htdocs/ppdb-smk`). Prefix `/ppdb-smk/` pada seluruh tautan internal membuat
   aplikasi wajib ditempatkan di subfolder tersebut.
2. Nyalakan **Apache** dan **MySQL** pada XAMPP Control Panel.
3. Buat database: import `ppdb-smk/db_ppdb_smk.sql` (instalasi baru) atau jalankan
   `ppdb-smk/db_migration_week13.sql` (upgrade dari Week 12).
4. Pastikan `ppdb-smk/uploads/foto/` dapat ditulis oleh proses Apache.
5. Buka `http://localhost/ppdb-smk/`.

Kredensial database bawaan (`localhost`, `db_ppdb_smk`, `root`, password kosong) dapat
diganti lewat environment variable `DB_PASSWORD` atau file
`config/database.local.php` (diabaikan Git).

### Membuat akun tiap role

| Cara | Langkah |
|---|---|
|Panitia & Verifikator | Otomatis oleh seed migrasi (`Panitia123`, `Verifikator123`) |
| Admin lain | Masuk sebagai admin → **Manajemen Pengguna** → **Tambah Pengguna** → pilih role |
| Siswa | Daftar sendiri di `/ppdb-smk/auth/register.php` (role otomatis `siswa`) |

---

## 6. Pengujian

### 6.1 Pengujian otomatis

```bash
# Prasyarat: MariaDB aktif + PHP built-in server aktif
cd tugas-pweb-week13
php -S 127.0.0.1:8080 -t .
# terminal lain:
bash tools/test_week13.sh
```

Skrip memakai `curl` + cookie jar sehingga benar-benar mengirim POST, memvalidasi
token CSRF, dan memeriksa isi respons — bukan sekadar memeriksa status HTTP.

### 6.2 Hasil pengujian

Dieksekusi pada 6 Desember 2026 terhadap MariaDB 10.4.32 (XAMPP) + PHP 8.4.

| No. | Pengujian | Hasil |
|---:|---|:-:|
| 1 | Login Admin | ✅ Masuk dashboard admin |
| 2 | Login Panitia | ✅ Masuk dashboard panitia |
| 3 | Login Verifikator | ✅ Masuk dashboard verifikator |
| 4 | Login Siswa | ✅ Masuk dashboard siswa |
| 5 | Login dengan password salah | ✅ Ditolak |
| 6 | Membuka halaman tanpa login | ✅ Dialihkan ke login |
| 7 | Siswa membuka halaman admin | ✅ Ditolak (403) |
| 8 | Panitia membuka manajemen pengguna | ✅ Ditolak (403) |
| 9 | Verifikator membuka manajemen pengguna | ✅ Ditolak (403) |
| 10 | Admin menambahkan pengguna | ✅ Berhasil (password ter-hash) |
| 10b | Email duplikat | ✅ Ditolak |
| 11 | Admin mengedit pengguna | ✅ Berhasil (password lama tetap bila kosong) |
| 12 | Admin menghapus akun tanpa relasi | ✅ Berhasil |
| 12b | Admin menghapus akun ber-relasi | ✅ Ditolak, riwayat aman |
| 13 | Admin menghapus akun sendiri | ✅ Ditolak |
| 14 | Admin terakhir dihapus | ✅ Ditolak |
| 14b | Admin aktif terakhir dinonaktifkan | ✅ Ditolak |
| 15 | Admin mencari pengguna | ✅ Data sesuai |
| 16 | Admin memfilter berdasarkan role | ✅ Data sesuai |
| 17 | Siswa membuka data siswa lain | ✅ Ditolak (403/404) |
| 18 | Logout | ✅ Session berakhir |
| T1 | Akun nonaktif login | ✅ Ditolak |
| T2 | Pendaftaran publik memilih role admin | ✅ Dipaksa menjadi siswa |

**Ringkasan: 24 dari 24 pemeriksaan lulus.**

### 6.3 Pengujian manual per halaman

| Halaman | Cara memeriksa |
|---|---|
| Dashboard tiap role | Login dengan masing-masing akun, pastikan menu sidebar sesuai role |
| Manajemen pengguna | Tambah akun → Edit → Nonaktifkan → Hapus, amati pesan penolakan |
| 403 | Login sebagai siswa, buka `/ppdb-smk/admin/dashboard.php` langsung di address bar |
| Notifikasi | Pesan sukses/kegagalan tampil sebagai kotak hijau/merah di atas tabel |

### 6.4 Yang belum dapat diuji otomatis

- Unggah pas foto (butuh file gambar nyata dan environment browser).
- Tampilan visual di berbagai ukuran layar (butuh pengujian manual di browser).
- Perilaku `password_hash` antar versi PHP (hanya terverifikasi pada PHP 8.4).

---

## 7. Catatan Keamanan

| Aspek | Penerapan |
|---|---|
| Password | Disimpan sebagai hash bcrypt (`password_hash`, cost 12); diverifikasi dengan `password_verify()` |
| SQL injection | Seluruh kueri memakai prepared statement; tidak ada interpolasi input ke SQL |
| XSS | Semua data dari database ditampilkan melalui `e()` (`htmlspecialchars`) |
| CSRF | Token pada session dibandingkan dengan `hash_equals()` dan dirotasi tiap POST; diperketat pada Week 13 agar session tanpa token tidak menerima POST |
| Session | `cookie_httponly` + `SameSite=Lax`, `session_regenerate_id(true)` setelah login berhasil |
| Otorisasi | `requireRole()` pada setiap halaman terproteksi; penegakan di server, bukan hanya menyembunyikan menu |
| Privilege escalation | Role form pendaftaran publik dipaksa `siswa` di kueri SQL; role dari POST selalu divalidasi terhadap daftar role yang diizinkan |
| Error | Detail koneksi database tidak pernah ditampilkan ke browser (hanya `error_log`) |
| Riwayat data | Akun ber-relasi hanya dapat dinonaktifkan, tidak dihapus permanen |

Bug kecil dari Week 12 yang diperbaiki pada Week 13: `verifyCsrf()` sebelumnya
menganggap POST tanpa token valid bila session belum pernah memiliki token. Kini
session tanpa token selalu ditolak.

---

## 8. Fitur yang Belum Tersedia

1. Pagination pada daftar pengguna dan daftar pendaftaran (semua data ditampilkan
   dalam satu tabel).
2. Audit log perubahan akun (siapa mengubah akun siapa, kapan).
3. Reset password melalui email.
4. Modul unggah dokumen lain (KK, akta, rapor), seleksi peringkat, dan ekspor laporan
   (masih menjadi PR Week 12).
5. Sesi yang sudah aktif sebelum akun dinonaktifkan tidak langsung dihentikan.

---

## 9. Lampiran — Daftar Perintah SQL Migration

```sql
ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin','panitia','verifikator','siswa') NOT NULL DEFAULT 'siswa';

ALTER TABLE `users`
  ADD COLUMN `status`     ENUM('aktif','nonaktif')  NOT NULL DEFAULT 'aktif' AFTER `role`,
  ADD COLUMN `updated_at` TIMESTAMP                 NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
```
