# Dokumentasi Week 14 — Laporan PDF & Bukti Pendaftaran

Dokumen ini menjelaskan fitur yang ditambahkan pada Week 14: laporan PDF
internal, PDF bukti pendaftaran untuk siswa, konfigurasi terpusat aplikasi,
dan cara mengujinya.

Week 14 adalah pengembangan inkremental dari Week 13. Tidak ada tabel database
baru, tidak ada perubahan pada skema, dan seluruh modul Week 13 (login 4 role,
RBAC, dashboard per role, manajemen pengguna, unggah pas foto) tetap berjalan.

---

## 1. Ringkasan Fitur

| # | Fitur | Lokasi |
|---|---|---|
| F1 | Konfigurasi terpusat (`APP_BASE`, `APP_TAHUN_AJARAN`, `APP_NAME`) + helper `url()` | `ppdb-smk/config/app.php` |
| F2 | Lapisan PDF: kop teks, footer "Halaman X dari Y", pagination multi-halaman, konversi karakter | `ppdb-smk/includes/pdf.php` |
| F3 | Lapisan data bersama untuk laporan (query + filter) | `ppdb-smk/includes/laporan.php` |
| F4 | Halaman laporan: filter, rekapitulasi, pratinjau, ekspor | `ppdb-smk/admin/laporan.php` |
| F5 | Endpoint PDF: Daftar Pendaftar, Data Siswa, Rekapitulasi | `ppdb-smk/admin/laporan/*.pdf.php` |
| F6 | PDF bukti pendaftaran untuk siswa (hanya miliknya) | `ppdb-smk/siswa/bukti-pendaftaran.pdf.php` |
| F7 | Batas baris laporan + pemberitahuan pemotongan | `ppdb-smk/includes/laporan.php` |
| F8 | Menu "Laporan" untuk admin, panitia, dan verifikator | `ppdb-smk/includes/menu.php` |

---

## 2. Konfigurasi Terpusat

Semua konstanta aplikasi berada di `ppdb-smk/config/app.php`.

| Konstanta | Nilai bawaan | Fungsi |
|---|---|---|
| `APP_BASE` | auto-detect | Prefix URL folder aplikasi. Menghapus seluruh prefix hardcoded `/ppdb-smk/...` dan `/tugas_week_12-13/...`. |
| `APP_TAHUN_AJARAN` | `2026/2027` | Tahun ajaran aktif. Dipakai di query, kop PDF, dan seluruh halaman. |
| `APP_NAME` | `SMK Nusantara` | Nama sekolah pada kop PDF dan footer. |

### Urutan penentuan `APP_BASE`

1. `ppdb-smk/config/app.local.php` — override manual (tidak ikut Git).
2. Environment variable `APP_BASE`.
3. Auto-detect: `realpath()` folder aplikasi dibandingkan `realpath($_SERVER['DOCUMENT_ROOT'])`, selisihnya menjadi prefix.
4. Bawaan `/ppdb-smk`.

Nilai dari environment variable dinormalisasi (backslash Windows → garis miring)
sebelum dipakai, karena `getenv()` di Windows dapat mengembalikan path bergaya
Windows yang akan merusak URL.

Contoh `config/app.local.php`:

```php
<?php
define('APP_BASE', '/tugas_week_12-14/ppdb-smk');
```

### Helper `url()`

```php
url('admin/siswa.php')  // → /ppdb-smk/admin/siswa.php
url()                   // → /ppdb-smk/
url('/admin/siswa.php') // → /ppdb-smk/admin/siswa.php (tanpa // ganda)
```

Helper ini berada di `config/app.php` (bukan file terpisah) supaya hanya ada satu
sumber kebenaran konfigurasi. File dimuat oleh `includes/auth.php` dan
`includes/footer.php`, sehingga tersedia di seluruh halaman.

---

## 3. Lapisan PDF (`includes/pdf.php`)

`PdfReport extends FPDF` (FPDF 1.86, di-vendor lokal di `ppdb-smk/lib/fpdf/`).

### 3.1 Aturan pagination

