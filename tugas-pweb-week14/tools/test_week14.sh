#!/usr/bin/env bash
# =============================================================================
# Pengujian otomatis — PPDB Online SMK Nusantara, Week 14
#
# Menguji lapis PDF (laporan internal + bukti pendaftaran): hak akses,
# kebersihan output PDF, filter, konsistensi angka, pagination multi-halaman,
# batas baris laporan, dan kepemilikan bukti pendaftaran.
#
# Cara pakai:
#   bash tools/test_week14.sh
#
# Variabel lingkungan:
#   BASE_URL          alamat server uji (default http://127.0.0.1:8765)
#   MYSQL             path ke executable mysql/mariadb
#   DB_UJI            nama database uji (default db_ppdb_smk_test)
#   LAPORAN_MAX_BARIS batas baris laporan untuk uji batas (opsional)
#
# Prasyarat: PHP CLI, MySQL/MariaDB (XAMPP), dan ekstensi curl.
# Database uji `db_ppdb_smk_test` dibuat ulang oleh skrip ini; database
# produksi `db_ppdb_smk` tidak pernah disentuh.
# =============================================================================

set -uo pipefail

BASE="${BASE_URL:-http://127.0.0.1:8765}"
PORT="${BASE##*:}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
APP="$ROOT/ppdb-smk"
TMP="$(mktemp -d)"
DB_UJI="${DB_UJI:-db_ppdb_smk_test}"
MYSQL="${MYSQL:-}"
SERVER_PID=""
MAX_BARIS="${LAPORAN_MAX_BARIS:-}"

LULUS=0
GAGAL=0

bersih() { rm -rf "$TMP"; }
matikan_server() {
    if [ -n "$SERVER_PID" ]; then
        kill "$SERVER_PID" 2>/dev/null
        wait "$SERVER_PID" 2>/dev/null
    fi
}
trap 'bersih; matikan_server' EXIT

lulus()  { LULUS=$((LULUS+1)); printf '  [LULUS] %s\n' "$1"; }
gagal()  { GAGAL=$((GAGAL+1)); printf '  [GAGAL] %s\n' "$1"; [ -n "${2:-}" ] && printf '          %s\n' "$2"; }
cek()    { if [ "$2" = "$3" ]; then lulus "$1"; else gagal "$1" "harapan=$3 nyata=$2"; fi; }

judul() { printf '\n=== %s ===\n' "$1"; }

