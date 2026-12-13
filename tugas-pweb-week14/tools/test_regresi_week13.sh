#!/usr/bin/env bash
# =============================================================================
# Pengujian regresi — fitur Week 13 pada aplikasi Week 14
#
# Week 14 menambah laporan PDF dan bukti pendaftaran tanpa mengubah modul
# Week 13 (login 4 role, RBAC, CRUD manajemen pengguna, unggah pas foto).
# Skrip ini menjalankan ulang skenario Week 13 terhadap aplikasi Week 14
# untuk memastikan tidak ada regresi.
#
# Cara pakai:
#   bash tools/test_regresi_week13.sh
#
# Variabel lingkungan:
#   BASE_URL   alamat server uji (default http://127.0.0.1:8766)
#   MYSQL      path ke executable mysql/mariadb
#   DB_UJI     nama database uji (default db_ppdb_smk_test)
#
# Database uji dibuat ulang oleh skrip ini. Database produksi
# `db_ppdb_smk` tidak pernah disentuh.
# =============================================================================

set -uo pipefail

BASE="${BASE_URL:-http://127.0.0.1:8766}"
PORT="${BASE##*:}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
APP="$ROOT/ppdb-smk"
TMP="$(mktemp -d)"
DB_UJI="${DB_UJI:-db_ppdb_smk_test}"
MYSQL="${MYSQL:-}"
SERVER_PID=""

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

lulus() { LULUS=$((LULUS+1)); printf '  [LULUS] %s\n' "$1"; }
gagal() { GAGAL=$((GAGAL+1)); printf '  [GAGAL] %s\n' "$1"; [ -n "${2:-}" ] && printf '          %s\n' "$2"; }
judul() { printf '\n=== %s ===\n' "$1"; }

sql() { "$MYSQL" -u root -N -B -e "USE \`$DB_UJI\`; $1" 2>/dev/null; }

csrf() {
    curl -s -b "$2" -c "$2" "$BASE$1" \
        | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//; s/"$//'
}

# login <email> <sandi> <jar> -> "<kode>|<redirect>"
login() {
    rm -f "$3"
    local t
    t=$(csrf "/auth/login.php" "$3")
    curl -s -b "$3" -c "$3" -o /dev/null -w '%{http_code}|%{redirect_url}' \
        --data-urlencode "csrf_token=$t" \
        --data-urlencode "email=$1" \
        --data-urlencode "password=$2" \
        "$BASE/auth/login.php"
}

post() {
    local path="$1" jar="$2" form="$3"; shift 3
    local t args=() kv
    t=$(csrf "$form" "$jar")
    for kv in "$@"; do args+=(--data-urlencode "$kv"); done
    curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}|%{redirect_url}' \
        --data-urlencode "csrf_token=$t" "${args[@]}" "$BASE$path"
}

body()  { curl -s -b "$2" "$BASE$1"; }
code()  { curl -s -b "$2" -o /dev/null -w '%{http_code}' "$BASE$1"; }
loc()   { curl -s -b "$2" -o /dev/null -w '%{redirect_url}' "$BASE$1"; }
ada()   { case "$1" in *"$2"*) return 0;; *) return 1;; esac; }

U_ADMIN="admin@smknusantara.sch.id"
U_PANITIA="panitia@smknusantara.sch.id"
U_VERIF="verifikator@smknusantara.sch.id"
U_SISWA="siswa.regresi@example.com"
P_SISWA="SiswaRegresi1"

J_ADMIN="$TMP/admin.jar"
J_PANITIA="$TMP/panitia.jar"
J_VERIF="$TMP/verif.jar"
J_SISWA="$TMP/siswa.jar"
J_NOACC="$TMP/noacc.jar"

printf 'PPDB SMK Nusantara — pengujian regresi Week 13\n'
printf 'Aplikasi : %s\n' "$APP"
printf 'Server   : %s\n' "$BASE"
printf 'Database : %s\n' "$DB_UJI"

# --- Persiapan ---------------------------------------------------------------
if [ -z "$MYSQL" ]; then
    if command -v mysql >/dev/null 2>&1; then
        MYSQL="mysql"
    else
        for kandidat in \
            "/c/xampp/mysql/bin/mysql.exe" \
            "/c/laragon/bin/mysql/mysql-*/bin/mysql.exe" \
            "/c/wamp64/bin/mysql/mysql-*/bin/mysql.exe"
        do
            if [ -x "$kandidat" ]; then
                MYSQL="$kandidat"
                break
            fi
        done
    fi
fi

