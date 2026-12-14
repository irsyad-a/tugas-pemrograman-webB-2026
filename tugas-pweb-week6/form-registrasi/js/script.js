/* ==========================================================================
   FORM REGISTRASI MAHASISWA — script.js
   --------------------------------------------------------------------------
  Semua logika aplikasi (vanilla JavaScript, tanpa library):
     1. Mengisi dropdown dari data.js
     2. Autocomplete Nama Mahasiswa (filter + navigasi keyboard)
     3. Validasi form
     4. Menampilkan ringkasan hasil registrasi
   ========================================================================== */

/* --------------------------------------------------------------------------
   1. PENGAMBILAN ELEMEN DOM
   -------------------------------------------------------------------------- */
const form = document.getElementById("registrasiForm");
const formCard = document.getElementById("formCard");
const resultCard = document.getElementById("resultCard");

const inputNama = document.getElementById("nama");
const inputNim = document.getElementById("nim");
const selectMataKuliah = document.getElementById("mataKuliah");
const selectDosen = document.getElementById("dosenPengampu");

const suggestionList = document.getElementById("suggestionList");
const btnDaftarLagi = document.getElementById("btnDaftarLagi");
const btnReset = document.getElementById("btnReset");

/* Daftar error per field: nama field -> elemen <p> tempat pesan error. */
const errorElements = {
  nama: document.getElementById("namaError"),
  nim: document.getElementById("nimError"),
  mataKuliah: document.getElementById("mataKuliahError"),
  dosenPengampu: document.getElementById("dosenPengampuError")
};

/* --------------------------------------------------------------------------
   2. STATE AUTOCOMPLETE
   -------------------------------------------------------------------------- */
let daftarSaran = [];   /* daftar rekomendasi yang sedang ditampilkan */
let activeIndex = -1;   /* indeks item yang sedang disorot (-1 = tidak ada) */

/* --------------------------------------------------------------------------
   3. FUNGSI UTILITAS
   -------------------------------------------------------------------------- */

/**
 * Membersihkan seluruh pesan error dan penanda visual pada form.
 */
function bersihkanError() {
  for (const namaField in errorElements) {
    errorElements[namaField].textContent = "";
  }

  const inputs = form.querySelectorAll(".field__input");
  for (let i = 0; i < inputs.length; i++) {
    inputs[i].classList.remove("is-invalid");
    inputs[i].removeAttribute("aria-invalid");
  }
}

/**
 * Menampilkan pesan error pada sebuah field.
 * @param {string} namaField - kunci field ("nama", "nim", dst.)
 * @param {string} pesan     - teks pesan yang ditampilkan
 */
function tampilkanError(namaField, pesan) {
  const elemenError = errorElements[namaField];
  elemenError.textContent = pesan;

  const input = document.getElementById(namaField);
  input.classList.add("is-invalid");
  input.setAttribute("aria-invalid", "true");
}

/**
 * Menghapus pesan error pada sebuah field.
 * Dipanggil ketika pengguna mulai mengisi kembali field yang bermasalah.
 * @param {string} namaField - kunci field ("nama", "nim", dst.)
 */
function hapusError(namaField) {
  errorElements[namaField].textContent = "";

  const input = document.getElementById(namaField);
  input.classList.remove("is-invalid");
  input.removeAttribute("aria-invalid");
}

/* --------------------------------------------------------------------------
   4. MENGISI DROPDOWN DARI ARRAY
   -------------------------------------------------------------------------- */

/**
 * Mengisi sebuah <select> dengan pilihan dari array data.
 * @param {HTMLSelectElement} select - elemen dropdown tujuan
 * @param {string[]} data         - array teks pilihan
 */
function isiDropdown(select, data) {
  for (let i = 0; i < data.length; i++) {
    const option = document.createElement("option");
    option.value = data[i];            // nilai yang dikirim ke form
    option.textContent = data[i];      // teks yang ditampilkan pengguna
    select.appendChild(option);
  }
}

/* --------------------------------------------------------------------------
   5. AUTOCOMPLETE NAMA MAHASISWA
   -------------------------------------------------------------------------- */

/**
 * Mencari nama mahasiswa yang diawali teks pencarian (prefix).
 * Pencarian tidak membedakan huruf besar/kecil (toLowerCase).
 *
 * Contoh: mengetik "An" menghasilkan "Andi Saputra", "Anisa Putri",
 * "Ananda Pratama", dan "Anita Rahma".
 *
 * @param {string} keyword - teks yang diketik pengguna
 * @returns {string[]} array nama yang cocok
 */
function cariSaran(keyword) {
  const kataKunci = keyword.trim().toLowerCase();

  if (kataKunci === "") {
    return [];
  }

  // Array filter(): Ambil hanya nama yang diawali kata kunci.
  return DATA_MAHASISWA.filter(function (nama) {
    return nama.toLowerCase().indexOf(kataKunci) === 0;
  });
}

