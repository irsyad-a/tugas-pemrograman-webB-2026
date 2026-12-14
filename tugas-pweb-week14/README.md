# PPDB Online SMK Nusantara (Week 14)

Aplikasi web Penerimaan Peserta Didik Baru (PPDB) Online untuk SMK Nusantara, dibangun dengan PHP native tanpa framework dan database MySQL sebagai tugas mata kuliah Pemrograman Web B. Week 14 melanjutkan aplikasi Week 13 dengan menambahkan laporan PDF internal (daftar pendaftar, data siswa, rekapitulasi) dan PDF bukti pendaftaran untuk siswa. Modul Week 13, dari login 4 role sampai manajemen pengguna dan unggah pas foto, tetap berjalan tanpa perubahan.

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)](ppdb-smk/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)](ppdb-smk/db_ppdb_smk.sql)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)](ppdb-smk/includes/header.php)

> Status: **Aktif dikembangkan (Week 14)**. Alur registrasi, login, biodata, pendaftaran jurusan, unggah pas foto pendaftar, verifikasi, dan manajemen pengguna berjalan. Week 14 menambahkan laporan PDF (3 jenis laporan + pratinjau/unduh), bukti pendaftaran PDF untuk siswa, konfigurasi terpusat `APP_BASE`/`APP_TAHUN_AJARAN`, pagination PDF multi-halaman yang rapi, serta pemeriksa geometri tata letak PDF (`tools/pdf_geom.php`) beserta uji mandirinya. Modul unggah berkas selain pas foto (KK, akta, rapor), seleksi peringkat, dan ekspor Excel/CSV belum tersedia.
>
> Pengujian otomatis: **109 skenario** Week 14 (`tools/test_week14.sh`) dan **29 skenario** regresi Week 13 (`tools/test_regresi_week13.sh`) lulus tanpa kegagalan, ditambah 8 assertions pada uji mandiri pemeriksa geometri.
>
> Week 14 juga menutup dua cacat pada modul di atas. Tautan Detail dan Edit pada manajemen pengguna kini selalu membawa `id_user` sehingga halaman tujuan tahu pengguna mana yang dimaksud. Warna teks putih milik baris judul kolom tabel dipulihkan kembali setelah header selesai digambar, sehingga baris data pertama pada laporan PDF tidak lagi tercetak putih di atas kertas putih dan tampil kosong.

---

### Deskripsi Sistem

Aplikasi [ppdb-smk/](ppdb-smk/) menyediakan portal pendaftaran daring bagi calon siswa SMK Nusantara dan panel verifikasi bagi administrator sekolah. Seluruh halaman memakai helper autentikasi terpusat dengan pemisahan peran (`admin`, `panitia`, `verifikator`, dan `siswa`), koneksi PDO prepared statement, dan proteksi folder unggahan agar foto pendaftar tidak dapat diakses langsung melalui URL publik.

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

**Laporan PDF dan bukti pendaftaran (Week 14)**