if [ -z "$MYSQL" ] || { ! command -v "$MYSQL" >/dev/null 2>&1 && [ ! -x "$MYSQL" ]; }; then
    printf '\nMySQL/MariaDB tidak ditemukan. Set MYSQL=<path mysql> lalu jalankan ulang.\n'
    exit 2
fi

DB_UJI="$DB_UJI" "$MYSQL" -u root < "$ROOT/tools/db_uji.sql" >/dev/null 2>&1
DB_UJI="$DB_UJI" php "$ROOT/tools/seed_uji.php" >/dev/null || {
    printf '\nGagal mengisi data uji.\n'
    exit 2
}

if ! curl -s -o /dev/null --max-time 3 "$BASE/"; then
    DB_NAME="$DB_UJI" php -S "127.0.0.1:$PORT" -t "$APP" > "$TMP/server.log" 2>&1 &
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

# Akun siswa uji dibuat lewat form pendaftaran publik.
sql "DELETE FROM users WHERE email='$U_SISWA';"
rm -f "$TMP/pub.jar"
post "/auth/register.php" "$TMP/pub.jar" "/auth/register.php" \
    "nama=Siswa Regresi" "email=$U_SISWA" \
    "password=$P_SISWA" "password2=$P_SISWA" >/dev/null

# =============================================================================
judul "Skenario 1-4: Login tiap role masuk ke dashboard masing-masing"
# =============================================================================
r=$(login "$U_ADMIN" "Uji12345" "$J_ADMIN")
if [ "${r%%|*}" = "302" ] && ada "${r##*|}" "/admin/dashboard.php"; then
    lulus "1. Login Admin -> Dashboard Admin"
else
    gagal "1. Login Admin" "hasil=$r"
fi

r=$(login "$U_PANITIA" "Uji12345" "$J_PANITIA")
if [ "${r%%|*}" = "302" ] && ada "${r##*|}" "/panitia/dashboard.php"; then
    lulus "2. Login Panitia -> Dashboard Panitia"
else
    gagal "2. Login Panitia" "hasil=$r"
fi

r=$(login "$U_VERIF" "Uji12345" "$J_VERIF")
if [ "${r%%|*}" = "302" ] && ada "${r##*|}" "/verifikator/dashboard.php"; then
    lulus "3. Login Verifikator -> Dashboard Verifikator"
else
    gagal "3. Login Verifikator" "hasil=$r"
fi

r=$(login "$U_SISWA" "$P_SISWA" "$J_SISWA")
if [ "${r%%|*}" = "302" ] && ada "${r##*|}" "/siswa/dashboard.php"; then
    lulus "4. Login Siswa -> Dashboard Siswa"
else
    gagal "4. Login Siswa" "hasil=$r"
fi

# =============================================================================
judul "Skenario 5-6: Password salah dan akses tanpa login"
# =============================================================================
rm -f "$J_NOACC"
t=$(csrf "/auth/login.php" "$J_NOACC")
out=$(curl -s -b "$J_NOACC" -c "$J_NOACC" \
    --data-urlencode "csrf_token=$t" \
    --data-urlencode "email=$U_ADMIN" \
    --data-urlencode "password=passwordsalah" \
    "$BASE/auth/login.php")
if ada "$out" "Email atau password salah"; then
    lulus "5. Login dengan password salah ditolak"
else
    gagal "5. Login password salah" "pesan penolakan tidak muncul"
fi

c=$(code "/admin/dashboard.php" "$J_NOACC")
l=$(loc "/admin/dashboard.php" "$J_NOACC")
if [ "$c" = "302" ] && ada "$l" "auth/login.php"; then
    lulus "6. Halaman tanpa login dialihkan ke login"
else
    gagal "6. Akses tanpa login" "code=$c redirect=$l"
fi

# =============================================================================
judul "Skenario 7-9: Akses silang antar role ditolak"
# =============================================================================
c=$(code "/admin/dashboard.php" "$J_SISWA")
if [ "$c" = "403" ]; then lulus "7. Siswa membuka halaman admin -> 403"; else gagal "7. Siswa -> halaman admin" "code=$c (harus 403)"; fi

c=$(code "/admin/users/index.php" "$J_PANITIA")
if [ "$c" = "403" ]; then lulus "8. Panitia membuka manajemen pengguna -> 403"; else gagal "8. Panitia -> manajemen pengguna" "code=$c (harus 403)"; fi

c=$(code "/admin/users/index.php" "$J_VERIF")
if [ "$c" = "403" ]; then lulus "9. Verifikator membuka manajemen pengguna -> 403"; else gagal "9. Verifikator -> manajemen pengguna" "code=$c (harus 403)"; fi