Aturan berikut dijamin oleh kelas ini dan diperiksa otomatis oleh
`tools/pdf_verify.php`:

1. **Header kolom tabel digambar tepat satu kali per halaman.**
   Penanggung jawabnya ada di `PdfReport` (`drawTableRow()` dan `flushHeader()`),
   bukan di `Header()` FPDF. Inilah akar bug header tabel yang tampil dua kali:
   ketika penggambaran header ada di dua tempat (callback halaman FPDF *dan*
   penggambaran ulang saat pindah halaman), header pasti dobel.

2. **Header kolom selalu menyertai minimal satu baris data.**
   `setTableColumns()` menandai header sebagai "tertunda"; header baru
   digambar ketika baris data pertama siap digambar. Jika ruang tidak cukup,
   halaman justru dipindah lebih dulu. Akibatnya tidak ada lagi baris judul
   kolom yang sendirian tertinggal di kaki halaman.

3. **Baris data tidak pernah terbelah antarhalaman.**
   Tinggi baris dihitung lebih dulu dengan replika algoritma pembungkusan
   `MultiCell()` FPDF, lalu baris dipindahkan utuh ke halaman berikutnya bila
   tidak muat. Selama menggambar isi baris, `AcceptPageBreak()` dimatikan
   supaya FPDF tidak memecah baris di tengah jalan.

4. **Header kolom tidak terpotong.** Baris judul kolom digambar pada satu
   koordinat Y dan selalu berada di atas isi tabel.

5. **Blok tanda tangan utuh.** Bila ruang tersisa tidak cukup, blok pindah ke
   halaman baru secara keseluruhan.

### 3.2 Metode penting

| Metode | Keterangan |
|---|---|
| `setTableColumns(array $cols)` | Mendefinisikan kolom tabel. Memulai tabel baru; header tabel sebelumnya digambar lebih dulu bila masih tertunda, dan header tabel baru digambar bersama baris data pertamanya. |
| `drawTableRow(array $cells)` | Menggambar satu baris data; tidak pernah terbelah antarhalaman. |
| `sectionTitle(string $text)` | Judul bagian di atas tabel (mis. "Rekapitulasi per Jurusan"). |
| `note(string $text)` | Catatan kecil di bawah isi laporan (mis. pemberitahuan pemotongan). |
| `signatureBlock(string $jabatan)` | Blok tanda tangan di bawah laporan rekap. |
| `send(string $dest, string $name)` | Mengirim PDF: `'D'` unduh, `'I'` pratinjau. Membersihkan output buffer lebih dulu agar byte pertama berkas adalah `%PDF-`. |
| `safe(string $s)` | Mengubah UTF-8 menjadi Latin-1 agar core font FPDF dapat menampilkannya. |
| `PdfReport::sanitizeFilename(string $name)` | Membatasi nama file PDF pada karakter aman. |

### 3.3 Karakter teks

Core font FPDF (Helvetica) memakai charset Latin-1. Semua teks yang dicetak
melewati `safe()` yang menjalankan
`iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s)`.

Hasil konversi karakter yang sering dipakai:

| Masukan | Keluaran |
|---|---|
| `é`, `ü`, `ñ` | tetap sama (byte Latin-1) |
| `–` (en dash), `—` (em dash) | `-` |
| `…` (ellipsis) | `...` |
| `·` (middle dot) | tetap sama |
| `€` | `EUR` |

---

## 4. Lapisan Data Laporan (`includes/laporan.php`)

Satu sumber kebenaran untuk angka pada layar maupun PDF. Semua query memakai
PDO prepared statement; nilai filter dari query string tidak pernah dirangkai
ke SQL.