1. Halaman [admin/laporan.php](ppdb-smk/admin/laporan.php) menyediakan filter tahun ajaran, jurusan, status, dan pencarian bebas, lalu menampilkan rekapitulasi dan pratinjau data. Halaman ini boleh dibuka `admin`, `panitia`, dan `verifikator`.
2. Tiga laporan PDF tersedia dalam mode unduh (`attachment`) maupun pratinjau (`inline`): **Daftar Pendaftar** (No, No. Pendaftaran, Nama, NISN, Jurusan, Status, Tgl Daftar), **Data Siswa** (No, NISN, Nama, Jenis Kelamin, Asal Sekolah, Status PPDB — memuat siswa yang belum mendaftar), dan **Rekapitulasi** (per jurusan termasuk kuota dan sisa kuota, per status, per jenis kelamin).
3. Angka pada PDF dan angka pada tabel layar memakai satu sumber query yang sama ([ppdb-smk/includes/laporan.php](ppdb-smk/includes/laporan.php)), sehingga keduanya tidak mungkin berbeda. Semua query memakai PDO prepared statement.
4. Bukti pendaftaran PDF ([siswa/bukti-pendaftaran.pdf.php](ppdb-smk/siswa/bukti-pendaftaran.pdf.php)) memuat kop sekolah, nomor pendaftaran, biodata ringkas, jurusan, status, dan tanggal pendaftaran, disertai blok tanda tangan. Identitas pemilik diambil dari session, bukan dari parameter URL, sehingga siswa tidak dapat mengunduh bukti siswa lain.
5. Dokumen PDF memakai kop teks (tanpa logo), footer "Halaman X dari Y", dan karakter UTF-8 dikonversi ke Latin-1 agar teks Indonesia beraksen tetap terbaca.
6. Pagination PDF multi-halaman: baris judul kolom tabel diulang tepat satu kali pada setiap halaman, baris data tidak pernah terbelah antarhalaman, dan blok tanda tangan selalu utuh dalam satu halaman.
7. Daftar laporan dibatasi 5000 baris (konstanta `LAPORAN_MAX_BARIS`); bila data lebih banyak, halaman dan PDF menampilkan pemberitahuan pemotongan beserta jumlah data sebenarnya.
8. Warna teks pada tabel PDF diatur eksplisit: baris judul kolom memakai teks putih di atas sel biru, sedangkan isi tabel memakai teks gelap di atas sel putih. Warna dan font header dipulihkan setelah header selesai digambar, sehingga baris data pertama pun tidak pernah tercetak putih di atas kertas putih.

**Pemeriksa geometri tata letak PDF (Week 14)**

1. [tools/pdf_geom.php](tools/pdf_geom.php) membaca stream konten PDF hasil FPDF lalu memeriksa enam aturan: teks tidak keluar area cetak, teks tidak melewati kolomnya, dua teks pada satu garis dasar tidak bertumpuk, garis dasar teks berada di dalam pita baris yang memuatnya, garis kisi tidak keluar area, dan setiap teks putih berada di atas sel berlatar berwarna (putih di atas putih tidak terlihat).
2. Lebar teks dihitung dengan metrik font FPDF yang sama persis dengan yang dipakai saat menggambar, sehingga pemeriksaan tidak bergantung pada perkiraan.
3. [tools/pdf_geom_selftest.php](tools/pdf_geom_selftest.php) adalah uji mandiri pemeriksa: ia membuat PDF yang sengaja rusak dan memastikan pemeriksa menolaknya, sekaligus memastikan PDF yang benar diterima. Tanpa uji ini, "OK" dari pemeriksa tidak berarti apa-apa.
4. Pemeriksa dijalankan pada keempat PDF yang dihasilkan aplikasi (tiga laporan + bukti pendaftaran) di dalam `tools/test_week14.sh`, sehingga regresi tata letak langsung tertangkap saat pengujian.

**Keamanan dasar dan unggahan file**

1. Pemisahan hak akses halaman berdasarkan role melalui `requireRole()`; helper lama `requireAdmin()` dan `requireSiswa()` tetap tersedia untuk halaman yang hanya boleh dibuka satu role.
2. Token CSRF pada seluruh form POST yang dibandingkan dengan `hash_equals()` dan dirotasi setiap validasi berhasil.
3. Password pengguna disimpan menggunakan `password_hash()` (bcrypt cost 12 pada registrasi).
4. Validasi unggahan foto di server memeriksa `is_uploaded_file()`, ukuran maksimal 2 MB, MIME type menggunakan `finfo` (`image/jpeg`, `image/png`), dan validitas gambar via `getimagesize()`.
5. File foto disimpan dengan nama acak `bin2hex(random_bytes(20))` di [ppdb-smk/uploads/foto/](ppdb-smk/uploads/foto/), dan foto lama otomatis dihapus setelah file baru tersimpan di database.
6. Folder unggahan dilindungi berkas `.htaccess` (`Require all denied` / `Deny from all`) sehingga file hanya dilayani oleh endpoint PHP yang terautentikasi.