# =============================================================================
judul "Skenario 10: Admin menambah pengguna"
# =============================================================================
EMAIL_UJI="uji.regresi@example.com"
sql "DELETE FROM users WHERE email='$EMAIL_UJI';"
post "/admin/users/tambah.php" "$J_ADMIN" "/admin/users/tambah.php" \
     "nama=Zulfikar Uji" "email=$EMAIL_UJI" "password=UjiPass123" "password2=UjiPass123" "role=panitia" >/dev/null
id_uji=$(sql "SELECT id_user FROM users WHERE email='$EMAIL_UJI';")
hash_uji=$(sql "SELECT password FROM users WHERE email='$EMAIL_UJI';")
if [ -n "$id_uji" ] && ada "$hash_uji" '$2y$'; then
    lulus "10. Admin menambah pengguna (id=$id_uji, password ter-hash)"
else
    gagal "10. Admin menambah pengguna" "id='$id_uji'"
fi

post "/admin/users/tambah.php" "$J_ADMIN" "/admin/users/tambah.php" \
     "nama=Duplikat" "email=$U_ADMIN" "password=UjiPass123" "password2=UjiPass123" "role=admin" >/dev/null
n_dup=$(sql "SELECT COUNT(*) FROM users WHERE email='$U_ADMIN';")
if [ "$n_dup" = "1" ]; then
    lulus "10b. Email duplikat ditolak (tidak ada akun ganda)"
else
    gagal "10b. Email duplikat" "jumlah akun=$n_dup"
fi

# =============================================================================
judul "Skenario 11-12: Admin mengedit dan menghapus pengguna"
# =============================================================================
# Tautan Detail dan Edit pada daftar pengguna harus membawa id_user. Tanpa
# id_user, halaman tujuan tidak tahu pengguna mana yang dimaksud.
#
# Catatan: pencarian memakai here-string (<<<), bukan pipe. Isi daftar
# pengguna bisa berukuran ratusan KB; kalau dialirkan lewat pipe, grep -q
# menutup pipe lebih dulu dan printf menerima SIGPIPE. Dengan pipefail aktif
# itu membuat pipeline dianggap gagal walau tautannya sebenarnya benar.
daftar=$(body "/admin/users/index.php" "$J_ADMIN")
if grep -q 'users/detail\.php?id=[0-9]' <<< "$daftar" \
   && grep -q 'users/edit\.php?id=[0-9]' <<< "$daftar"; then
    lulus "11a. Tautan Detail dan Edit pada daftar pengguna membawa id_user"
else
    gagal "11a. Tautan Detail/Edit pada daftar pengguna" "tautan tanpa id_user tidak ditemukan"
fi

# Tautan untuk pengguna uji harus memakai id_user yang benar, dan kedua
# halaman tujuan harus terbuka dengan data yang cocok dengan id tersebut.
if grep -q "users/detail\.php?id=$id_uji" <<< "$daftar" \
   && grep -q "users/edit\.php?id=$id_uji" <<< "$daftar"; then
    lulus "11b. Tautan Detail/Edit pengguna uji memakai id_user yang benar (id=$id_uji)"
else
    gagal "11b. Tautan Detail/Edit pengguna uji" "id=$id_uji tidak ada di daftar"
fi

c=$(code "/admin/users/detail.php?id=$id_uji" "$J_ADMIN")
isi=$(body "/admin/users/detail.php?id=$id_uji" "$J_ADMIN")
if [ "$c" = "200" ] && ada "$isi" "$EMAIL_UJI" && ada "$isi" "Zulfikar Uji"; then
    lulus "11c. Halaman Detail pengguna terbuka dan datanya cocok dengan id"
else
    gagal "11c. Halaman Detail pengguna" "code=$c email uji tidak tampil di halaman"
fi

c=$(code "/admin/users/edit.php?id=$id_uji" "$J_ADMIN")
isi=$(body "/admin/users/edit.php?id=$id_uji" "$J_ADMIN")
if [ "$c" = "200" ] && ada "$isi" "$EMAIL_UJI"; then
    lulus "11d. Halaman Edit pengguna terbuka dan datanya cocok dengan id"
else
    gagal "11d. Halaman Edit pengguna" "code=$c email uji tidak tampil di halaman"
fi