| Fungsi | Fungsi |
|---|---|
| `laporanFilters()` | Membaca dan membersihkan filter dari query string (whitelist). |
| `laporanWherePendaftaran($filter)` | Fragmen `WHERE` bersama untuk query data dan query hitung. |
| `laporanPendaftaran($filter, $urut, $batas)` | Baris pendaftaran sesuai filter. `$batas = null` berarti tanpa batas. |
| `laporanWhereSiswa($filter)` | Fragmen `WHERE` bersama untuk laporan siswa. |
| `laporanSiswa($filter, $batas)` | Baris siswa, termasuk yang belum mendaftar. |
| `laporanHitungPendaftaran($filter)` / `laporanHitungSiswa($filter)` | Jumlah seluruh data yang cocok dengan filter. |
| `laporanRekap($rows, $jurusan)` | Rekapitulasi per status, per jenis kelamin, dan per jurusan. |
| `laporanDeskripsi($filter, $jurusan)` | Ringkasan filter aktif untuk kop PDF. |
| `laporanQueryString($filter)` | Query string filter untuk meneruskan filter ke endpoint PDF. |

### Batas baris

`LAPORAN_MAX_BARIS` (bawaan `5000`) membatasi daftar baris pada halaman laporan
dan pada PDF. Query mengambil `batas + 1` baris sehingga pemotongan terdeteksi
tanpa query hitung tambahan. Ketika daftar dipangkas:

- halaman laporan menampilkan pemberitahuan beserta jumlah data sebenarnya,
- PDF menampilkan catatan yang sama di bawah tabel.

Rekapitulasi **tidak** memakai batas ini: rekap menghitung seluruh data yang
cocok dengan filter, sehingga angka rekap tetap utuh.

Nilai batas dapat ditimpa lewat environment variable `LAPORAN_MAX_BARIS`
(1–100000). Variabel ini dipakai skrip pengujian untuk menguji jalur pemotongan
tanpa membuat dataset melebihi 5000 baris.

### Catatan filter status (R5)

Rekapitulasi sengaja **tidak** memakai filter status. Bila rekap per status
dihitung pada satu status saja, rinciannya menjadi tidak bermakna. Halaman
laporan menampilkan keterangan yang sama, sehingga angka PDF = angka layar.

---

## 5. Halaman dan Endpoint

### 5.1 `admin/laporan.php`

- Diizinkan: `admin`, `panitia`, `verifikator`.
- Filter: tahun ajaran, jurusan, status, pencarian (`q`).
- Kartu rekapitulasi, tabel pratinjau pendaftar, rekap per jurusan, per status,
  dan per jenis kelamin.
- Tautan ekspor ke tiga endpoint PDF, masing-masing dengan mode **Unduh**
  (`attachment`) dan **Pratinjau** (`inline`).

### 5.2 Endpoint PDF

| Endpoint | Isi |
|---|---|
| `admin/laporan/pendaftaran.pdf.php` | No, No. Pendaftaran, Nama Lengkap, NISN, Jurusan, Status, Tgl Daftar. Mendukung `urut=pendaftaran\|nama\|tanggal`. |
| `admin/laporan/data-siswa.pdf.php` | No, NISN, Nama Lengkap, Jenis Kelamin, Asal Sekolah, Status PPDB. |
| `admin/laporan/statistik.pdf.php` | Rekap per jurusan (kuota, daftar, diterima, ditolak, sisa kuota), per status, per jenis kelamin, dan ringkasan. |

Semua endpoint:

- memanggil `requireRole('admin', 'panitia', 'verifikator')`,
- tidak pernah menyertakan `includes/header.php` atau `includes/footer.php`,
- memakai `send()` sehingga byte pertama berkas adalah `%PDF-`,
- menyanitasi nama file melalui `PdfReport::sanitizeFilename()`.

### 5.3 `siswa/bukti-pendaftaran.pdf.php`

- Memanggil `requireSiswa()`.
- Data siswa dan pendaftaran diambil dari `$_SESSION['id_user']`; parameter URL
  apa pun (mis. `id_siswa`) **diabaikan** dan tidak pernah menentukan pemilik
  dokumen.
- Siswa tanpa pendaftaran menerima HTTP 404, bukan PDF kosong.
- Layout portrait A4, berisi kop, nomor pendaftaran, biodata, jurusan, status,
  tanggal pendaftaran, dan blok tanda tangan.

---

## 6. Hak Akses