/**
 * Menyorot bagian teks yang sedang diketik (mis. "An" pada "Andi Saputra").
 * Teks tetap dibuat dengan element + textContent (aman dari HTML injection).
 *
 * @param {string} nama     - nama lengkap mahasiswa
 * @param {string} keyword  - teks yang diketik
 * @returns {HTMLElement} elemen <li> siap pakai
 */
function buatItemSaran(nama, keyword) {
  const item = document.createElement("li");
  item.className = "suggestions__item";
  item.setAttribute("role", "option");
  item.setAttribute("id", "saran-" + nama.replace(/\s+/g, "-").toLowerCase());
  item.dataset.nama = nama;

  const kataKunci = keyword.trim().toLowerCase();
  const posisi = nama.toLowerCase().indexOf(kataKunci);

  if (posisi !== -1) {
    // Bagian sebelum kata kunci
    item.appendChild(document.createTextNode(nama.slice(0, posisi)));

    // Bagian yang dicocokkan (ditandai tebal)
    const highlight = document.createElement("mark");
    highlight.textContent = nama.slice(posisi, posisi + kataKunci.length);
    item.appendChild(highlight);

    // Bagian setelah kata kunci
    item.appendChild(document.createTextNode(nama.slice(posisi + kataKunci.length)));
  } else {
    item.textContent = nama;
  }

  return item;
}

/**
 * Menutup dropdown rekomendasi.
 */
function tutupSaran() {
  suggestionList.hidden = true;
  suggestionList.innerHTML = "";
  inputNama.setAttribute("aria-expanded", "false");
  inputNama.removeAttribute("aria-activedescendant");
  activeIndex = -1;
}

/**
 * Menyorot item pada posisi tertentu (untuk navigasi keyboard).
 * @param {number} index - indeks item yang disorot
 */
function sorotItem(index) {
  const items = suggestionList.querySelectorAll(".suggestions__item");

  // Hapus sorotan sebelumnya
  for (let i = 0; i < items.length; i++) {
    items[i].classList.remove("is-active");
    items[i].removeAttribute("aria-selected");
  }

  if (index < 0 || index >= items.length) {
    activeIndex = -1;
    inputNama.removeAttribute("aria-activedescendant");
    return;
  }

  const item = items[index];
  item.classList.add("is-active");
  item.setAttribute("aria-selected", "true");
  activeIndex = index;

  inputNama.setAttribute("aria-activedescendant", item.id);

  // Pastikan item yang disorot selalu terlihat di dalam daftar.
  if (item.scrollIntoView) {
    item.scrollIntoView({ block: "nearest" });
  }
}

/**
 * Menampilkan daftar rekomendasi sesuai teks yang diketik.
 * @param {string} keyword - teks yang diketik pengguna
 */
function tampilkanSaran(keyword) {
  daftarSaran = cariSaran(keyword);

  // Kosongkan daftar lama sebelum membuat item baru
  suggestionList.innerHTML = "";
  activeIndex = -1;

  // Teks kosong -> tutup dropdown
  if (keyword.trim() === "") {
    tutupSaran();
    return;
  }

  // Tidak ada nama yang cocok -> tampilkan pesan "Nama tidak ditemukan"
  if (daftarSaran.length === 0) {
    const pesan = document.createElement("li");
    pesan.className = "suggestions__empty";
    pesan.textContent = "Nama tidak ditemukan";
    suggestionList.appendChild(pesan);

    suggestionList.hidden = false;
    inputNama.setAttribute("aria-expanded", "true");
    return;
  }

  // Buat <li> untuk setiap nama yang cocok
  for (let i = 0; i < daftarSaran.length; i++) {
    suggestionList.appendChild(buatItemSaran(daftarSaran[i], keyword));
  }

  suggestionList.hidden = false;
  inputNama.setAttribute("aria-expanded", "true");
}

/**
 * Memilih salah satu rekomendasi: nama dimasukkan ke input, dropdown ditutup.
 * @param {string} nama - nama yang dipilih
 */
function pilihSaran(nama) {
  inputNama.value = nama;
  tutupSaran();

  // Hapus error lama (pengguna sudah mengisi nama dengan benar)
  hapusError("nama");

  inputNama.focus();
}

/* --------------------------------------------------------------------------
   6. VALIDASI FORM
   -------------------------------------------------------------------------- */

/**
 * Memeriksa seluruh field. Mengembalikan true jika semua data valid.
 * @returns {boolean} true bila form layak dikirim
 */
function validasiForm() {
  bersihkanError();
  let valid = true;

  // Nama mahasiswa
  if (inputNama.value.trim() === "") {
    tampilkanError("nama", "Nama mahasiswa wajib diisi.");
    valid = false;
  }

  // NIM (tanpa pembatasan panjang)
  if (inputNim.value.trim() === "") {
    tampilkanError("nim", "NIM wajib diisi.");
    valid = false;
  }

  // Mata kuliah
  if (selectMataKuliah.value === "") {
    tampilkanError("mataKuliah", "Mata kuliah wajib dipilih.");
    valid = false;
  }

  // Dosen pengampu
  if (selectDosen.value === "") {
    tampilkanError("dosenPengampu", "Dosen pengampu wajib dipilih.");
    valid = false;
  }

  return valid;
}