# Kontrol negatif: tanpa id_user yang valid, halaman memang harus menolak.
isi=$(body "/admin/users/detail.php" "$J_ADMIN")
isi2=$(body "/admin/users/detail.php?id=999999" "$J_ADMIN")
if ada "$isi" "Pengguna tidak ditemukan" && ada "$isi2" "Pengguna tidak ditemukan"; then
    lulus "11e. Detail tanpa id / id tak dikenal ditolak (kontrol negatif)"
else
    gagal "11e. Kontrol negatif Detail" "pesan 'Pengguna tidak ditemukan' tidak muncul"
fi

post "/admin/users/edit.php" "$J_ADMIN" "/admin/users/edit.php?id=$id_uji" \
     "id_user=$id_uji" "nama=Zulfikar Uji Edit" "email=$EMAIL_UJI" "role=verifikator" "password=" >/dev/null
nama_uji=$(sql "SELECT nama FROM users WHERE id_user=$id_uji;")
role_uji=$(sql "SELECT role FROM users WHERE id_user=$id_uji;")
if ada "$nama_uji" "Uji Edit" && [ "$role_uji" = "verifikator" ]; then
    lulus "11. Admin mengedit pengguna (nama dan role berubah, password lama tetap)"
else
    gagal "11. Admin mengedit pengguna" "nama='$nama_uji' role='$role_uji'"
fi

post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_uji" >/dev/null
sisa=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_uji;")
if [ "$sisa" = "0" ]; then
    lulus "12. Admin menghapus akun tanpa relasi -> terhapus"
else
    gagal "12. Hapus akun aman" "masih ada=$sisa"
fi

id_relasi=$(sql "SELECT u.id_user FROM users u JOIN siswa s ON s.id_user=u.id_user LIMIT 1;")
if [ -n "$id_relasi" ]; then
    post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_relasi" >/dev/null
    masih=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_relasi;")
    pesan=$(body "/admin/users/index.php" "$J_ADMIN")
    if [ "$masih" = "1" ] && ada "$pesan" "data pendaftaran"; then
        lulus "12b. Akun siswa ber-relasi tidak dihapus permanen (history aman)"
    else
        gagal "12b. Hapus akun ber-relasi" "akun masih=$masih pesan penolakan tidak ditemukan"
    fi
else
    printf '  [LEWAT] 12b. tidak ada akun siswa ber-relasi di database uji\n'
fi

# =============================================================================
judul "Skenario 13-14: Perlindungan akun sendiri dan admin terakhir"
# =============================================================================
id_admin=$(sql "SELECT id_user FROM users WHERE email='$U_ADMIN';")
post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_admin" >/dev/null
masih=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_admin;")
pesan=$(body "/admin/users/index.php" "$J_ADMIN")
if [ "$masih" = "1" ] && ada "$pesan" "sedang Anda gunakan"; then
    lulus "13. Admin menghapus akun sendiri -> ditolak"
else
    gagal "13. Hapus diri sendiri" "akun masih=$masih pesan='$pesan'"
fi

post "/admin/users/status.php" "$J_ADMIN" "/admin/users/index.php" \
    "id_user=$id_admin" "status=nonaktif" >/dev/null
st=$(sql "SELECT status FROM users WHERE id_user=$id_admin;")
pesan=$(body "/admin/users/index.php" "$J_ADMIN")
if [ "$st" = "aktif" ] && ada "$pesan" "tidak dapat dinonaktifkan"; then
    lulus "14. Admin aktif terakhir tidak boleh dinonaktifkan"
else
    gagal "14. Admin terakhir dinonaktifkan" "status=$st"
fi

# =============================================================================
judul "Skenario 15-16: Pencarian dan filter pengguna"
# =============================================================================
sql "DELETE FROM users WHERE email='$EMAIL_UJI';"
post "/admin/users/tambah.php" "$J_ADMIN" "/admin/users/tambah.php" \
     "nama=Bagas Pencarian" "email=$EMAIL_UJI" "password=UjiPass123" "password2=UjiPass123" "role=siswa" >/dev/null
out=$(body "/admin/users/index.php?q=Bagas+Pencarian" "$J_ADMIN")
if ada "$out" "Bagas Pencarian"; then
    lulus "15. Admin mencari pengguna (nama) -> data ditemukan"
else
    gagal "15. Pencarian pengguna" "data tidak muncul di hasil pencarian"
fi

out=$(body "/admin/users/index.php?role=panitia" "$J_ADMIN")
if ada "$out" "Panitia PPDB" && ! ada "$out" "Bagas Pencarian"; then
    lulus "16. Admin memfilter berdasarkan role -> hanya role terpilih"
else
    gagal "16. Filter role" "hasil tidak sesuai role"