| Halaman | admin | panitia | verifikator | siswa |
|---|:-:|:-:|:-:|:-:|
| `admin/laporan.php` | ✅ | ✅ | ✅ | ❌ |
| `admin/laporan/pendaftaran.pdf.php` | ✅ | ✅ | ✅ | ❌ |
| `admin/laporan/data-siswa.pdf.php` | ✅ | ✅ | ✅ | ❌ |
| `admin/laporan/statistik.pdf.php` | ✅ | ✅ | ✅ | ❌ |
| `siswa/bukti-pendaftaran.pdf.php` | ❌ | ❌ | ❌ | ✅ (hanya miliknya) |

Endpoint bukti pendaftaran sengaja dibatasi untuk siswa saja: kepemilikan
berkas ditentukan dari session siswa, sehingga petugas tidak punya dokumen
miliknya sendiri untuk diunduh. Petugas yang mencoba membukanya menerima
HTTP 403.

---

## 7. Pengujian Otomatis

```bash
# Prasyarat: PHP CLI, MariaDB/MySQL (XAMPP), curl.
export PATH="$PATH:/c/xampp/mysql/bin"
bash tools/test_week14.sh
```

Skrip akan:

1. membuat ulang database uji `db_ppdb_smk_test` (database produksi tidak
   pernah disentuh),
2. mengisi data uji dengan ratusan baris pendaftaran agar laporan benar-benar
   berpindah halaman,
3. menyalakan server PHP bawaan pada `http://127.0.0.1:8765` dengan
   `display_errors=1` dan `error_reporting=E_ALL`, sehingga warning, notice,
   atau deprecation apa pun ikut terlihat dan membuat berkas PDF gagal diuji,
4. menjalankan seluruh skenario dan mencetak ringkasan lulus/gagal.

| Variabel | Fungsi |
|---|---|
| `BASE_URL` | alamat server uji (default `http://127.0.0.1:8765`) |
| `MYSQL` | path ke executable `mysql`/`mariadb` |
| `DB_UJI` | nama database uji |
| `LAPORAN_MAX_BARIS` | batas baris untuk uji jalur pemotongan |

Cakupan skenario:

| Bagian | Yang diperiksa |
|---|---|
| 1. Autentikasi | Login keempat role ke dashboard masing-masing; password salah ditolak. |
| 1b. Konfigurasi | `tools/app_base_test.php`: auto-detect di document root dan di subfolder, override `app.local.php`, override environment variable, normalisasi garis miring terbalik, nilai bawaan, `url()`, dan konstanta aplikasi. |
| 2. Hak akses | Tiga role internal boleh membuka halaman laporan; siswa dan tamu ditolak. |
| 3. Endpoint PDF | Tiap role × tiap laporan: HTTP 200, byte pertama `%PDF-`, `Content-Type`, nama berkas saat diunduh, dan berkas ditutup rapi (`%%EOF`). |
| 4. Filter | Jumlah baris PDF = jumlah baris HTML untuk tiap filter status; filter tidak dikenal diabaikan. |
| 5. Bukti pendaftaran | Siswa mengunduh bukti miliknya; `id_siswa` di URL diabaikan; NISN siswa lain tidak bocor; petugas ditolak; siswa tanpa pendaftaran menerima 404. |
| 6. Pemeriksaan statis | Tidak ada base path atau tahun ajaran hardcoded, konsisten memakai PDO, skrip PDF bebas header/footer HTML, `license.txt` dan 14 font FPDF ada, seluruh berkas PHP diawali tag pembuka `<?php`, seluruh berkas PHP lolos `php -l`, dan halaman HTML tidak memuat kode PHP mentah. |
| 7. Pagination | Laporan beberapa halaman: header kolom tepat sekali per halaman, baris tidak terbelah, blok tanda tangan ada, bukti pendaftaran satu halaman. |
| 7b. Geometri tata letak PDF | `tools/pdf_geom.php` memeriksa teks keluar area cetak, teks melewati kolomnya, dua teks bertumpuk, garis kisi keluar area, dan teks putih yang tidak berada di atas sel berlatar (putih di atas putih) pada keempat PDF yang dihasilkan aplikasi. Uji mandiri `tools/pdf_geom_selftest.php` memastikan pemeriksa menolak tata letak yang sengaja rusak, menerima tata letak rapi, memuat seluruh 14 font inti FPDF, menghitung lebar teks dengan metrik font yang tepat, menolak teks putih tanpa latar, dan menerima teks putih di atas sel biru maupun teks gelap di atas kertas putih. |
| 8. Batas baris | Jumlah baris pada layar dan PDF mengikuti batas; pemberitahuan pemotongan muncul di layar dan di PDF. |
| 9. Konsistensi | Filter jurusan, filter tanpa hasil, Data Siswa PDF = halaman data siswa, rekapitulasi PDF = kartu statistik, isi bukti pendaftaran. |

