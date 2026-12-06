# PPDB Online SMK Nusantara (Week 12)

Aplikasi web Penerimaan Peserta Didik Baru (PPDB) Online untuk SMK Nusantara, dibangun menggunakan PHP native tanpa framework dan database MySQL sebagai tugas mata kuliah Pemrograman Web B. Pada pengembangan Week 12, sistem ditingkatkan dengan modul unggah pas foto pendaftar beserta penampilannya di area siswa dan panel verifikasi admin.

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)](ppdb-smk/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)](ppdb-smk/db_ppdb_smk.sql)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)](ppdb-smk/includes/header.php)

> Status: **Aktif dikembangkan (Week 12)**. Alur registrasi, login, biodata, pendaftaran jurusan, unggah pas foto pendaftar, dan verifikasi admin berjalan. Modul unggah berkas selain pas foto (KK, akta, rapor), seleksi peringkat, dan ekspor laporan belum tersedia.

---

### Deskripsi Sistem

Aplikasi [ppdb-smk/](ppdb-smk/) menyediakan portal pendaftaran daring bagi calon siswa SMK Nusantara dan panel verifikasi bagi administrator sekolah. Seluruh halaman memakai helper autentikasi terpusat dengan pemisahan peran (`siswa` dan `admin`), koneksi PDO prepared statement, dan proteksi folder unggahan agar foto pendaftar tidak dapat diakses langsung melalui URL publik.