fi

# =============================================================================
judul "Skenario 17: Siswa tidak bisa melihat data siswa lain"
# =============================================================================
c=$(code "/admin/siswa.php" "$J_SISWA")
if [ "$c" = "403" ]; then
    lulus "17a. Siswa membuka daftar siswa admin -> 403"
else
    gagal "17a. Siswa -> daftar siswa" "code=$c (harus 403)"
fi

id_berkas=$(sql "SELECT id_berkas FROM berkas WHERE jenis_berkas='Foto' LIMIT 1;")
if [ -n "$id_berkas" ]; then
    c=$(code "/siswa/lihat-foto.php?id=$id_berkas" "$J_SISWA")
    if [ "$c" = "404" ]; then
        lulus "17b. Siswa membuka foto siswa lain -> 404 (akses ditolak)"
    else
        gagal "17b. Akses foto milik siswa lain" "code=$c (harus 404)"
    fi

    # Pemilik berkas foto (siswa pertama pada data uji) tetap boleh melihatnya.
    printf '\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xDB\x00C\x00' \
        > "$APP/uploads/foto/uji-foto-siswa-1.jpg"
    J_PEMILIK="$TMP/pemilik.jar"
    login "siswa1@smknusantara.sch.id" "Uji12345" "$J_PEMILIK" >/dev/null
    c=$(code "/siswa/lihat-foto.php?id=$id_berkas" "$J_PEMILIK")
    if [ "$c" = "200" ]; then
        lulus "17c. Pemilik berkas foto tetap bisa melihat fotonya"
    else
        gagal "17c. Akses foto pemilik" "code=$c (harus 200)"
    fi
    rm -f "$APP/uploads/foto/uji-foto-siswa-1.jpg"
else
    printf '  [LEWAT] 17b. tidak ada berkas foto di database uji\n'
fi

# =============================================================================
judul "Skenario 18: Logout mengakhiri session"
# =============================================================================
c=$(curl -s -b "$J_SISWA" -c "$J_SISWA" -o /dev/null -w '%{http_code}' "$BASE/auth/logout.php")
c2=$(code "/siswa/dashboard.php" "$J_SISWA")
l2=$(loc "/siswa/dashboard.php" "$J_SISWA")
if [ "$c" = "302" ] && [ "$c2" = "302" ] && ada "$l2" "auth/login.php"; then
    lulus "18. Logout -> session berakhir, halaman internal kembali ke login"
else
    gagal "18. Logout" "logout=$c akses-setelah=$c2 redirect=$l2"
fi

# =============================================================================
judul "Tambahan: akun nonaktif dan pendaftaran publik"
# =============================================================================
sql "UPDATE users SET status='nonaktif' WHERE email='$EMAIL_UJI';"
rm -f "$TMP/nonaktif.jar"
t=$(csrf "/auth/login.php" "$TMP/nonaktif.jar")
out=$(curl -s -b "$TMP/nonaktif.jar" -c "$TMP/nonaktif.jar" \
    --data-urlencode "csrf_token=$t" \
    --data-urlencode "email=$EMAIL_UJI" \
    --data-urlencode "password=UjiPass123" \
    "$BASE/auth/login.php")
if ada "$out" "dinonaktifkan"; then
    lulus "T1. Akun nonaktif ditolak saat login"
else
    gagal "T1. Login akun nonaktif" "pesan penolakan tidak muncul"
fi

sql "DELETE FROM users WHERE email='siswa.publik@example.com';"
post "/auth/register.php" "$TMP/pub.jar" "/auth/register.php" \
     "nama=Siswa Publik" "email=siswa.publik@example.com" \
     "password=PassSiswa1" "password2=PassSiswa1" "role=admin" >/dev/null
role_pub=$(sql "SELECT role FROM users WHERE email='siswa.publik@example.com';")
if [ "$role_pub" = "siswa" ]; then
    lulus "T2. Role hasil pendaftaran publik dipaksa menjadi siswa"
else
    gagal "T2. Privilege escalation saat daftar" "role=$role_pub"
fi

sql "DELETE FROM users WHERE email='siswa.publik@example.com';"
sql "DELETE FROM users WHERE email='$EMAIL_UJI';"
sql "DELETE FROM users WHERE email='$U_SISWA';"

printf '\n=============================================\n'
printf 'Lulus : %d\n' "$LULUS"
printf 'Gagal : %d\n' "$GAGAL"
printf '=============================================\n'

[ "$GAGAL" -eq 0 ] || exit 1
exit 0