# --- Login -------------------------------------------------------------------
# login <email> <password> <cookie-jar>  ->  "<http_code> <redirect_url>"
login() {
    local email="$1" sandi="$2" jar="$3" token
    rm -f "$jar"
    token=$(curl -s -c "$jar" "$BASE/auth/login.php" \
        | grep -o 'csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
    curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{http_code} %{redirect_url}' \
        -X POST \
        --data-urlencode "csrf_token=$token" \
        --data-urlencode "email=$email" \
        --data-urlencode "password=$sandi" \
        "$BASE/auth/login.php"
}

# --- Unduh PDF ---------------------------------------------------------------
# unduh_pdf <jar> <path> <keluaran>  ->  http_code dicetak ke stdout
unduh_pdf() {
    local jar="$1" path="$2" keluar="$3"
    curl -s -b "$jar" -c "$jar" -D "$keluar.headers" -o "$keluar.pdf" -w '%{http_code}' "$BASE$path"
}

# --- Pemeriksaan berkas PDF --------------------------------------------------
# pdf_ada <berkas>  ->  "ya" bila byte pertama %PDF-
pdf_ada() {
    local magic
    magic=$(head -c 5 "$1" 2>/dev/null)
    [ "$magic" = "%PDF-" ] && echo ya || echo tidak
}

# --- Jumlah baris data di PDF (dihitung dari nomor pendaftaran) ---------------
pdf_jumlah_baris() {
    php "$ROOT/tools/pdf_teks.php" "$1" 2>/dev/null | grep -c '^PPDB-' || true
}

# --- Jumlah baris data di PDF Data Siswa (dihitung dari kolom NISN) ----------
pdf_jumlah_nisn() {
    php "$ROOT/tools/pdf_teks.php" "$1" 2>/dev/null | grep -cE '^[0-9]{10}$' || true
}

# --- Nilai satu baris tabel pada PDF (baris berikutnya setelah penanda) ------
pdf_baris_nilai() {
    php "$ROOT/tools/pdf_teks.php" "$1" 2>/dev/null \
        | awk -v penanda="$2" '$0 == penanda { getline; print; exit }'
}

# --- Berkas PDF ditutup dengan benar (marker %%EOF) --------------------------
pdf_utuh() {
    tail -c 32 "$1" 2>/dev/null | grep -q '%%EOF' && echo ya || echo tidak
}

# --- Periksa struktur PDF (header kolom, baris terbelah, teks keluar area) ---
# pdf_periksa <berkas> <label-header> <penanda> <lanjutan>
# Mengembalikan 0 bila struktur PDF benar.
pdf_periksa() {
    php "$ROOT/tools/pdf_verify.php" "$1" "$2" "$3" "$4" > "$TMP/verify.out" 2>&1
}

# --- Jumlah halaman PDF -----------------------------------------------------
pdf_jumlah_halaman() {
    php "$ROOT/tools/pdf_verify.php" "$1" 2>/dev/null | sed -n 's/^halaman  *: *//p' | head -1
}

# =============================================================================
# Persiapan
# =============================================================================
printf 'PPDB SMK Nusantara — pengujian otomatis Week 14\n'
printf 'Aplikasi : %s\n' "$APP"
printf 'Server   : %s\n' "$BASE"
printf 'Database : %s\n' "$DB_UJI"

if [ ! -d "$APP" ]; then
    printf '\nFolder aplikasi tidak ditemukan: %s\n' "$APP"
    exit 1
fi

# Siapkan database uji.
# Cari mysql/mariadb: pakai MYSQL bila diisi, else cari di PATH dan folder XAMPP.
if [ -z "${MYSQL:-}" ]; then
    if command -v mysql >/dev/null 2>&1; then
        MYSQL="mysql"
    elif command -v mariadb >/dev/null 2>&1; then
        MYSQL="mariadb"
    else
        for kandidat in \
            "/c/xampp/mysql/bin/mysql.exe" \
            "/c/laragon/bin/mysql/mysql-*/bin/mysql.exe" \
            "/c/wamp64/bin/mysql/mysql-*/bin/mysql.exe" \
            "/usr/bin/mysql"
        do
            if [ -x "$kandidat" ]; then
                MYSQL="$kandidat"
                break
            fi
        done
    fi
fi

if [ -z "${MYSQL:-}" ] || ! command -v "$MYSQL" >/dev/null 2>&1 && [ ! -x "$MYSQL" ]; then
    printf '\nMySQL/MariaDB tidak ditemukan. Set MYSQL=<path mysql> lalu jalankan ulang.\n'
    printf 'Pengujian runtime dilewati.\n'
    exit 2
fi

DB_UJI="$DB_UJI" "$MYSQL" -u root < "$ROOT/tools/db_uji.sql" >/dev/null 2>&1
if ! "$MYSQL" -u root -e "USE \`$DB_UJI\`; SELECT 1 FROM users LIMIT 1;" >/dev/null 2>&1; then
    printf '\nDatabase uji %s tidak bisa dipakai. Pengujian runtime dilewati.\n' "$DB_UJI"
    exit 2
fi
php "$ROOT/tools/seed_uji.php" >/dev/null || {
    printf '\nGagal mengisi data uji.\n'
    exit 2
}

# Nyalakan server PHP bawaan bila belum ada yang jalan di BASE.
# display_errors + E_ALL dipakai supaya warning/notice/deprecation apa pun
# ikut terlihat: kalau bocor, byte pertama PDF bukan "%PDF-" dan test gagal.
if ! curl -s -o /dev/null --max-time 3 "$BASE/"; then
    DB_NAME="$DB_UJI" LAPORAN_MAX_BARIS="$MAX_BARIS" \
        php -d display_errors=1 -d error_reporting=E_ALL \
        -S "127.0.0.1:$PORT" -t "$APP" > "$TMP/server.log" 2>&1 &
    SERVER_PID=$!
    for _ in $(seq 1 20); do
        sleep 0.5
        curl -s -o /dev/null --max-time 2 "$BASE/" && break
    done
fi

if ! curl -s -o /dev/null --max-time 5 "$BASE/"; then
    printf '\nServer tidak bisa dihubungi di %s. Log:\n' "$BASE"
    cat "$TMP/server.log" 2>/dev/null
    exit 2
fi

# =============================================================================
# 1. Autentikasi
# =============================================================================
judul "1. Autentikasi"

res=$(login admin@smknusantara.sch.id Uji12345 "$TMP/admin.jar")
cek "admin masuk -> dashboard admin" "$res" "302 $BASE/admin/dashboard.php"

res=$(login panitia@smknusantara.sch.id Uji12345 "$TMP/panitia.jar")
cek "panitia masuk -> dashboard panitia" "$res" "302 $BASE/panitia/dashboard.php"

res=$(login verifikator@smknusantara.sch.id Uji12345 "$TMP/verif.jar")
cek "verifikator masuk -> dashboard verifikator" "$res" "302 $BASE/verifikator/dashboard.php"

res=$(login siswa1@smknusantara.sch.id Uji12345 "$TMP/siswa.jar")
cek "siswa masuk -> dashboard siswa" "$res" "302 $BASE/siswa/dashboard.php"

res=$(login admin@smknusantara.sch.id password-salah "$TMP/salah.jar")
cek "password salah ditolak" "${res%% *}" "200"

# =============================================================================
# 1b. Konfigurasi aplikasi
# =============================================================================
judul "1b. Konfigurasi aplikasi (APP_BASE, url(), tahun ajaran)"

php "$ROOT/tools/app_base_test.php" > "$TMP/app_base.out" 2>&1
n_lulus=$(grep -c '^LULUS:' "$TMP/app_base.out")
n_gagal=$(grep -c '^GAGAL:' "$TMP/app_base.out")
LULUS=$((LULUS + n_lulus))
GAGAL=$((GAGAL + n_gagal))
if [ "$n_gagal" -gt 0 ]; then
    printf '  [GAGAL] %s\n' "konfigurasi APP_BASE"
    grep '^GAGAL:' "$TMP/app_base.out" | sed 's/^/          /'
else
    printf '  [LULUS] %s\n' "konfigurasi APP_BASE ($n_lulus skenario)"
fi

# =============================================================================
# 2. Hak akses halaman laporan
# =============================================================================
judul "2. Hak akses halaman laporan"

for role in admin panitia verif; do
    kode=$(curl -s -b "$TMP/$role.jar" -o /dev/null -w '%{http_code}' "$BASE/admin/laporan.php")
    cek "$role boleh buka /admin/laporan.php" "$kode" "200"
done

kode=$(curl -s -b "$TMP/siswa.jar" -o /dev/null -w '%{http_code}' "$BASE/admin/laporan.php")
cek "siswa ditolak di /admin/laporan.php" "$kode" "403"

kode=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/admin/laporan.php")
cek "tamu dialihkan ke login" "$kode" "302"

# =============================================================================
# 3. Endpoint PDF laporan
# =============================================================================
judul "3. Endpoint PDF laporan"

for role in admin panitia verif; do
    for nama in pendaftaran data-siswa statistik; do
        out="$TMP/$role-$nama"
        kode=$(unduh_pdf "$TMP/$role.jar" "/admin/laporan/$nama.pdf.php" "$out")
        cek "$role unduh $nama.pdf.php (HTTP)" "$kode" "200"
        cek "$role $nama.pdf.php diawali %PDF-" "$(pdf_ada "$out.pdf")" "ya"
        ctype=$(grep -i '^content-type:' "$out.headers" | tr -d '\r' | head -1)
        cek "$role $nama.pdf.jp punya Content-Type PDF" "$ctype" "Content-Type: application/pdf"
    done
done

kode=$(unduh_pdf "$TMP/siswa.jar" "/admin/laporan/pendaftaran.pdf.php" "$TMP/siswa-pdf")
cek "siswa ditolak mengunduh PDF laporan" "$kode" "403"

kode=$(unduh_pdf "$TMP/siswa.jar" "/admin/laporan/statistik.pdf.php" "$TMP/siswa-pdf2")
cek "siswa ditolak mengunduh rekapitulasi" "$kode" "403"

kode=$(unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php?mode=preview" "$TMP/preview")
cek "mode pratinjau memakai Content-Disposition inline" \
    "$(grep -i '^content-disposition:' "$TMP/preview.headers" | tr -d '\r' | head -1)" \
    "Content-Disposition: inline; filename=\"daftar-pendaftar-2026-2027.pdf\""

# Nama berkas saat diunduh harus sesuai jenis laporan.
for nama in pendaftaran data-siswa statistik; do
    case "$nama" in
        pendaftaran) judul_berkas="daftar-pendaftar-2026-2027.pdf" ;;
        data-siswa)  judul_berkas="data-siswa-2026-2027.pdf" ;;
        statistik)   judul_berkas="rekapitulasi-2026-2027.pdf" ;;
    esac
    out="$TMP/unduh-$nama"
    unduh_pdf "$TMP/admin.jar" "/admin/laporan/$nama.pdf.php" "$out" >/dev/null
    cek "nama berkas unduhan $nama" \
        "$(grep -i '^content-disposition:' "$out.headers" | tr -d '\r' | head -1)" \
        "Content-Disposition: attachment; filename=\"$judul_berkas\""