**Login multi-user, RBAC, dan manajemen pengguna (Week 13)**

1. Satu form login dipakai seluruh role. Setelah kredensial diverifikasi dengan `password_verify()`, role diambil dari database, id session diperbarui dengan `session_regenerate_id(true)`, lalu pengguna diarahkan ke dashboard sesuai role-nya.
2. Empat role: `admin`, `panitia`, `verifikator`, dan `siswa`. Setiap role memiliki dashboard, menu sidebar, dan hak aksesnya sendiri.
3. Pemeriksaan hak akses dilakukan di sisi server pada setiap halaman terproteksi melalui `requireRole()`. Pengguna yang belum login diarahkan ke halaman login, sedangkan pengguna yang login tetapi tidak berwenang menerima halaman penolakan akses (HTTP 403). Menyembunyikan menu saja tidak dianggap sebagai pembatasan akses.
4. Admin dapat menambah, melihat, mengubah, menonaktifkan, dan menghapus akun pengguna. Password disimpan sebagai hash bcrypt, email dijamin unik, dan role divalidasi terhadap daftar role yang diizinkan.
5. Penghapusan akun dibatasi: admin tidak dapat menghapus akunnya sendiri, admin aktif terakhir tidak dapat dinonaktifkan, dan akun yang masih memiliki data pendaftaran hanya dapat dinonaktifkan agar riwayat siswa tetap utuh.
6. Manajemen pengguna dilengkapi pencarian (nama, email, id pengguna) serta filter berdasarkan role dan status akun.
7. Form pendaftaran publik selalu membuat akun dengan role `siswa`; role tidak pernah diambil dari input pengguna.
8. Tautan Detail dan Edit pada daftar pengguna selalu menyertakan `id_user` sebagai parameter query, sehingga halaman [admin/users/detail.php](ppdb-smk/admin/users/detail.php) dan [admin/users/edit.php](ppdb-smk/admin/users/edit.php) menampilkan data akun yang benar. Tanpa parameter tersebut halaman tujuan menampilkan pesan "Pengguna tidak ditemukan".

---

### Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa Backend | PHP 8.x (ekstensi `pdo_mysql`, `fileinfo`, `iconv`, `zlib`) |
| Database | MySQL 8.0 / MariaDB |
| Web Server | Apache (XAMPP) |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5.3.3 (CDN) |
| Pembuatan PDF | FPDF 1.86 (di-vendor lokal di `ppdb-smk/lib/fpdf/`) |

---

### Arsitektur