Pengujian batas baris dijalankan dengan batas kecil pada port terpisah:

```bash
BASE_URL=http://127.0.0.1:8766 LAPORAN_MAX_BARIS=60 bash tools/test_week14.sh
```

### Regresi Week 13

Week 14 tidak mengubah modul Week 13, jadi skenario Week 13 (login 4 role,
RBAC, CRUD manajemen pengguna, unggah pas foto) dijalankan ulang terhadap
aplikasi Week 14:

```bash
bash tools/test_regresi_week13.sh
```

Skrip ini memakai database uji sendiri (`db_ppdb_smk_test`) dan port
`http://127.0.0.1:8766`.

### Pemeriksa PDF

`tools/pdf_verify.php` membaca stream konten PDF dan memeriksa per halaman:

- berapa kali header kolom tabel muncul (harus tepat satu),
- apakah baris tabel terbelah antarhalaman,
- apakah label header berada pada satu garis dan di atas isi tabel,
- apakah ada teks yang jatuh ke area footer.

`tools/pdf_teks.php` mengekstrak teks dari PDF untuk memeriksa isi (nomor
pendaftaran, jumlah baris, blok tanda tangan).

`tools/pdf_geom.php` memeriksa posisi tata letak, bukan hanya strukturnya.
Pemeriksa membaca stream konten, melacak warna yang berlaku (warna isi sel
dan warna teks, masing-masing di dalam scope `q ... Q`), lalu memastikan:

- teks tidak keluar area cetak dan tidak melewati kolomnya,
- dua teks pada satu garis dasar tidak bertumpuk,
- garis dasar teks berada di dalam pita baris yang memuatnya,
- garis kisi tabel tidak keluar area,
- setiap teks putih berada di atas sel berlatar berwarna; teks putih tanpa
  sel berlatar berarti putih di atas putih dan tidak terlihat.

Aturan terakhir inilah yang menangkap bug baris data pertama yang kosong:
header tabel memakai teks putih, dan bila warna itu tidak dipulihkan,
baris data pertama ikut tercetak putih di atas kertas putih.

Uji mandirinya ada di `tools/pdf_geom_selftest.php`: pemeriksa harus menolak
PDF yang sengaja rusak (termasuk PDF dengan teks putih tanpa latar), dan
menerima PDF dengan teks putih di atas sel biru maupun teks gelap di atas
kertas putih.

Keterbatasan: pemeriksaan ini bersifat struktural (posisi, isi, penanda).
Tidak ada perender visual (raster) yang dipakai, sehingga hasil gambar akhir
tidak dinilai piksel per piksel.

---

## 8. Catatan Keamanan

1. Output PDF bersih: `send()` menghapus seluruh output buffer sebelum
   `Output()`, sehingga tidak ada HTML, warning, atau spasi sebelum `%PDF-`.
2. Kegagalan pembuatan PDF ditangkap (`try/catch`), detail kesalahan hanya
   ditulis ke `error_log`, dan pengguna menerima HTTP 500 dengan pesan umum.
3. Nama file PDF disanitasi whitelist `A-Za-z0-9._-`; `../../etc/passwd`
   menjadi `etc-passwd.pdf`.
4. Filter tervalidasi whitelist: tahun ajaran (maks. 9 karakter), jurusan
   (`ctype_digit`), status (daftar tetap), dan pencarian (maks. 100 karakter).