done

# Berkas PDF harus ditutup dengan marker %%EOF (tidak ada teks nyasar di akhir).
for nama in pendaftaran data-siswa statistik; do
    out="$TMP/utuh-$nama"
    unduh_pdf "$TMP/admin.jar" "/admin/laporan/$nama.pdf.php" "$out" >/dev/null
    cek "berkas $nama ditutup rapi (%%EOF)" "$(pdf_utuh "$out.pdf")" "ya"
done

# =============================================================================
# 4. Filter diteruskan ke PDF dan angka PDF = angka layar
# =============================================================================
judul "4. Filter dan konsistensi angka"

for s in "" "Menunggu" "Diterima" "Ditolak"; do
    if [ -z "$s" ]; then
        qs=""
        label="tanpa filter status"
    else
        qs="?status=$s"
        label="status=$s"
    fi

    html=$(curl -s -b "$TMP/admin.jar" "$BASE/admin/laporan.php$qs")
    di_html=$(printf '%s' "$html" | grep -o '[0-9]\+ data ditemukan' | head -1 | grep -o '^[0-9]\+')
    [ -z "$di_html" ] && di_html=0

    out="$TMP/filter${s:-x}"
    kode=$(unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php$qs" "$out")
    di_pdf=$(pdf_jumlah_baris "$out.pdf")

    cek "jumlah baris PDF = jumlah tabel HTML ($label)" "$di_pdf" "$di_html"
done

# Filter yang tidak dikenal harus diabaikan, bukan error.
kode=$(unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php?status=Bogus&jurusan=abc&q=%27" "$TMP/bogus")
cek "filter tidak dikenal tetap menghasilkan PDF" "$(pdf_ada "$TMP/bogus.pdf")" "ya"

# =============================================================================
# 5. Bukti pendaftaran siswa
# =============================================================================
judul "5. Bukti pendaftaran"

kode=$(unduh_pdf "$TMP/siswa.jar" "/siswa/bukti-pendaftaran.pdf.php" "$TMP/bukti1")
cek "siswa mengunduh bukti pendaftaran (HTTP)" "$kode" "200"
cek "bukti diawali %PDF-" "$(pdf_ada "$TMP/bukti1.pdf")" "ya"

teks1=$(php "$ROOT/tools/pdf_teks.php" "$TMP/bukti1.pdf" 2>/dev/null)
printf '%s' "$teks1" | grep -q 'PPDB-2026-0001' \
    && lulus "bukti memuat nomor pendaftaran sendiri" \
    || gagal "bukti memuat nomor pendaftaran sendiri"

# Kepemilikan: mencoba memakai id_siswa orang lain harus tetap bukti sendiri.
kode=$(unduh_pdf "$TMP/siswa.jar" "/siswa/bukti-pendaftaran.pdf.php?id_siswa=2&id_pendaftaran=2" "$TMP/bukti2")
teks2=$(php "$ROOT/tools/pdf_teks.php" "$TMP/bukti2.pdf" 2>/dev/null)
printf '%s' "$teks2" | grep -q 'PPDB-2026-0001' \
    && lulus "id_siswa di URL diabaikan — bukti tetap milik sendiri" \
    || gagal "id_siswa di URL diabaikan — bukti tetap milik sendiri"

printf '%s' "$teks2" | grep -q 'PPDB-2026-0002' \
    && gagal "bukti tidak membocorkan data siswa lain" "nomor pendaftaran siswa lain muncul" \
    || lulus "bukti tidak membocorkan data siswa lain"

kode=$(unduh_pdf "$TMP/admin.jar" "/siswa/bukti-pendaftaran.pdf.php" "$TMP/bukti3")
cek "petugas tidak bisa memakai endpoint bukti siswa" "$kode" "403"

# Siswa tanpa pendaftaran harus mendapat 404, bukan PDF.
rm -f "$TMP/kosong.jar"
token=$(curl -s -c "$TMP/kosong.jar" "$BASE/auth/login.php" \
    | grep -o 'csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
curl -s -b "$TMP/kosong.jar" -c "$TMP/kosong.jar" -o /dev/null -X POST \
    --data-urlencode "csrf_token=$token" \
    --data-urlencode "email=tanpapendaftaran@smknusantara.sch.id" \
    --data-urlencode "password=Uji12345" \
    "$BASE/auth/login.php"
kode=$(unduh_pdf "$TMP/kosong.jar" "/siswa/bukti-pendaftaran.pdf.php" "$TMP/kosong")
cek "siswa tanpa pendaftaran mendapat 404" "$kode" "404"

# =============================================================================
# 6. Pemeriksaan statis
# =============================================================================
judul "6. Pemeriksaan statis"

n=$(grep -rn "tugas_week_12-13" --include=*.php "$APP" | wc -l | tr -d ' ')
cek "tidak ada base path hardcoded" "$n" "0"

n=$(grep -rn "'/ppdb-smk/" --include=*.php "$APP" | wc -l | tr -d ' ')
cek "tidak ada '/ppdb-smk/' hardcoded" "$n" "0"

n=$(grep -rn "2026/2027" --include=*.php "$APP" | grep -v "config/app.php" | wc -l | tr -d ' ')
cek "tahun ajaran memakai konstanta" "$n" "0"

n=$(grep -rn "mysqli_" --include=*.php "$APP" | wc -l | tr -d ' ')
cek "konsisten memakai PDO, bukan mysqli" "$n" "0"

# Setiap berkas PHP harus diawali tag pembuka <?php. Tanpa itu, baris PHP
# pertama bocor ke HTML dan tampil sebagai teks mentah di halaman.
n=0
while IFS= read -r f; do
    [ "$(head -c 5 "$f" | tr -d '\r')" = "<?php" ] || {
        n=$((n+1)); printf '          tanpa tag pembuka <?php: %s\n' "$f"
    }
done < <(find "$APP" -name '*.php' -not -path "$APP/lib/*")
cek "semua berkas PHP diawali tag pembuka <?php" "$n" "0"

# Halaman HTML tidak boleh memuat kode PHP mentah (mis. "require_once").
n=0
for u in "/" "/auth/login.php" "/auth/register.php"; do
    n=$((n + $(curl -s "$BASE$u" | grep -c "require_once")))
done
cek "halaman HTML tidak memuat kode PHP mentah" "$n" "0"

n=$(grep -rln "includes/header.php\|includes/footer.php" \
        --include=*.pdf.php "$APP" | wc -l | tr -d ' ')
cek "skrip PDF tidak memuat header/footer HTML" "$n" "0"

[ -f "$APP/lib/fpdf/license.txt" ] && lulus "license.txt FPDF ada" || gagal "license.txt FPDF ada"

n=$(ls "$APP/lib/fpdf/font" 2>/dev/null | wc -l | tr -d ' ')
cek "14 font FPDF tersedia" "$n" "14"

n=0
while IFS= read -r f; do
    php -l "$f" >/dev/null 2>&1 || { n=$((n+1)); printf '          sintaks bermasalah: %s\n' "$f"; }
done < <(find "$APP" -name '*.php' -not -path "$APP/lib/*")
cek "semua berkas PHP lolos php -l" "$n" "0"

# =============================================================================
# 7. Pagination multi-halaman
# =============================================================================
judul "7. Pagination multi-halaman"

out="$TMP/panjang"
kode=$(unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php" "$out")
cek "PDF daftar pendaftar berhasil dibuat" "$(pdf_ada "$out.pdf")" "ya"

halaman=$(pdf_jumlah_halaman "$out.pdf")
[ -n "$halaman" ] && [ "$halaman" -gt 1 ] \
    && lulus "daftar pendaftar sprawling beberapa halaman ($halaman halaman)" \
    || gagal "daftar pendaftar sprawling beberapa halaman" "halaman=$halaman"

if pdf_periksa "$out.pdf" "No. Pendaftaran" "PJB" "Pembungkusan"; then
    lulus "struktur PDF daftar pendaftar rapi (header 1x per halaman, baris utuh)"
else
    gagal "struktur PDF daftar pendaftar rapi (header 1x per halaman, baris utuh)" \
        "$(tail -n 6 "$TMP/verify.out" | tr '\n' ' ')"
fi

out="$TMP/siswa-panjang"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/data-siswa.pdf.php" "$out" >/dev/null
if pdf_periksa "$out.pdf" "Nama Lengkap" "PJB" "Pembungkusan"; then
    lulus "struktur PDF data siswa rapi"
else
    gagal "struktur PDF data siswa rapi" "$(tail -n 6 "$TMP/verify.out" | tr '\n' ' ')"
fi

out="$TMP/rekap"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/statistik.pdf.php" "$out" >/dev/null
if pdf_periksa "$out.pdf" "Jurusan" "" ""; then
    lulus "struktur PDF rekapitulasi rapi"
else
    gagal "struktur PDF rekapitulasi rapi" "$(tail -n 6 "$TMP/verify.out" | tr '\n' ' ')"
fi

# Blok tanda tangan harus ada pada halaman terakhir rekapitulasi.
teks_rekap=$(php "$ROOT/tools/pdf_teks.php" "$out.pdf" 2>/dev/null)
printf '%s' "$teks_rekap" | grep -q 'Ketua Panitia PPDB' \
    && lulus "blok tanda tangan ada pada rekapitulasi" \
    || gagal "blok tanda tangan ada pada rekapitulasi"

# Bukti pendaftaran: satu halaman, ada tanda tangan, ada nomor pendaftaran.
out="$TMP/bukti-halaman"
unduh_pdf "$TMP/siswa.jar" "/siswa/bukti-pendaftaran.pdf.php" "$out" >/dev/null
cek "bukti pendaftaran hanya satu halaman" "$(pdf_jumlah_halaman "$out.pdf")" "1"
teks_bukti=$(php "$ROOT/tools/pdf_teks.php" "$out.pdf" 2>/dev/null)
printf '%s' "$teks_bukti" | grep -q 'Kepala SMK Nusantara' \
    && lulus "bukti pendaftaran memuat blok tanda tangan" \
    || gagal "bukti pendaftaran memuat blok tanda tangan"

# =============================================================================
# 7b. Geometri tata letak PDF
# =============================================================================
judul "7b. Geometri tata letak PDF"

# Uji mandiri: pemeriksa harus menolak tata letak yang sengaja rusak.
# Kode keluar ikut diperiksa: kalau skripnya crash, tidak boleh dianggap lulus.
if php "$ROOT/tools/pdf_geom_selftest.php" "$TMP/geom-selftest" > "$TMP/geom_selftest.out" 2>&1 \
    && ! grep -q '^GAGAL:' "$TMP/geom_selftest.out"; then
    lulus "pemeriksa geometri mendeteksi tata letak rusak"
else
    gagal "pemeriksa geometri mendeteksi tata letak rusak" \
        "$(tail -n 5 "$TMP/geom_selftest.out" | tr '\n' ' ')"
fi

# Tata letak PDF yang dihasilkan aplikasi harus rapi: teks tidak keluar area
# cetak, tidak meluber ke kolom sebelah, dan tidak bertumpuk.
for nama in pendaftaran data-siswa statistik; do
    out="$TMP/geom-$nama"
    unduh_pdf "$TMP/admin.jar" "/admin/laporan/$nama.pdf.php" "$out" >/dev/null
    if php "$ROOT/tools/pdf_geom.php" "$out.pdf" > "$TMP/geom.out" 2>&1; then
        lulus "geometri tata letak $nama rapi"
    else
        gagal "geometri tata letak $nama rapi" "$(tail -n 5 "$TMP/geom.out" | tr '\n' ' ')"
    fi
done

out="$TMP/geom-bukti"
unduh_pdf "$TMP/siswa.jar" "/siswa/bukti-pendaftaran.pdf.php" "$out" >/dev/null
if php "$ROOT/tools/pdf_geom.php" "$out.pdf" > "$TMP/geom.out" 2>&1; then
    lulus "geometri tata letak bukti pendaftaran rapi"
else
    gagal "geometri tata letak bukti pendaftaran rapi" "$(tail -n 5 "$TMP/geom.out" | tr '\n' ' ')"
fi

# Regresi baris pertama kosong: header tabel dulu tidak memulihkan warna
# teks, sehingga baris data pertama digambar putih di atas kertas putih dan
# tidak terlihat. Pemeriksa harus melaporkan adanya teks putih tanpa latar.
out="$TMP/geom-pendaftaran"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php" "$out" >/dev/null
if php "$ROOT/tools/pdf_geom.php" "$out.pdf" > "$TMP/geom.out" 2>&1 \
    && ! grep -qi 'putih' "$TMP/geom.out"; then
    lulus "baris data pertama PDF pendaftar terlihat (tidak ada teks putih tanpa latar)"
else
    gagal "baris data pertama PDF pendaftar terlihat" \
        "$(tail -n 5 "$TMP/geom.out" | tr '\n' ' ')"
fi

# Baris pertama PDF harus berisi data yang benar, bukan sekadar ada.
first_db=$("$MYSQL" -u root -N -B -e "
    SELECT p.no_pendaftaran
      FROM \`$DB_UJI\`.pendaftaran p
      JOIN \`$DB_UJI\`.siswa   s ON s.id_siswa   = p.id_siswa
      JOIN \`$DB_UJI\`.jurusan j ON j.id_jurusan = p.id_jurusan
     WHERE p.tahun_ajaran='2026/2027'
     ORDER BY j.kode_jurusan, p.no_pendaftaran
     LIMIT 1;" 2>/dev/null)
first_pdf=$(php "$ROOT/tools/pdf_teks.php" "$out.pdf" 2>/dev/null | grep -m1 '^PPDB-')
if [ -n "$first_db" ] && [ "$first_db" = "$first_pdf" ]; then
    lulus "baris pertama PDF pendaftar memuat data yang benar (no. $first_db)"
else
    gagal "baris pertama PDF pendaftar memuat data yang benar" "db='$first_db' pdf='$first_pdf'"
fi

# =============================================================================
# 8. Batas baris laporan
# =============================================================================
judul "8. Batas baris laporan"

batas=$(php "$ROOT/tools/batas_baris.php" 2>/dev/null | tr -d '[:space:]')
[ -n "$batas" ] || batas=5000

total=$("$MYSQL" -u root -N -B -e "SELECT COUNT(*) FROM \`$DB_UJI\`.pendaftaran WHERE tahun_ajaran='2026/2027';")
total=${total:-0}
if [ "$total" -gt "$batas" ]; then
    diharapkan="$batas"
else
    diharapkan="$total"
fi

html=$(curl -s -b "$TMP/admin.jar" "$BASE/admin/laporan.php")
di_html=$(printf '%s' "$html" | grep -o '[0-9]\+ data ditemukan' | head -1 | grep -o '^[0-9]\+')
[ -z "$di_html" ] && di_html=0
cek "jumlah baris pada layar mengikuti batas baris" "$di_html" "$diharapkan"

out="$TMP/batas"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php" "$out" >/dev/null
di_pdf=$(pdf_jumlah_baris "$out.pdf")
cek "jumlah baris pada PDF mengikuti batas baris" "$di_pdf" "$diharapkan"

if [ "$total" -gt "$batas" ]; then
    printf '%s' "$html" | grep -q 'dipangkas pada batas' \
        && lulus "layar memberi tahu daftar dipangkas oleh batas baris" \
        || gagal "layar memberi tahu daftar dipangkas oleh batas baris"

    teks_batas=$(php "$ROOT/tools/pdf_teks.php" "$out.pdf" 2>/dev/null)
    printf '%s' "$teks_batas" | grep -q 'dipangkas pada batas' \
        && lulus "PDF memberi tahu daftar dipangkas oleh batas baris" \
        || gagal "PDF memberi tahu daftar dipangkas oleh batas baris"
else
    printf '%s' "$html" | grep -q 'dipangkas pada batas' \
        && gagal "tidak ada pemberitahuan pemotongan saat data masih di bawah batas" \
        || lulus "tidak ada pemberitahuan pemotongan saat data masih di bawah batas"
fi

# =============================================================================
# 9. Konsistensi antar halaman dan antar laporan
# =============================================================================
judul "9. Konsistensi antar halaman dan antar laporan"

# Helper: jumlah baris pada tabel pratinjau di halaman laporan.
jumlah_html() {
    printf '%s' "$1" | grep -o '[0-9]\+ data ditemukan' | head -1 | grep -o '^[0-9]\+'
}

# --- Filter jurusan: PDF = HTML ---------------------------------------------
jurusan_uji=$("$MYSQL" -u root -N -B -e "SELECT id_jurusan FROM \`$DB_UJI\`.jurusan ORDER BY id_jurusan LIMIT 1;")
jurusan_uji=${jurusan_uji:-1}
html=$(curl -s -b "$TMP/admin.jar" "$BASE/admin/laporan.php?jurusan=$jurusan_uji")
out="$TMP/jurusan"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php?jurusan=$jurusan_uji" "$out" >/dev/null
cek "filter jurusan: jumlah baris PDF = HTML" \
    "$(pdf_jumlah_baris "$out.pdf")" "$(jumlah_html "$html")"

# --- Filter yang tidak menghasilkan data -----------------------------------
html=$(curl -s -b "$TMP/admin.jar" "$BASE/admin/laporan.php?q=ZzzTidakAdaDatanya")
cek "filter tanpa hasil: HTML melaporkan 0 data" "$(jumlah_html "$html")" "0"

out="$TMP/kosong"
kode=$(unduh_pdf "$TMP/admin.jar" "/admin/laporan/pendaftaran.pdf.php?q=ZzzTidakAdaDatanya" "$out")
cek "filter tanpa hasil: PDF tetap dibuat" "$kode" "200"
cek "filter tanpa hasil: PDF diawali %PDF-" "$(pdf_ada "$out.pdf")" "ya"
teks_kosong=$(php "$ROOT/tools/pdf_teks.php" "$out.pdf" 2>/dev/null)
printf '%s' "$teks_kosong" | grep -q 'Tidak ada data pendaftaran' \
    && lulus "filter tanpa hasil: PDF menjelaskan datanya kosong" \
    || gagal "filter tanpa hasil: PDF menjelaskan datanya kosong"

out="$TMP/kosong-siswa"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/data-siswa.pdf.php?q=ZzzTidakAdaDatanya" "$out" >/dev/null
teks_kosong=$(php "$ROOT/tools/pdf_teks.php" "$out.pdf" 2>/dev/null)
printf '%s' "$teks_kosong" | grep -q 'Tidak ada data siswa' \
    && lulus "filter tanpa hasil: PDF data siswa menjelaskan datanya kosong" \
    || gagal "filter tanpa hasil: PDF data siswa menjelaskan datanya kosong"

# --- Data Siswa: PDF = halaman admin/siswa.php ------------------------------
html=$(curl -s -b "$TMP/admin.jar" "$BASE/admin/siswa.php?q=Uji")
out="$TMP/data-siswa-konsisten"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/data-siswa.pdf.php?q=Uji" "$out" >/dev/null
cek "Data Siswa: jumlah baris PDF = halaman data siswa" \
    "$(pdf_jumlah_nisn "$out.pdf")" "$(jumlah_html "$html")"

# --- Rekapitulasi: PDF = kartu statistik di halaman laporan -----------------
html=$(curl -s -b "$TMP/admin.jar" "$BASE/admin/laporan.php")
total_html=$(printf '%s' "$html" | grep -B1 'Total Pendaftar' | grep -o 'stat-num">[0-9]\+' | head -1 | grep -o '[0-9]\+')
out="$TMP/rekap-konsisten"
unduh_pdf "$TMP/admin.jar" "/admin/laporan/statistik.pdf.php" "$out" >/dev/null
cek "Rekapitulasi: total PDF = kartu statistik di layar" \
    "$(pdf_baris_nilai "$out.pdf" 'Total pendaftar')" "${total_html:-0}"

# --- Bukti pendaftaran: isi benar dan tidak membocorkan data orang lain ------
teks_bukti=$(php "$ROOT/tools/pdf_teks.php" "$TMP/bukti1.pdf" 2>/dev/null)
printf '%s' "$teks_bukti" | grep -q '3216548701' \
    && lulus "bukti memuat NISN sendiri" \
    || gagal "bukti memuat NISN sendiri"

printf '%s' "$teks_bukti" | grep -q '3216548702' \
    && gagal "bukti tidak membocorkan NISN siswa lain" "NISN siswa lain muncul di bukti" \
    || lulus "bukti tidak membocorkan NISN siswa lain"

out="$TMP/bukti-pratinjau"
kode=$(unduh_pdf "$TMP/siswa.jar" "/siswa/bukti-pendaftaran.pdf.php?mode=preview" "$out")
cek "bukti pendaftaran mode pratinjau (HTTP)" "$kode" "200"
cek "bukti pratinjau memakai Content-Disposition inline" \
    "$(grep -i '^content-disposition:' "$out.headers" | tr -d '\r' | head -1)" \
    "Content-Disposition: inline; filename=\"bukti-pendaftaran-PPDB-2026-0001.pdf\""

# =============================================================================
# Ringkasan
# =============================================================================
printf '\n=============================================\n'
printf 'Lulus : %d\n' "$LULUS"
printf 'Gagal : %d\n' "$GAGAL"
printf '=============================================\n'

[ "$GAGAL" -eq 0 ] || exit 1
exit 0