```mermaid
graph TB
  Public["Halaman publik<br/>index, auth/login, auth/register"]
  Siswa["Area siswa<br/>dashboard, biodata, pendaftaran, status, upload-foto, lihat-foto"]
  Admin["Area admin<br/>dashboard, siswa, jurusan, verifikasi, lihat-foto"]
  Panitia["Area panitia<br/>dashboard, pendaftaran (hanya baca)"]
  Verifikator["Area verifikator<br/>dashboard antrean verifikasi"]
  Pengguna["Manajemen pengguna<br/>admin/users (khusus admin)"]
  Laporan["Laporan (admin/panitia/verifikator)<br/>admin/laporan.php + 3 endpoint PDF"]
  Bukti["Bukti pendaftaran<br/>siswa/bukti-pendaftaran.pdf.php"]
  Auth["includes/auth.php<br/>session, CSRF, role guard, escaping"]
  LapisData["includes/laporan.php<br/>query + filter bersama UI dan PDF"]
  LapisPDF["includes/pdf.php<br/>PdfReport extends FPDF"]
  FPDF["lib/fpdf/<br/>FPDF 1.86"]
  Storage["uploads/foto/<br/>penyimpanan foto privat (.htaccess)"]
  DB[("MySQL<br/>db_ppdb_smk")]

  Public --> Auth
  Siswa --> Auth
  Admin --> Auth
  Panitia --> Auth
  Verifikator --> Auth
  Pengguna --> Auth
  Laporan --> Auth
  Bukti --> Auth
  Laporan --> LapisData
  Laporan --> LapisPDF
  Bukti --> LapisPDF
  LapisPDF --> FPDF
  LapisData --> DB
  Auth --> DB
  Siswa --> Storage
  Admin --> Storage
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
tugas-pweb-week14/
├── .gitignore                            # Aturan ignore file lokal, unggahan, dan referensi
├── PRD_PPDB_Online_SMK_Nusantara.md      # Dokumen kebutuhan produk (Markdown)
├── README.md                             # Dokumentasi proyek ini
├── DOKUMENTASI_WEEK14.md                 # Dokumentasi fitur laporan PDF dan bukti pendaftaran
├── RANCANGAN_UPGRADE_WEEK14.md           # Dokumen rancangan upgrade Week 14
├── tools/
│   ├── test_week14.sh                    # Skrip pengujian otomatis (endpoint PDF, RBAC, pagination)
│   ├── test_regresi_week13.sh            # Regresi fitur Week 13 (login, RBAC, CRUD pengguna)
│   ├── db_uji.sql                        # Skema database uji terpisah
│   ├── seed_uji.php                      # Pengisi data uji (ratusan baris, memaksa multi-halaman)
│   ├── app_base_test.php                 # Uji APP_BASE, url(), dan konstanta aplikasi
│   ├── app_base_probe.php                # Helper probe untuk app_base_test.php
│   ├── pdf_teks.php                      # Ekstraksi teks dari PDF hasil FPDF
│   ├── pdf_verify.php                    # Pemeriksa struktur PDF per halaman
│   ├── pdf_geom.php                      # Pemeriksa geometri tata letak PDF hasil FPDF
│   ├── pdf_geom_selftest.php             # Uji mandiri pemeriksa geometri
│   ├── batas_baris.php                   # Pembatas jumlah baris laporan PDF
│   ├── seed_dummy_foto.php               # Membuat berkas pas foto pengganti untuk data dummy
│   └── pdf_render_test.php               # Render contoh PDF tanpa database
└── ppdb-smk/                             # Aplikasi utama PHP + MySQL
    ├── .htaccess                         # Nonaktifkan directory listing, proteksi konfigurasi
    ├── index.php                         # Beranda publik dan pengarah login
    ├── db_ppdb_smk.sql                   # Skema database (sudah termasuk 4 role + status akun), seed awal, dan catatan migrasi Week 12
    ├── db_migration_week13.sql            # Migrasi 4 role + status akun + seed panitia/verifikator (untuk DB Week 12 yang sudah ada)
    ├── db_seed_dummy.sql                  # Data dummy: 12 calon siswa beserta pendaftaran, berkas, dan riwayat status
    ├── config/
    │   ├── app.php                       # APP_BASE, APP_TAHUN_AJARAN, APP_NAME, helper url()
    │   ├── app.example.php               # Contoh template konfigurasi lokal aplikasi
    │   ├── database.php                  # Koneksi PDO (env var DB_PASSWORD / override lokal)
    │   └── database.example.php          # Contoh template konfigurasi lokal
    ├── lib/
    │   └── fpdf/                         # FPDF 1.86 (fpdf.php, font/, license.txt)
    ├── includes/
    │   ├── auth.php                      # Session, CSRF, guard role, flash message, escaping
    │   ├── pdf.php                       # Lapisan PDF: PdfReport extends FPDF (kop, footer, pagination)
    │   ├── laporan.php                   # Lapisan data bersama UI laporan & PDF (query + filter)
    │   ├── menu.php                      # Daftar menu sidebar per role
    │   ├── sidebar.php                   # Sidebar dashboard (dipakai bersama)
    │   ├── topbar.php                    # Header halaman dashboard (dipakai bersama)
    │   ├── user.php                      # Helper akun pengguna (relasi, admin aktif)
    │   ├── 403.php                       # Halaman penolakan akses
    │   ├── header.php                    # Layout atas dan Bootstrap 5.3 CDN
    │   └── footer.php                    # Footer dan script JS global
    ├── auth/
    │   ├── login.php                     # Login semua role + tolak akun nonaktif
    │   ├── register.php                  # Registrasi akun calon siswa
    │   └── logout.php                    # Akhiri session
    ├── siswa/
    │   ├── dashboard.php                 # Ringkasan pendaftaran, status foto, dan jadwal
    │   ├── biodata.php                   # Pengisian dan pembaruan biodata siswa
    │   ├── pendaftaran.php               # Pemilihan jurusan dan pembuatan nomor pendaftaran
    │   ├── status.php                    # Detail status dan riwayat perubahan status
    │   ├── upload-foto.php               # Unggah/ganti pas foto dengan preview dan validasi
    │   ├── lihat-foto.php                # Penyaji foto privat khusus pemilik pendaftaran
    │   └── bukti-pendaftaran.pdf.php     # PDF bukti pendaftaran (hanya data sendiri)
    ├── admin/
    │   ├── dashboard.php                 # Statistik pendaftar dan 5 pendaftar terbaru
    │   ├── laporan.php                   # Halaman laporan: filter, rekapitulasi, ekspor PDF
    │   ├── laporan/                      # Endpoint PDF laporan (tanpa header/footer HTML)
    │   │   ├── pendaftaran.pdf.php        # PDF Daftar Pendaftar
    │   │   ├── data-siswa.pdf.php        # PDF Data Siswa
    │   │   └── statistik.pdf.php         # PDF Rekapitulasi
    │   ├── siswa.php                     # Pencarian dan daftar calon siswa
    │   ├── jurusan.php                   # Tambah dan toggle status aktif jurusan
    │   ├── verifikasi.php                # Verifikasi status pendaftaran (admin + verifikator)
    │   ├── lihat-foto.php                # Penyaji foto privat khusus admin/verifikator
    │   └── users/                        # Modul manajemen pengguna (khusus admin)
    │       ├── index.php                 # Daftar pengguna + pencarian + filter role/status
    │       ├── tambah.php                # Tambah akun baru
    │       ├── edit.php                  # Ubah nama, email, role, dan password opsional
    │       ├── detail.php                # Detail akun beserta data terkait
    │       ├── hapus.php                 # Hapus akun (POST, dengan proteksi data terkait)
    │       └── status.php                # Aktif/nonaktifkan akun (POST)
    ├── panitia/
    │   ├── dashboard.php                 # Statistik, rekap per jurusan, pendaftar terbaru
    │   └── pendaftaran.php                # Daftar pendaftaran (hanya baca)
    ├── verifikator/
    │   └── dashboard.php                 # Antrean pendaftaran yang menunggu verifikasi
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

1. PHP 8.x dengan ekstensi `pdo_mysql` dan `fileinfo` aktif, serta `iconv` dan `zlib` untuk pembuatan PDF (kedua ekstensi biasanya sudah aktif secara bawaan).
2. MySQL 8.0 atau MariaDB yang kompatibel.
3. Apache HTTP Server (misalnya melalui XAMPP) dengan `AllowOverride All` aktif untuk direktori proyek agar aturan `.htaccess` berjalan.
4. Batas `upload_max_filesize` dan `post_max_size` di `php.ini` minimal `2M` (bawaan XAMPP biasanya `40M`).
5. Folder `ppdb-smk/lib/fpdf/` harus ikut tersalin bersama aplikasi (berisi `fpdf.php`, `font/`, dan `license.txt`). FPDF tidak memerlukan Composer maupun koneksi internet.

---

### Instalasi dan Menjalankan Aplikasi

#### 1. Salin folder aplikasi ke document root Apache

Salin folder `ppdb-smk/` ke dalam document root Apache. Penempatan **tidak lagi** wajib di `htdocs/ppdb-smk/`: sejak Week 14 seluruh tautan internal memakai helper `url()` dan prefix path ditentukan otomatis oleh konstanta `APP_BASE` di [ppdb-smk/config/app.php](ppdb-smk/config/app.php).

`APP_BASE` dihitung dengan urutan prioritas:

1. `ppdb-smk/config/app.local.php` (override manual, tidak ikut Git),
2. environment variable `APP_BASE`,
3. auto-detect: selisih antara `realpath()` folder aplikasi dan `realpath($_SERVER['DOCUMENT_ROOT'])`,
4. nilai bawaan `/ppdb-smk`.

Artinya memindahkan atau mengganti nama folder aplikasi tidak lagi memerlukan penyuntingan kode.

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

Berkas `[ppdb-smk/db_ppdb_smk.sql](ppdb-smk/db_ppdb_smk.sql)` sudah memuat skema
Week 14 (empat role, kolom status akun, dan seed akun admin, panitia, serta
verifikator), sehingga instalasi baru langsung dapat login tanpa migrasi tambahan.

**Data dummy (opsional, untuk demo dan uji tampilan):**

[ppdb-smk/db_seed_dummy.sql](ppdb-smk/db_seed_dummy.sql) mengisi 12 calon siswa
lengkap dengan biodata, pendaftaran, berkas, dan riwayat status. Impor berkas itu
setelah skema di atas, lalu buat berkas pas fotonya:

```bash
mysql -u root -p db_ppdb_smk < ppdb-smk/db_seed_dummy.sql
php tools/seed_dummy_foto.php
```

Seluruh akun dummy memakai password `Siswa1234`, misalnya
`ahmad.fauzi.ramadhan@student.smk-nusantara.sch.id`. Berkas foto yang dihasilkan
skrip tersimpan di `ppdb-smk/uploads/foto/`, folder yang tidak ikut masuk Git.
Cara menghapus data dummy ada di bagian atas berkas SQL.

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

**Upgrade ke Week 13 (login multi-user, RBAC, manajemen pengguna):**

Database Week 12 yang **sudah ada** perlu satu migrasi tambahan: kolom `users.role`
diperluas menjadi empat role dan ditambahkan kolom status akun. Backup database
terlebih dahulu, lalu jalankan [ppdb-smk/db_migration_week13.sql](ppdb-smk/db_migration_week13.sql)
melalui tab **Import** di `phpMyAdmin`, atau melalui terminal:

```bash
mysql -u root -p < ppdb-smk/db_migration_week13.sql
```

Migrasi tidak menghapus tabel maupun data. Rincian langkah backup, cara menjalankan,
dan cara pembatalan (rollback) tercantum di dalam file migrasi tersebut.

#### 3. Konfigurasi koneksi database

[ppdb-smk/config/database.php](ppdb-smk/config/database.php) secara bawaan cocok dengan instalasi XAMPP lokal standar (`host=localhost`, `dbname=db_ppdb_smk`, `user=root`, password kosong) dan tidak menyimpan kredensial pribadi.

Untuk menyesuaikan kredensial tanpa mengubah file yang dilacak Git, pilih salah satu cara berikut:

- **Opsi A (Environment variable):** Atur `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` pada environment sistem atau konfigurasi VirtualHost Apache.
- **Opsi B (File konfigurasi lokal):** Salin [ppdb-smk/config/database.example.php](ppdb-smk/config/database.example.php) menjadi `ppdb-smk/config/database.local.php`, lalu isi nilai kredensial lokal Anda. File `database.local.php` otomatis diabaikan oleh Git.

#### 4. Jalankan aplikasi

1. Nyalakan modul **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/ppdb-smk/` di browser (atau sertakan port Apache Anda bila berbeda, misalnya `http://localhost:8080/ppdb-smk/`).

