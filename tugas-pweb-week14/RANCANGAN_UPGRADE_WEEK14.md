# Implementation Plan: Ekspor Laporan PDF & Bukti Pendaftaran (Week 14)

Project: PPDB Online SMK Nusantara — `tugas-pweb-week14/ppdb-smk/`
Base: (copy) `tugas-pweb-week13/ppdb-smk/` — **tidak ada rebuild, pengembangan inkremental.**
Materi acuan: [Membuat Laporan PDF (PHP + MySQL)](https://fajarbaskoro.blogspot.com/2022/11/membuat-laporan-pdf.html) — library **FPDF**.

## 0. Ringkasan Keputusan (sudah dikonfirmasi user)

| # | Keputusan | Nilai | Alasan |
|---|---|---|---|
| D1 | Cakupan = **PDF laporan (internal) + PDF bukti pendaftaran (siswa)** | Sesuai Tahap 2 PRD: "Cetak bukti pendaftaran" + "Ekspor laporan ke Excel atau PDF". Week 14 = 1 minggu, jadi fokus PDF saja |
| D2 | Library = **FPDF 1.86, di-vendor lokal** (`lib/fpdf/`) | Sama persis dengan materi; tanpa Composer (tidak terpasang di mesin ini); FPDF ringan, mature, `Cell()` persis seperti tutorial |
| D3 | Base path = **konstanta `APP_BASE` terpusat** di `config/app.php` | 87 kemunculan hardcoded di 25 file + 4 bug Week 13 = rapuh. Sekali dibenahi, tidak ada `sed` lagi tiap minggu |

---

## 1. Hasil Audit — Week 13

### 1.1 Stack terverifikasi di mesin ini

| Komponen | Status |
|---|---|
| PHP CLI | 8.4.0 (NTS) — `C:\Users\LEGION\.config\herd-lite\bin\php.exe` |
| Ekstensi relevan | `gd`, `iconv`, `mbstring`, `zlib` — **cukup** untuk FPDF (butuh `zlib` untuk kompresi, `iconv`/`mbstring` untuk konversi charset) |
| Composer | ❌ **tidak ada** → FPDF harus di-vendor manual, bukan `composer require` |
| MariaDB (XAMPP) | ⚠️ **belum berjalan** — `mysql.exe` ada di `C:\xampp\mysql\bin\`, koneksi ditolak (`ERROR 2002`). Harus dinyalakan untuk pengujian |
| FPDF 1.86 | ✅ terunduh & diverifikasi — `fpdf.org/en/dl.php?v=186&f=zip` (183.368 byte, ZIP valid). Isi: `fpdf.php`, `font/` (14 font), `makefont/`, `license.txt` |
| Dokumen root lokal | `C:\xampp\htdocs\ppdb-smk\` = **salinan lama** (`admin/` & `config/` 25 Nov, `includes/` 18 Nov — tidak sinkron dengan repo). Perlu disinkronkan saat deploy |

### 1.2 Yang sudah ada dan TIDAK diubah

- `config/database.php` — PDO, `getDB()` singleton, prepared statement, `ATTR_EMULATE_PREPARES=false`.
- `includes/auth.php` — session (`cookie_httponly`, `SameSite=Lax`), `isLoggedIn()`, `requireLogin()`, `requireAdmin()`, `requireSiswa()`, `requireRole()`, `currentUser()`, `csrfToken()`/`verifyCsrf()` (rotasi token), `e()`, `flashSet()`/`flashGet()`, `dashboardUrlFor()`, `roleLabel()`, `allRoles()`.
- `includes/menu.php` + `sidebar.php` + `topbar.php` + `header.php` + `footer.php` — satu sumber kebenaran navigasi per role.
- `admin/verifikasi.php` — dipakai bersama Admin & Verifikator (`requireRole('admin','verifikator')`), sudah menulis `riwayat_status` tiap perubahan status.
- Design system: `card-ppdb`, `tbl-ppdb`, `badge-ppdb` (+ varian status), `btn-ppdb` (`btn-blue|white|outline|gold`), `flash flash-ok|flash-err`, `form-ppdb`, `mb-field`, `stat-grid/stat-card`, `sidebar`, `page-title`.
- `assets/js/main.js` — sudah ada handler `[data-confirm]`.
- Skema DB 6 tabel: `users`, `siswa`, `jurusan`, `pendaftaran`, `berkas`, `riwayat_status`. **Week 14 tidak menambah tabel** (semua data laporan sudah ada).

### 1.3 Temuan / kesenjangan

| # | Temuan | Bukti | Dampak |
|---|---|---|---|
| F1 | **Base path inkonsisten (bug nyata terbawa dari Week 13).** 25 file pakai prefix `/tugas_week_12-13/ppdb-smk/`, tapi 4 file di `siswa/` masih pakai prefix lama `/ppdb-smk/` | `siswa/{biodata,pendaftaran,status,upload-foto}.php` — `grep -rn "'/ppdb-smk/"` | Di deploy dengan prefix `/tugas_week_12-14/`, **4 halaman siswa broken** (link ke `/ppdb-smk/...` → 404). `sed` PANDUAN_DEPLOY menyasar `ppdb-smk/` di repo week13; file `siswa/` lolos |
| F2 | Hardcoded base path tersebar | 87 kemunculan di 25 file | Tiap minggu harus `sed` ulang; satu kelalaian = seluruh menu rusak |
| F3 | `tahun_ajaran` di-hardcode `'2026/2027'` | 31 kemunculan di 8 file (`admin/dashboard`, `admin/siswa`, `admin/verifikasi`, `panitia/*`, `siswa/*`, `includes/footer`, `includes/header`, `index`) | Laporan PDF butuh tahun ajaran di header/footer; hardcode = laporan salah tahun saat TA berikutnya |
| F4 | Materi FPDF hanya tutorial dasar | Artikel: tanpa header/footer, tanpa nomor halaman, tanpa logo, tanpa `MultiCell()`, hanya `Output()` tanpa argumen | Harus dilengkapi sendiri agar layak produksi (nomor halaman wajib untuk laporan multi-halaman) |
| F5 | Core font FPDF = Latin-1 | FPDF 1.86 `Output($dest,$name,$isUTF8)`, core font Helvetica/Courier/Times tidak punya glyph UTF-8 | Teks Indonesia beraksen/tanda baca (`–`, `—`) bisa jadi kotak. Wajib `iconv('UTF-8','ISO-8859-1//TRANSLIT', ...)` |
| F6 | **Kuota jurusan tidak pernah ditegakkan** | `grep -rn "kuota"` → hanya read/insert, tidak ada pengecekan saat ubah status ke `Diterima` | Melanggar PRD BR-10. Di luar scope PDF, dicatat sebagai kandidat Week 15+ |
| F7 | Pagination tabel belum ada | README "Keterbatasan" butir 3 & 4 | Laporan PDF **wajib** punya pagination → memaksa ada (batas halaman + header tabel berulang) |
| F8 | Tidak ada halaman `laporan` sama sekali | PRD 10.2 sudah memproyeksikan `admin/laporan.php`; FR-3.9 & AC-10 mensyaratkan ekspor | Week 14 = mengisi gap ini |

### 1.4 Relasi data (untuk query laporan)

```
users ─1:1─ siswa ─1:N─ pendaftaran ─1:N─ berkas
                      │                    └─ jenis_berkas='Foto', status_verifikasi
                      └─N:1─ jurusan (kuota)
              pendaftaran ─1:N─ riwayat_status (audit trail)
```
Pendaftaran unik per (`id_siswa`, `tahun_ajaran`) → join laporan aman, tidak ada duplikat baris.

---

## 2. Hasil Telaah Materi — Tutorial FPDF

### 2.1 Yang diambil dari materi (dipakai langsung)

| Elemen materi | Pemetaan ke upgrade ini |
|---|---|
| Unduh `fpdf181.zip` → ekstrak ke folder library | → `ppdb-smk/lib/fpdf/` (versi **1.86**, bukan 1.81 — bugfix & dukungan lebih baik) |
| `$pdf = new FPDF('l','mm','A5')` | → `new FPDF('L','mm','A4')` — A5 terlalu sempit untuk tabel 8 kolom; **landscape A4** untuk laporan tabular |
| `$pdf->AddPage()` | → dipanggil otomatis oleh `SetAutoPageBreak(true, 15)` + `AcceptPageBreak()` kustom |
| `$pdf->SetFont('Arial','B',16)` | → core font = `Helvetica` (Arial tidak tersedia di FPDF; `Helvetica` = metrik Arial) |
| `$pdf->Cell(190,7,'...',0,1,'C')` | → judul laporan, sama persis |
| `$pdf->Cell(20,6,'NIM',1,0)` … | → header tabel laporan pendaftar (parameter `1` = border, `0` = lanjut horizontal, `1` = baris baru) |
| `include 'koneksi.php'` + `mysqli_query` | → `getDB()` (PDO) + prepared statement — **bukan** mysqli, biar konsisten dengan 34 file existing |
| `while ($row = mysqli_fetch_array(...))` | → `foreach ($stmt->fetchAll() as $row)` |
| `$pdf->Output()` | → `$pdf->Output('D', $filename)` (unduh) atau `Output('I')` (preview/cetak) |

### 2.2 Yang perlu dilengkapi di atas materi (wajib untuk produksi)

| Tambahan | Alasan |
|---|---|
| **Subclass `PdfReport extends FPDF`** dengan `Header()` & `Footer()` kustom | Materi tidak punya keduanya. Tanpa footer → laporan 5 halaman tidak tahu halaman ke berapa |
| **`AliasNbPages()` + `PageNo()`** | "Halaman 1 dari 5" — nomor halaman total butuh `AliasNbPages()` (materi tidak menyebut) |
| **`AcceptPageBreak()` override** | Ulangi baris header tabel di setiap halaman baru (F7) |
| **`MultiCell()`** | `Cell()` memotong teks panjang; nama/alamat siswa bisa >1 baris |
| **`iconv()` / `mb_convert_encoding()`** | Core font Latin-1 (F5) |
| **`Image()` untuk logo** | `assets/images/` masih kosong; logo harus ada |
| **Tombol "Unduh" & "Cetak"** (`Output('D')` vs `Output('I')`) | Materi hanya `Output()` = inline |
| **`ob_end_clean()` sebelum `Output()`** | Script PDF tidak boleh meng-output apa pun sebelum PDF (bukan `header.php`!) |
| **Sanitasi filename** `Content-Disposition` | Cegah header injection lewat nama file |

---

## 3. Keputusan Arsitektur

1. **FPDF di-vendor, bukan Composer.** Composer tidak ada di mesin; repo juga tidak punya `composer.json`. `lib/fpdf/` berisi `fpdf.php` + `font/` + `license.txt` (lisensi FPDF bebas dipakai untuk aplikasi, wajib menyertakan `license.txt`).
2. **`APP_BASE` dihitung otomatis, bukan ditulis manual.** Konstanta di `config/app.php`:
   - Prioritas 1: `config/app.local.php` (override manual, gitignored).
   - Prioritas 2: `getenv('APP_BASE')`.
   - Prioritas 3: **auto-detect** — bandingkan `realpath()` folder aplikasi dengan `realpath($_SERVER['DOCUMENT_ROOT'])`, selisihnya = prefix. Contoh: app di `docroot/tugas_week_12-14/ppdb-smk/` → `APP_BASE = '/tugas_week_12-14/ppdb-smk'`.
   - Prioritas 4 (fallback): `/ppdb-smk`.
   Hasil: **berpindah minggu depan cukup ganti nama folder, tanpa `sed`.** Menutup F1 & F2 sekaligus.
3. **Helper `url($path)`** — satu-satunya cara membuat URL di dalam kode. Semua `'/tugas_week_12-13/ppdb-smk/...'` → `url('admin/siswa.php')`.
4. **`APP_TAHUN_AJARAN` konstanta** di `config/app.php` (default `'2026/2027'`), menggantikan 31 hardcode (F3).
5. **Lapisan PDF terisolasi**: `includes/pdf.php` berisi subclass + helper. Endpoint PDF **tidak pernah** `include header.php`/`footer.php` — output PDF harus binary-clean.
6. **Semua query laporan pakai prepared statement** — konsisten dengan codebase; nama file PDF disanitasi whitelist.
7. **Guard berbasis role**, mengikuti pola `admin/verifikasi.php`:
   - Laporan internal → `requireRole('admin', 'panitia', 'verifikator')`.
   - Bukti pendaftaran → `requireSiswa()` **+** cek kepemilikan baris (`id_siswa` dari session, bukan dari query string).
8. **Tanpa tabel baru.** Rekap per jurusan/jenis kelamin/status dihitung dari 4 tabel existing.

---

## 4. Matriks Hak Akses (tambahan Week 14)

| Halaman | admin | panitia | verifikator | siswa |
|---|:-:|:-:|:-:|:-:|
| `admin/laporan.php` (UI laporan + filter) | ✅ | ✅ | ✅ | ❌ |
| `admin/laporan/pendaftaran.pdf.php` | ✅ | ✅ | ✅ | ❌ |
| `admin/laporan/data-siswa.pdf.php` | ✅ | ✅ | ✅ | ❌ |
| `admin/laporan/statistik.pdf.php` | ✅ | ✅ | ✅ | ❌ |
| `siswa/bukti-pendaftaran.pdf.php` | ✅ | ✅ | ✅ | ✅ (hanya miliknya) |

> Landscape A4, satuan `mm`, core font Helvetica/Helvetica-Bold.

---

## 5. Task List

### Phase 1 — Fondasi (base path + tahun ajaran + library PDF)
- [ ] **T1** `config/app.php` — `APP_BASE` (auto-detect + override), `APP_TAHUN_AJARAN`, `APP_NAME`.
- [ ] **T2** `includes/app.php` — helper `url($path)`; di-require dari `includes/auth.php` supaya tersedia global.
- [ ] **T3** Replace 87 hardcode base path + 4 bug F1 → `url()`. Verifikasi: `grep -rn "tugas_week_12-13\|'/ppdb-smk/" --include=*.php ppdb-smk/ | wc -l` = **0**.
- [ ] **T4** Replace 31 hardcode `'2026/2027'` → `APP_TAHUN_AJARAN`. Verifikasi: `grep -rn "2026/2027" --include=*.php ppdb-smk/` = **0** (kecuali `config/app.php`).
- [ ] **T5** Vendor FPDF 1.86 → `ppdb-smk/lib/fpdf/` (`fpdf.php`, `font/`, `license.txt`).
- [ ] **T6** `includes/pdf.php` — `PdfReport extends FPDF` (header, footer + `AliasNbPages()`, `AcceptPageBreak()`, `Output()` wrapper, `sanitizeFilename()`).

**Checkpoint 1:** semua halaman lama tetap membuka normal (URL absolut & relatif sama-sama jalan), `php -l` bersih di 34 file.

### Phase 2 — Lapisan PDF + laporan admin/panitia/verifikator
- [ ] **T7** `admin/laporan.php` — UI: filter tahun ajaran, jurusan, status, pencarian; kartu statistik; tombol "Unduh PDF" (4 export) + tabel pratinjau.
- [ ] **T8** `admin/laporan/pendaftaran.pdf.php` — PDF **Daftar Pendaftar**: No, No. Pendaftaran, Nama, NISN, Jurusan, Status, Tgl Daftar. Header: judul + tahun ajaran; footer: "Halaman X dari Y".
- [ ] **T9** `admin/laporan/data-siswa.pdf.php` — PDF **Data Siswa**: No, NISN, Nama, JK, Asal Sekolah, Status PPDB.
- [ ] **T10** `admin/laporan/statistik.pdf.php` — PDF **Rekapitulasi**: per jurusan (kuota, daftar, diterima, ditolak, sisa kuota), per status, per jenis kelamin — memenuhi PRD FR-3.9.
- [ ] **T11** Tombol export di `admin/siswa.php`, `admin/verifikasi.php`, `panitia/pendaftaran.php` (filter yang sedang aktif diteruskan ke PDF).
- [ ] **T12** Menu sidebar "Laporan" untuk admin/panitia/verifikator di `includes/menu.php`.

**Checkpoint 2:** 3 PDF ter-render benar, filter jalan, angka PDF = angka di layar (dicocokkan manual).

### Phase 3 — Bukti pendaftaran untuk siswa
- [ ] **T13** `siswa/bukti-pendaftaran.pdf.php` — PDF bukti: kop sekolah, nomor pendaftaran, biodata ringkas, jurusan, status, tanggal, kolom tanda tangan. **Hanya data sendiri** (`id_siswa` dari session).
- [ ] **T14** Tombol "Unduh Bukti Pendaftaran" di `siswa/status.php` + `siswa/dashboard.php`.

**Checkpoint 3:** siswa A tidak bisa mengunduh bukti siswa B (pemilik diambil dari session, bukan query string).

### Phase 4 — Keamanan, pengujian, dokumentasi
- [ ] **T15** Review keamanan: output PDF binary-clean (`ob_end_clean`), tidak bocor info DB, filename disanitasi, filter tervalidasi whitelist, `requireRole` di setiap endpoint, tidak ada `include header.php` di script PDF.
- [ ] **T16** `tools/test_week14.sh` — pengujian otomatis (curl + cookie jar + PHP built-in server + MariaDB): login 4 role → buka/export tiap PDF (cek magic bytes `%PDF-`), 403 silang role, bukti pendaftaran lintas siswa ditolak, filter PDF = filter HTML, 0 hardcode tersisa.
- [ ] **T17** `DOKUMENTASI_WEEK14.md` + update `README.md` (fitur, cara pakai, struktur folder, `lib/fpdf/`, `APP_BASE`) + update `PANDUAN_DEPLOY.md` (prefix `/tugas_week_12-14/`, tanpa `sed` lagi).

**Checkpoint 4:** seluruh skenario lulus + dokumentasi lengkap.

---

## 6. Struktur Folder Setelah Upgrade

```text
tugas-pweb-week14/
├── ppdb-smk/
│   ├── config/
│   │   ├── app.php              # BARU — APP_BASE, APP_TAHUN_AJARAN
│   │   ├── app.local.php        # BARU — (contoh, gitignored)
│   │   ├── database.php
│   │   └── database.example.php
│   ├── lib/                     # BARU
│   │   └── fpdf/                # BARU — FPDF 1.86 (fpdf.php, font/, license.txt)
│   ├── includes/
│   │   ├── app.php              # BARU — helper url()
│   │   ├── pdf.php              # BARU — PdfReport extends FPDF
│   │   └── auth.php menu.php sidebar.php topbar.php header.php footer.php 403.php
│   ├── admin/
│   │   ├── laporan.php          # BARU — UI laporan
│   │   └── laporan/             # BARU — endpoint PDF
│   │       ├── pendaftaran.pdf.php
│   │       ├── data-siswa.pdf.php
│   │       └── statistik.pdf.php
│   ├── siswa/
│   │   └── bukti-pendaftaran.pdf.php   # BARU
│   └── … (sisanya tidak berubah)
├── tasks/plan.md   tasks/todo.md   tools/test_week14.sh
├── RANCANGAN_UPGRADE_WEEK14.md   # dokumen ini
└── README.md  DOKUMENTASI_WEEK14.md  PANDUAN_DEPLOY.md  PRD_*.md
```

---

## 7. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| `APP_BASE` auto-detect salah di server hosting (symlink / `DOCUMENT_ROOT` tak akurat) | Tinggi — semua menu rusak | 3 lapis fallback (local override → env → auto-detect → default); `APP_BASE` bisa di-override tanpa edit kode; uji URL absolut & relatif setelah deploy |
| Core font FPDF tidak bisa render karakter non-Latin-1 | Sedang — kotak/tofu di PDF | `iconv('UTF-8','ISO-8859-1//TRANSLIT')` di semua teks; uji nama beraksen (`é`, `ü`) |
| `header.php` ikut ter-output sebelum PDF | Tinggi — PDF rusak | Script PDF **tidak** include header/footer; `ob_end_clean()` sebelum `Output()`; uji magic bytes `%PDF-` di byte pertama |
| Skala data: ratusan baris → PDF sangat panjang | Sedang | Pagination otomatis + `AcceptPageBreak()` mengulang header tabel; batasi ke 1 tahun ajaran |
| Output PDF bocor ke user tanpa role | Tinggi | `requireRole()`/`requireSiswa()` di setiap endpoint; kepemilikan dicek dari session |
| Angka PDF ≠ angka di layar | Tinggi — laporan tak dipercaya | Satu fungsi query dipakai bersama oleh UI & PDF (sumber kebenaran tunggal) |
| MariaDB belum jalan → pengujian gagal | Sedang | Nyalakan MySQL XAMPP sebelum T16 |
| `lib/fpdf/` masuk git tapi `license.txt` terhapus | Sedang — lisensi | `license.txt` ikut di-commit; sertakan di T5 |
| Ganti nama folder tiap minggu (Week 15 dst) | Rendah | `APP_BASE` auto-detect → cukup ganti nama folder, bukan edit kode |

---

## 8. Di Luar Cakupan (Week 14)

- Ekspor **Excel/CSV** (PRD menyebutnya, tapi butuh format tambahan — agenda Week 15+).
- **Seleksi** berdasarkan nilai & kuota (PRD Tahap 2) — termasuk modul `seleksi.php`.
- **Pengumuman hasil** ke siswa (PRD 3.8) — perlu halaman pengumuman.
- **Upload dokumen** KK/Akta/Rapor (PRD 3.6) — `berkas` sudah punya kolomnya, tinggal UI.
- **Penegakan kuota** saat status → `Diterima` (F6) — bug nyata, tapi di luar scope PDF.
- **Pagination tabel HTML** — non-table PDF sudah ada pagination; tabel HTML tetap menampilkan semua baris.

---

## 9. Open Questions (untuk user)

- [ ] **Nama lembaga di kop PDF** — "SMK Nusantara" (konsisten dengan aplikasi) atau nama lengkap resmi? → default: **"SMK Nusantara"**.
- [ ] **Logo** — `assets/images/` kosong. FPDF butuh raster (PNG), tidak bisa pakai SVG. Pilihan: cari PNG logo, atau PDF tanpa logo (kop teks saja). → default: **tanpa logo, kop teks saja**, supaya tidak ada aset binary yang harus dicari.
- [ ] **Tanda tangan** — PDF laporan perlu kolom tanda tangan (kepala sekolah / ketua panitia)? → default: **ya, satu blok tanda tangan** di laporan rekap, tanpa nama pribadi.
- [ ] **Format unduh** — PDF dikirim sebagai `Content-Disposition: attachment` (langsung terunduh) atau `inline` (buka di tab browser, user prints sendiri)? → default: **dua tombol** — "Unduh PDF" (attachment) dan "Pratinjau" (inline).
- [ ] **Tahun ajaran** — `APP_TAHUN_AJARAN` default `'2026/2027'`. Ganti ke `'2027/2028'` sekarang, atau biarkan sampai ada data TA baru? → default: **biarkan `'2026/2027'`** (data existing).

---

## 10. Lampiran — Potret API FPDF yang dipakai

```php
// lib/fpdf/fpdf.php  (FPDF 1.86)
class FPDF {
    public function __construct($orientation = 'P', $unit = 'mm', $size = 'A4');
    public function AddPage($orientation = '', $size = '');
    public function SetFont($family, $style = '', $size = 0);
    public function SetAutoPageBreak($auto, $margin = 0);
    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '');
    public function MultiCell($w, $h = 0, $txt = '', $border = 0, $align = 'J', $fill = false);
    public function Image($file, $x = null, $y = null, $w = 0, $h = 0, $type = '', $link = '');
    public function Line($x1, $y1, $x2, $y2);
    public function Ln($h = null);
    public function SetFillColor($r, $g = null, $b = null);
    public function SetTextColor($r, $g = null, $b = null);
    public function SetDrawColor($r, $g = null, $b = null);
    public function SetLeftMargin($m);  public function SetRightMargin($m);  public function SetTopMargin($m);
    public function AliasNbPages();      //总数 untuk {nb} — wajib untuk footer
    public function PageNo();
    public function Output($dest = '', $name = '', $isUTF8 = false);
}
```

Turunan yang dibuat di `includes/pdf.php`:

```php
class PdfReport extends FPDF {
    public function __construct(string $judul, string $subJudul = '') {
        parent::__construct('L', 'mm', 'A4');
        // … set margin, font, AliasNbPages(), SetAutoPageBreak(true, 18)
    }
    public function Header()  { /* kop: judul laporan, tahun ajaran, garis bawah */ }
    public function Footer()  { /* "Halaman X dari Y" + nama sekolah */ }
    public function AcceptPageBreak() { /* ulang header tabel di halaman baru */ }
    public function safe(string $s): string { /* iconv UTF-8 → ISO-8859-1 */ }
    public function tableHeader(array $cols): void { /* Cell() per kolom */ }
    public function tableRow(array $cols): void { /* MultiCell() per kolom */ }
}
```

Catatan penting `Output($dest, $name, $isUTF8)`:
- `$dest = 'D'` → unduh dengan nama `$name` (wajib disanitasi).
- `$dest = 'I'` → inline di browser.
- `$dest = 'F'` → tulis ke file di server.
- `$isUTF8 = true` **tidak** membuat core font bisa UTF-8; tetap perlu konversi `ISO-8859-1`. Atribut ini hanya relevan bila memakai font TTF unicode via `makefont` — di luar cakupan.

---

## 11. Checklist Verifikasi Akhir

- [ ] `php -l` bersih untuk semua 34+ file PHP
- [ ] `grep -rn "tugas_week_12-13" --include=*.php ppdb-smk/ | wc -l` = 0
- [ ] `grep -rn "'/ppdb-smk/" --include=*.php ppdb-smk/ | wc -l` = 0
- [ ] `grep -rn "2026/2027" --include=*.php ppdb-smk/ | wc -l` = 0 (di luar `config/app.php`)
- [ ] `grep -rn "my_sqli\|mysqli_" --include=*.php ppdb-smk/ | wc -l` = 0 (konsistensi PDO)
- [ ] PDF terunduh valid: byte pertama `%PDF-`, ukuran > 1 KB
- [ ] 4 role → dashboard masing-masing; role salah → 403
- [ ] Angka di PDF identik dengan angka di halaman HTML
- [ ] `lib/fpdf/license.txt` ada di repo
- [ ] `README.md` & `DOKUMENTASI_WEEK14.md` ter-update