5. Setiap query laporan memakai prepared statement; tidak ada nilai dari
   `$_GET` yang dirangkai ke SQL.
6. Bukti pendaftaran memakai identitas session, bukan parameter URL.

---

## 9. Penempatan di Server

Tidak ada penyuntingan kode yang diperlukan saat folder aplikasi dipindahkan:

```text
htdocs/tugas_week_12-14/ppdb-smk/   →  APP_BASE = /tugas_week_12-14/ppdb-smk
htdocs/ppdb-smk/                    →  APP_BASE = /ppdb-smk
```

Bila auto-detect tidak berhasil (misalnya `DOCUMENT_ROOT` tidak akurat), buat
`ppdb-smk/config/app.local.php`:

```php
<?php
define('APP_BASE', '/tugas_week_12-14/ppdb-smk');
```

Pastikan folder `ppdb-smk/lib/fpdf/` ikut tersalin (berisi `fpdf.php`, `font/`,
dan `license.txt`), dan `ppdb-smk/uploads/foto/` dapat ditulis oleh proses
Apache.

---

## 10. Yang Tidak Berubah

- Skema database: enam tabel (`users`, `siswa`, `jurusan`, `pendaftaran`,
  `berkas`, `riwayat_status`). Tidak ada tabel atau kolom baru.
- Sistem autentikasi, RBAC, CSRF, dan validasi unggahan foto.
- Gaya antarmuka (`card-ppdb`, `tbl-ppdb`, `badge-ppdb`, `btn-ppdb`, dan
  seterusnya).

---

## 11. Data Dummy

Untuk mengisi dasbor, laporan, dan halaman verifikasi dengan data yang wajar,
repo ini menyediakan `ppdb-smk/db_seed_dummy.sql`. Isinya 12 calon siswa: biodata
lengkap, satu pendaftaran per orang, berkas KK, akta, dan rapor, berkas pas foto,
serta riwayat perubahan status. Nomor pendaftaran memakai format yang sama dengan
aplikasi, `PPDB-2026-01001` sampai `PPDB-2026-01012`.

Cara memakainya:

```bash
mysql -u root -p db_ppdb_smk < ppdb-smk/db_seed_dummy.sql
php tools/seed_dummy_foto.php
```

Skrip `tools/seed_dummy_foto.php` menggambar berkas pas foto pengganti untuk
setiap baris foto dummy, lalu mengisi kolom `berkas.ukuran_file`. Folder
`ppdb-smk/uploads/foto/` tidak masuk Git, jadi berkas gambar harus dibuat ulang
setiap kali repo di-clone. Skrip aman dijalankan berulang kali karena berkas yang
sudah ada tidak ditimpa.

Seluruh akun dummy memakai password `Siswa1234`. Contohnya
`ahmad.fauzi.ramadhan@student.smk-nusantara.sch.id`.

Sebaran status sengaja dibuat beragam supaya laporan punya isi yang berbeda:
lima pendaftar diterima, dua diverifikasi, dua ditolak, dan tiga masih menunggu.
Tiga siswa sengaja belum mengunggah pas foto, satu akun berstatus nonaktif, dan
dua berkas rapor berstatus `pending` untuk menguji tampilan verifikasi berkas.

Baris dummy memakai id 101 sampai 112 pada tabel `users`, `siswa`, dan
`pendaftaran`. Menghapus data dummy:

```sql
DELETE FROM `riwayat_status` WHERE `id_pendaftaran` BETWEEN 101 AND 112;
DELETE FROM `berkas`         WHERE `id_pendaftaran` BETWEEN 101 AND 112;
DELETE FROM `pendaftaran`    WHERE `id_pendaftaran` BETWEEN 101 AND 112;
DELETE FROM `siswa`          WHERE `id_siswa`      BETWEEN 101 AND 112;
DELETE FROM `users`          WHERE `id_user`       BETWEEN 101 AND 112;
```

Berkas `db_seed_dummy.sql` boleh dijalankan berulang kali. Berkas dan riwayat
status untuk pendaftaran dummy dihapus lebih dulu, lalu diisi ulang, sehingga
hasilnya sama setiap kali impor.