#### 5. Akun demo

| Role | Email | Password | Dashboard |
|---|---|---|---|
| Admin (seed SQL) | `admin@smknusantara.sch.id` | `admin123` | `/ppdb-smk/admin/dashboard.php` |
| Panitia (seed migrasi Week 13) | `panitia@smknusantara.sch.id` | `Panitia123` | `/ppdb-smk/panitia/dashboard.php` |
| Verifikator (seed migrasi Week 13) | `verifikator@smknusantara.sch.id` | `Verifikator123` | `/ppdb-smk/verifikator/dashboard.php` |
| Siswa | daftar sendiri di halaman registrasi | — | `/ppdb-smk/siswa/dashboard.php` |

Akun admin dan panitia/verifikator dibuat otomatis oleh seed SQL khusus pengujian
lokal. Segera ubah password akun tersebut jika aplikasi dipasang pada server yang
dapat diakses jaringan luar. Admin dapat membuat, mengubah, menonaktifkan, dan
menghapus akun lain melalui menu **Manajemen Pengguna**.

Untuk menguji fitur unggah pas foto sebagai calon siswa, buat akun melalui halaman
registrasi, lengkapi biodata, ajukan pendaftaran, lalu buka menu **Upload Foto**
selama status pendaftaran masih `Menunggu`.