/* --------------------------------------------------------------------------
   7. MENAMPILKAN HASIL REGISTRASI
   -------------------------------------------------------------------------- */

/**
 * Menampilkan kartu ringkasan berisi data mahasiswa.
 */
function tampilkanHasil() {
  // textContent digunakan agar data pengguna tidak ditafsirkan sebagai HTML.
  document.getElementById("resultNama").textContent = inputNama.value.trim();
  document.getElementById("resultNim").textContent = inputNim.value.trim();
  document.getElementById("resultMataKuliah").textContent = selectMataKuliah.value;
  document.getElementById("resultDosen").textContent = selectDosen.value;

  formCard.hidden = true;
  resultCard.hidden = false;

  // Fokus ke tombol "Daftar Lagi" agar pengguna langsung tahu apa selanjutnya.
  btnDaftarLagi.focus();
}

/**
 * Mengosongkan seluruh field form dan menyembunyikan kartu hasil.
 */
function resetForm() {
  form.reset();
  bersihkanError();
  tutupSaran();
  formCard.hidden = false;
  resultCard.hidden = true;
  inputNama.focus();
}

/* --------------------------------------------------------------------------
   8. EVENT LISTENER
   -------------------------------------------------------------------------- */

/* --- Mengisi kedua dropdown saat halaman dimuat --- */
isiDropdown(selectMataKuliah, MATA_KULIAH);
isiDropdown(selectDosen, DOSEN_PENGAMPU);

/* --- Autocomplete: event input pada kolom nama --- */
inputNama.addEventListener("input", function () {
  // Jika sebelumnya field ini bermasalah, hapus pesan errornya.
  hapusError("nama");
  tampilkanSaran(inputNama.value);
});

/* --- Menghapus pesan error begitu pengguna mulai mengisi ulang field --- */
inputNim.addEventListener("input", function () {
  hapusError("nim");
});

selectMataKuliah.addEventListener("change", function () {
  hapusError("mataKuliah");
});

selectDosen.addEventListener("change", function () {
  hapusError("dosenPengampu");
});

/* --- Autocomplete: event focus menampilkan kembali saran terakhir --- */
inputNama.addEventListener("focus", function () {
  if (inputNama.value.trim() !== "") {
    tampilkanSaran(inputNama.value);
  }
});

/* --- Autocomplete: memilih rekomendasi dengan klik --- */
suggestionList.addEventListener("mousedown", function (event) {
  // Mencegah input kehilangan fokus sebelum event "click" selesai.
  event.preventDefault();
});

suggestionList.addEventListener("click", function (event) {
  const item = event.target.closest(".suggestions__item");
  if (item) {
    pilihSaran(item.dataset.nama);
  }
});

/* --- Autocomplete: menutup dropdown saat klik di luar --- */
document.addEventListener("click", function (event) {
  if (!event.target.closest(".field__autocomplete")) {
    tutupSaran();
  }
});

/* --- Autocomplete: navigasi keyboard --- */
inputNama.addEventListener("keydown", function (event) {
  const jumlahItem = daftarSaran.length;

  // ArrowDown: pindah ke rekomendasi berikutnya
  if (event.key === "ArrowDown") {
    event.preventDefault();
    if (jumlahItem === 0) return;

    if (suggestionList.hidden) {
      tampilkanSaran(inputNama.value);
    }
    sorotItem(activeIndex + 1 >= jumlahItem ? 0 : activeIndex + 1);
    return;
  }

  // ArrowUp: pindah ke rekomendasi sebelumnya
  if (event.key === "ArrowUp") {
    event.preventDefault();
    if (jumlahItem === 0) return;

    if (suggestionList.hidden) {
      tampilkanSaran(inputNama.value);
    }
    sorotItem(activeIndex - 1 < 0 ? jumlahItem - 1 : activeIndex - 1);
    return;
  }

  // Enter: memilih item yang sedang disorot
  if (event.key === "Enter") {
    if (!suggestionList.hidden && activeIndex >= 0 && activeIndex < jumlahItem) {
      event.preventDefault();
      pilihSaran(daftarSaran[activeIndex]);
    }
    return;
  }

  // Escape: menutup dropdown tanpa memilih apa pun
  if (event.key === "Escape") {
    if (!suggestionList.hidden) {
      event.preventDefault();
      tutupSaran();
    }
  }
});

/* --- Submit form: validasi lalu tampilkan ringkasan --- */
form.addEventListener("submit", function (event) {
  // Mencegah halaman dimuat ulang (tidak ada backend).
  event.preventDefault();

  if (validasiForm()) {
    tampilkanHasil();
  } else {
    // Fokus ke field pertama yang bermasalah.
    const fieldInvalid = form.querySelector(".is-invalid");
    if (fieldInvalid) {
      fieldInvalid.focus();
    }
  }
});

/* --- Tombol "Daftar Lagi" --- */
btnDaftarLagi.addEventListener("click", function () {
  resetForm();
});

/* --- Tombol "Reset Form" --- */
btnReset.addEventListener("click", function () {
  resetForm();
});
