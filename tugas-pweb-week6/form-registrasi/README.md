# Form Registrasi Mahasiswa — Latihan JavaScript (PWeb 3)

Aplikasi web satu halaman untuk mengisi form registrasi mahasiswa dengan fitur **autocomplete nama**,
sesuai latihan pertama pada materi Pemrograman Web 3 (JavaScript).

Dibangun **murni** dengan HTML5, CSS3, dan Vanilla JavaScript — tanpa framework,
tanpa library, tanpa CDN, tanpa backend. Cukup buka `index.html` di browser.

---

## Fitur

| Fitur | Keterangan |
| --- | --- |
| Autocomplete Nama | Rekomendasi nama muncul otomatis saat mengetik; pencarian tidak membedakan huruf besar/kecil. |
| Navigasi keyboard | `ArrowUp` / `ArrowDown` memilih rekomendasi, `Enter` memakai pilihan, `Escape` menutup dropdown. |
| Validasi form | Pesan error muncul di bawah field yang bermasalah beserta penanda visual. |
| Ringkasan hasil | Kartu ringkasan data registrasi setelah submit berhasil. |
| Tombol aksi | **Daftar Lagi** (isi ulang form) dan **Reset Form** (kosongkan form). |

## Struktur File

```
form-registrasi/
│
├── index.html      # Struktur halaman & form
├── css/
│   └── style.css   # Seluruh tampilan (desain modern, responsif)
├── js/
│   ├── data.js     # Array data mahasiswa, mata kuliah, dan dosen pengampu
│   └── script.js   # Logika autocomplete, validasi, dan tampilkan hasil
└── README.md
```

## Cara Menjalankan

1. Buka folder `form-registrasi/`.
2. Klik dua kali `index.html` (atau seret ke browser).
3. Tidak perlu server, Node.js, atau instalasi apa pun.

> Direkomendasikan browser modern (Chrome, Edge, Firefox) versi terbaru.

## Konsep JavaScript yang Digunakan

Semua kode berada di `js/script.js` dan `js/data.js` dengan komentar bahasa Indonesia.

- **Variabel** `let` dan `const` untuk menyimpan reference ke elemen DOM dan state.
- **Array** (`DATA_MAHASISWA`, `MATA_KULIAH`, `DOSEN_PENGAMPU`) sebagai sumber data.
- **Function** untuk memisahkan concern: `cariSaran()`, `tampilkanSaran()`, `validasiForm()`, `tampilkanHasil()`, dll.
- **Conditional** (`if`, `else if`, `switch` pada `keydown`) untuk alur validasi dan navigasi keyboard.
- **Array `filter()`** untuk mencari nama yang cocok dengan keyword.
- **DOM manipulation** memakai `createElement()`, `appendChild()`, `textContent`, `classList`, dan `hidden`.
- **`addEventListener()`** untuk event `input`, `click`, `mousedown`, `keydown`, dan `submit`.
- **Aman dari HTML injection**: data pengguna selalu ditampilkan lewat `textContent`, bukan `innerHTML`.

## Alur Kerja Aplikasi

1. Halaman dimuat → `index.html` memanggil `isiDropdown()` untuk mengisi `<select>` Mata Kuliah dan Dosen Pengampu.
2. Pengguna mengetik di kolom **Nama Mahasiswa** → event `input` memanggil `tampilkanSaran()`:
   - `cariSaran()` menyaring `DATA_MAHASISWA` dengan `filter()` dan `toLowerCase()`.
   - Hasilnya dirender sebagai `<li>` di dalam `ul#suggestionList`.
   - Jika tidak ada yang cocok, list menampilkan pesan **"Nama tidak ditemukan"**.
3. Rekomendasi dapat dipilih dengan **klik** atau **keyboard** (`ArrowUp`/`ArrowDown`/`Enter`).
4. Tombol **Submit Registrasi** ditekan → event `submit` menjalankan `validasiForm()`:
   - Field kosong → pesan error tampil + penanda `.is-invalid`, form **tidak** diproses.
   - Semua valid → `tampilkanHasil()` menyembunyikan form dan menampilkan kartu ringkasan.
5. Tombol **Daftar Lagi** / **Reset Form** mengembalikan halaman ke form kosong.

## Catatan

- Tidak ada data yang dikirim ke server atau disimpan di database — semuanya diproses di dalam browser.
- panjang NIM tidak dibatasi secara tetap; yang divalidasi hanya apakah NIM terisi.
- Nama tetap boleh diketik manual, tanpa harus memilih salah satu rekomendasi.

## Referensi

- https://fajarbaskoro.blogspot.com/2017/03/pweb-3-javascript.html
- https://codestudio80.blogspot.com/2026/04/javascript-latihan-1.html