#### 6. Menjalankan pengujian otomatis

Pengujian memakai database uji terpisah (`db_ppdb_smk_test`); database produksi
`db_ppdb_smk` tidak pernah disentuh.

```bash
export PATH="$PATH:/c/xampp/mysql/bin"
bash tools/test_week14.sh          # fitur Week 14
bash tools/test_regresi_week13.sh  # regresi fitur Week 13
php tools/pdf_geom_selftest.php    # uji mandiri pemeriksa geometri PDF
```

Hasil terakhir: 109 skenario Week 14, 29 skenario regresi Week 13, dan 8 assertions uji mandiri geometri — seluruhnya lulus.

Rincian skenario dan cara mengubah batas baris ada di
[DOKUMENTASI_WEEK14.md](DOKUMENTASI_WEEK14.md#7-pengujian-otomatis).

---

### Skema Database

Enam tabel dengan relasi foreign key:

| Tabel | Fungsi |
|---|---|
| `users` | Akun login untuk empat role (`admin`, `panitia`, `verifikator`, `siswa`), lengkap dengan status akun `aktif`/`nonaktif` dan waktu pembuatan serta pembaruan. |
| `siswa` | Biodata calon siswa (`1:1` dengan `users`, NISN unik). |
| `jurusan` | Program keahlian, kuota, dan status aktif. |
| `pendaftaran` | Data pendaftaran (`PPDB-2026-xxxxx`), satu pendaftaran per siswa per tahun ajaran. |
| `berkas` | Metadata berkas pendaftar, diperluas di Week 12 dengan `nama_file_asli`, `mime_type`, `ukuran_file`, dan `status_verifikasi`. |
| `riwayat_status` | Catatan riwayat perubahan status pendaftaran oleh admin atau verifikator. |

---

### Keterbatasan dan Fitur yang Belum Tersedia

1. Form unggah untuk dokumen lain (`KK`, `Akta`, `Rapor`, `Ijazah`) belum dibuat; saat ini hanya modul pas foto (`Foto`) yang memiliki antarmuka unggah.
2. Panel admin baru menampilkan thumbnail pas foto dan statusnya; aksi tombol khusus untuk menyetujui atau menolak pas foto (`status_verifikasi` di tabel `berkas`) secara terpisah belum ditambahkan.
3. Ekspor laporan tersedia dalam format PDF saja; ekspor Excel/CSV belum dibuat. Modul seleksi berdasarkan nilai/kuota, halaman pengumuman terpisah, pengaturan tahun ajaran dinamis (tahun ajaran masih memakai konstanta `APP_TAHUN_AJARAN`), dan edit/hapus data siswa oleh admin juga belum tersedia.
4. Modul manajemen pengguna belum memiliki: pagination (semua akun ditampilkan dalam satu tabel), reset password via email, serta audit log perubahan akun oleh admin. Hak akses per role sendiri sudah terpisah melalui penjaga peran di setiap halaman, tanpa perlu halaman pengaturan tambahan.
5. Akun yang dinonaktifkan akan ditolak saat login, tetapi sesi yang sudah aktif sebelum akun dinonaktifkan tidak langsung dihentikan; pengguna perlu keluar (logout) terlebih dahulu.
6. Halaman laporan dan PDF membatasi daftar pada 5000 baris. Rekapitulasi tetap menghitung seluruh data yang cocok dengan filter, sedangkan daftar baris dipangkas dan diberi pemberitahuan jumlah data sebenarnya.
7. Kuota jurusan belum ditegakkan otomatis saat status pendaftaran diubah menjadi `Diterima`.
8. Pemeriksa geometri PDF ([tools/pdf_geom.php](tools/pdf_geom.php)) hanya memahami stream yang dihasilkan FPDF; PDF dari pustaka lain (misalnya TCPDF atau ReportLab) berada di luar lingkup pengujian.

---

### Peta Dokumentasi

| Dokumen | Keterangan |
|---|---|
| [PRD_PPDB_Online_SMK_Nusantara.md](PRD_PPDB_Online_SMK_Nusantara.md) | Dokumen kebutuhan produk dalam format Markdown. |
| [DOKUMENTASI_WEEK14.md](DOKUMENTASI_WEEK14.md) | Dokumentasi fitur laporan PDF, bukti pendaftaran, konfigurasi `APP_BASE`, dan cara mengujinya. |
| [RANCANGAN_UPGRADE_WEEK14.md](RANCANGAN_UPGRADE_WEEK14.md) | Dokumen rancangan upgrade Week 14: audit, keputusan arsitektur, dan daftar tugas. |
| [ppdb-smk/db_ppdb_smk.sql](ppdb-smk/db_ppdb_smk.sql) | Skema database lengkap (sudah 4 role + status akun), seed awal, dan query migrasi Week 12. |
| [ppdb-smk/db_migration_week13.sql](ppdb-smk/db_migration_week13.sql) | Migrasi 4 role, status akun, dan seed akun panitia/verifikator. |
| [ppdb-smk/db_seed_dummy.sql](ppdb-smk/db_seed_dummy.sql) | Data dummy 12 calon siswa beserta pendaftaran, berkas, dan riwayat status, untuk demo dan uji tampilan. |
| [tools/seed_dummy_foto.php](tools/seed_dummy_foto.php) | Membuat berkas pas foto pengganti untuk baris foto dummy, lalu memperbarui kolom `ukuran_file`. |
| [ppdb-smk/config/app.example.php](ppdb-smk/config/app.example.php) | Template konfigurasi lokal aplikasi (`APP_BASE` manual). |
| [ppdb-smk/config/database.example.php](ppdb-smk/config/database.example.php) | Template konfigurasi database lokal. |
| [tools/test_week14.sh](tools/test_week14.sh) | Skrip pengujian otomatis: login per role, hak akses, filter, konsistensi angka PDF–HTML, pagination multi-halaman, geometri tata letak PDF, dan batas baris. |
| [tools/test_regresi_week13.sh](tools/test_regresi_week13.sh) | Skrip regresi fitur Week 13 (login 4 role, RBAC, CRUD manajemen pengguna, akses berkas foto) terhadap aplikasi Week 14. |
| [tools/pdf_geom.php](tools/pdf_geom.php) | Pemeriksa geometri tata letak PDF: teks keluar area cetak, teks melewati kolomnya, teks bertumpuk, garis kisi keluar area, dan teks putih yang tidak berada di atas sel berlatar (putih di atas putih). |
| [tools/pdf_geom_selftest.php](tools/pdf_geom_selftest.php) | Uji mandiri pemeriksa geometri, supaya "OK" dari pemeriksa bukan tanpa arti. |

---

### Penulis

[Irsyad Akbar](https://github.com/irsyad-a) - Tugas Pemrograman Web B, 2026.