Repo ini merupakan bagian dari kumpulan tugas Mata Kuliah Pemrograman Web B 2026 di [irsyad-a/tugas-pemrograman-webB-2026](https://github.com/irsyad-a/tugas-pemrograman-webB-2026) dan mirror [irsyad-a/pweb-B-task](https://github.com/irsyad-a/pweb-B-task).

---

### Fitur Utama

**Calon siswa**

1. Registrasi akun dengan nama lengkap, email unik, dan password minimal 8 karakter.
2. Login dan logout berbasis session PHP.
3. Mengisi dan memperbarui biodata (NISN, nama lengkap, jenis kelamin, tempat dan tanggal lahir, agama, alamat, asal sekolah, nomor HP).
4. Memilih program keahlian dan mengirim pendaftaran untuk memperoleh nomor pendaftaran otomatis (`PPDB-2026-xxxxx`).
5. Mengunggah dan mengganti pas foto pendaftar pada [siswa/upload-foto.php](ppdb-smk/siswa/upload-foto.php) selama status pendaftaran masih `Menunggu`, lengkap dengan preview langsung di browser sebelum unggah.
6. Melihat pas foto tersimpan melalui endpoint privat [siswa/lihat-foto.php](ppdb-smk/siswa/lihat-foto.php) yang memeriksa kepemilikan data, serta memantau ringkasan kelengkapan foto di dashboard dan riwayat status pendaftaran.

**Admin sekolah**

1. Dashboard statistik: total pendaftar, jumlah menunggu, diterima, ditolak, dan daftar 5 pendaftar terbaru.
2. Pencarian data calon siswa berdasarkan nama, NISN, atau email beserta status pendaftarannya.
3. Pengelolaan jurusan: menambah jurusan baru dengan kuota dan deskripsi, serta mengaktifkan atau menonaktifkan jurusan.
4. Verifikasi pendaftaran: memfilter status pendaftaran, meninjau thumbnail pas foto pendaftar dan status verifikasinya melalui [admin/lihat-foto.php](ppdb-smk/admin/lihat-foto.php), serta memperbarui status pendaftaran (`Menunggu`, `Diverifikasi`, `Diterima`, `Ditolak`) dengan catatan ke tabel riwayat.

**Keamanan dasar dan unggahan file**

1. Pemisahan hak akses halaman berdasarkan role (`requireSiswa()` dan `requireAdmin()`).
2. Token CSRF pada seluruh form POST yang dibandingkan dengan `hash_equals()` dan dirotasi setiap validasi berhasil.
3. Password pengguna disimpan menggunakan `password_hash()` (bcrypt cost 12 pada registrasi).
4. Validasi unggahan foto di server memeriksa `is_uploaded_file()`, ukuran maksimal 2 MB, MIME type menggunakan `finfo` (`image/jpeg`, `image/png`), dan validitas gambar via `getimagesize()`.
5. File foto disimpan dengan nama acak `bin2hex(random_bytes(20))` di [ppdb-smk/uploads/foto/](ppdb-smk/uploads/foto/), dan foto lama otomatis dihapus setelah file baru tersimpan di database.
6. Folder unggahan dilindungi berkas `.htaccess` (`Require all denied` / `Deny from all`) sehingga file hanya dilayani oleh endpoint PHP yang terautentikasi.

---

### Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa Backend | PHP 8.x (ekstensi `pdo_mysql`, `fileinfo`) |
| Database | MySQL 8.0 / MariaDB |
| Web Server | Apache (XAMPP) |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5.3.3 (CDN) |

---

### Arsitektur

```mermaid
graph TB
  Public["Halaman publik<br/>index, auth/login, auth/register"]
  Siswa["Area siswa<br/>dashboard, biodata, pendaftaran, status, upload-foto, lihat-foto"]
  Admin["Area admin<br/>dashboard, siswa, jurusan, verifikasi, lihat-foto"]
  Auth["includes/auth.php<br/>session, CSRF, role guard, escaping"]
  Storage["uploads/foto/<br/>penyimpanan foto privat (.htaccess)"]
  DB[("MySQL<br/>db_ppdb_smk")]

  Public --> Auth
  Siswa --> Auth
  Admin --> Auth
  Siswa --> Storage
  Admin --> Storage
  Auth --> DB
```

Alur unggah dan peninjauan pas foto:

```mermaid
sequenceDiagram
  participant S as Calon siswa
  participant U as siswa/upload-foto.php
  participant F as uploads/foto/
  participant D as MySQL (berkas)
  participant A as Admin (verifikasi.php)

  S->>U: Pilih JPG/PNG (maks. 2 MB) dan kirim form + CSRF
  U->>U: Validasi session, status Menunggu, MIME finfo, getimagesize
  U->>F: Simpan file dengan nama acak
  U->>D: INSERT atau UPDATE berkas (jenis_berkas = Foto)
  U->>F: Hapus file foto lama bila mengganti foto
  S->>U: Redirect + tampilkan foto lewat siswa/lihat-foto.php
  A->>D: Muat daftar pendaftar + metadata berkas foto
  A->>F: Tampilkan thumbnail lewat admin/lihat-foto.php
```

---

### Struktur Direktori Utama

```text
tugas-pweb-week12/
├── .gitignore                            # Aturan ignore file lokal, unggahan, dan referensi
├── PRD_PPDB_Online_SMK_Nusantara.md      # Dokumen kebutuhan produk (Markdown)
├── PRD_PPDB_Online_SMK_Nusantara.docx.txt# Sumber teks asli PRD
├── README.md                             # Dokumentasi proyek ini
└── ppdb-smk/                             # Aplikasi utama PHP + MySQL
    ├── .htaccess                         # Nonaktifkan directory listing, proteksi konfigurasi
    ├── index.php                         # Beranda publik dan pengarah login
    ├── db_ppdb_smk.sql                   # Skema database, seed awal, dan catatan migrasi Week 12
    ├── config/
    │   ├── database.php                  # Koneksi PDO (env var DB_PASSWORD / override lokal)
    │   └── database.example.php          # Contoh template konfigurasi lokal
    ├── includes/
    │   ├── auth.php                      # Session, CSRF, guard role, flash message, escaping
    │   ├── header.php                    # Layout atas dan Bootstrap 5.3 CDN
    │   └── footer.php                    # Footer dan script JS global
    ├── auth/
    │   ├── login.php                     # Login siswa dan admin
    │   ├── register.php                  # Registrasi akun calon siswa
    │   └── logout.php                    # Akhiri session
    ├── siswa/
    │   ├── dashboard.php                 # Ringkasan pendaftaran, status foto, dan jadwal
    │   ├── biodata.php                   # Pengisian dan pembaruan biodata siswa
    │   ├── pendaftaran.php               # Pemilihan jurusan dan pembuatan nomor pendaftaran
    │   ├── status.php                    # Detail status dan riwayat perubahan status
    │   ├── upload-foto.php               # Unggah/ganti pas foto dengan preview dan validasi
    │   └── lihat-foto.php                # Penyaji foto privat khusus pemilik pendaftaran
    ├── admin/
    │   ├── dashboard.php                 # Statistik pendaftar dan 5 pendaftar terbaru
    │   ├── siswa.php                     # Pencarian dan daftar calon siswa
    │   ├── jurusan.php                   # Tambah dan toggle status aktif jurusan
    │   ├── verifikasi.php                # Verifikasi status pendaftaran dan preview foto siswa
    │   └── lihat-foto.php                # Penyaji foto privat khusus admin
    ├── assets/
    │   ├── css/main.css                  # Styling halaman publik, dashboard, dan upload foto
    │   └── js/main.js                    # Navigasi mobile dan dialog konfirmasi
    └── uploads/
        ├── .gitkeep
        ├── .htaccess                     # Blokir akses URL langsung
        └── foto/
            ├── .gitkeep
            └── .htaccess                 # Blokir akses URL langsung ke file foto
```

---

### Persyaratan Sistem

1. PHP 8.x dengan ekstensi `pdo_mysql` dan `fileinfo` aktif.
2. MySQL 8.0 atau MariaDB yang kompatibel.
3. Apache HTTP Server (misalnya melalui XAMPP) dengan `AllowOverride All` aktif untuk direktori proyek agar aturan `.htaccess` berjalan.
4. Batas `upload_max_filesize` dan `post_max_size` di `php.ini` minimal `2M` (bawaan XAMPP biasanya `40M`).

---

### Instalasi dan Menjalankan Aplikasi

#### 1. Salin folder aplikasi ke document root Apache

Salin folder `ppdb-smk/` ke folder `htdocs` XAMPP sehingga berada di `htdocs/ppdb-smk`. Penempatan di subfolder `/ppdb-smk/` wajib karena tautan internal dan pengalihan rute memakai prefix `/ppdb-smk/`.

Pastikan direktori `ppdb-smk/uploads/foto/` dapat ditulis oleh proses Apache/PHP.

#### 2. Siapkan database MySQL

**Instalasi baru (database belum ada):**

Impor [ppdb-smk/db_ppdb_smk.sql](ppdb-smk/db_ppdb_smk.sql) melalui tab **Import** di `phpMyAdmin`, atau melalui terminal:

```bash
mysql -u root -p < ppdb-smk/db_ppdb_smk.sql
```

Di PowerShell:

```powershell
Get-Content ppdb-smk/db_ppdb_smk.sql -Raw | mysql -u root -p
```

**Upgrade dari database Week 11 (database `db_ppdb_smk` sudah ada):**

Jika database Week 11 sudah berisi data pendaftar, jangan menimpa database. Jalankan query `ALTER TABLE` yang tercantum di bagian bawah [ppdb-smk/db_ppdb_smk.sql](ppdb-smk/db_ppdb_smk.sql) pada database `db_ppdb_smk`:

```sql
ALTER TABLE `berkas`
  ADD COLUMN `nama_file_asli`    VARCHAR(255)                        NOT NULL DEFAULT '' AFTER `nama_file`,
  ADD COLUMN `mime_type`         VARCHAR(100)                        NOT NULL DEFAULT '' AFTER `nama_file_asli`,
  ADD COLUMN `ukuran_file`       INT UNSIGNED                        NOT NULL DEFAULT 0  AFTER `mime_type`,
  ADD COLUMN `status_verifikasi` ENUM('pending','valid','invalid')   NOT NULL DEFAULT 'pending' AFTER `ukuran_file`,
  MODIFY COLUMN `jenis_berkas`   ENUM('KK','Akta','Rapor','Foto','Ijazah') NOT NULL;
```

#### 3. Konfigurasi koneksi database

[ppdb-smk/config/database.php](ppdb-smk/config/database.php) secara bawaan cocok dengan instalasi XAMPP lokal standar (`host=localhost`, `dbname=db_ppdb_smk`, `user=root`, password kosong) dan tidak menyimpan kredensial pribadi.

Untuk menyesuaikan kredensial tanpa mengubah file yang dilacak Git, pilih salah satu cara berikut:

- **Opsi A (Environment variable):** Atur `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` pada environment sistem atau konfigurasi VirtualHost Apache.
- **Opsi B (File konfigurasi lokal):** Salin [ppdb-smk/config/database.example.php](ppdb-smk/config/database.example.php) menjadi `ppdb-smk/config/database.local.php`, lalu isi nilai kredensial lokal Anda. File `database.local.php` otomatis diabaikan oleh Git.

#### 4. Jalankan aplikasi

1. Nyalakan modul **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/ppdb-smk/` di browser (atau sertakan port Apache Anda bila berbeda, misalnya `http://localhost:8080/ppdb-smk/`).

#### 5. Akun demo administrator

| Role | Email | Password |
|---|---|---|
| Admin (seed SQL) | `admin@smknusantara.sch.id` | `admin123` |

Akun ini dibuat otomatis oleh seed di `db_ppdb_smk.sql` khusus untuk pengujian lokal. Segera ubah password akun administrator jika aplikasi dipasang pada server yang dapat diakses jaringan luar.

Untuk menguji fitur unggah pas foto sebagai calon siswa, buat akun melalui halaman registrasi, lengkapi biodata, ajukan pendaftaran, lalu buka menu **Upload Foto** selama status pendaftaran masih `Menunggu`.

---

### Skema Database

Enam tabel dengan relasi foreign key:

| Tabel | Fungsi |
|---|---|
| `users` | Akun login untuk `siswa` dan `admin`. |
| `siswa` | Biodata calon siswa (`1:1` dengan `users`, NISN unik). |
| `jurusan` | Program keahlian, kuota, dan status aktif. |
| `pendaftaran` | Data pendaftaran (`PPDB-2026-xxxxx`), satu pendaftaran per siswa per tahun ajaran. |
| `berkas` | Metadata berkas pendaftar, diperluas di Week 12 dengan `nama_file_asli`, `mime_type`, `ukuran_file`, dan `status_verifikasi`. |
| `riwayat_status` | Catatan riwayat perubahan status pendaftaran oleh admin. |

---

### Keterbatasan dan Fitur yang Belum Tersedia

1. Form unggah untuk dokumen lain (`KK`, `Akta`, `Rapor`, `Ijazah`) belum dibuat; saat ini hanya modul pas foto (`Foto`) yang memiliki antarmuka unggah.
2. Panel admin baru menampilkan thumbnail pas foto dan statusnya; aksi tombol khusus untuk menyetujui atau menolak pas foto (`status_verifikasi` di tabel `berkas`) secara terpisah belum ditambahkan.
3. Modul seleksi berdasarkan nilai/kuota, halaman pengumuman terpisah, laporan dan ekspor Excel/PDF, pengaturan tahun ajaran dinamis, edit/hapus data siswa dan jurusan oleh admin, serta paginasi tabel belum tersedia.

---

### Peta Dokumentasi

| Dokumen | Keterangan |
|---|---|
| [PRD_PPDB_Online_SMK_Nusantara.md](PRD_PPDB_Online_SMK_Nusantara.md) | Dokumen kebutuhan produk dalam format Markdown. |
| [PRD_PPDB_Online_SMK_Nusantara.docx.txt](PRD_PPDB_Online_SMK_Nusantara.docx.txt) | Versi teks asli dari dokumen PRD. |
| [ppdb-smk/db_ppdb_smk.sql](ppdb-smk/db_ppdb_smk.sql) | Skema database lengkap, seed awal, dan query migrasi Week 12. |
| [ppdb-smk/config/database.example.php](ppdb-smk/config/database.example.php) | Template konfigurasi database lokal. |

---

### Penulis

[Irsyad Akbar](https://github.com/irsyad-a) - Tugas Pemrograman Web B, 2026.
