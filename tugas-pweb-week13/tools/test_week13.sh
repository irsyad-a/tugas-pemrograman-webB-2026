#!/usr/bin/env bash
# ============================================================
# tools/test_week13.sh
# Pengujian otomatis 18 skenario penugasan Week 13
# (Multi-User Login, RBAC, CRUD Manajemen Pengguna).
#
# Prasyarat:
#   1. MariaDB/MySQL (XAMPP) aktif, database db_ppdb_smk sudah ada
#      dan migration db_migration_week13.sql sudah dijalankan.
#   2. PHP built-in server aktif dengan document root folder week13:
#        cd tugas-pweb-week13 && php -S 127.0.0.1:8080 -t .
#
# Jalankan:
#        bash tools/test_week13.sh
# ============================================================

BASE="${BASE:-http://127.0.0.1:8080/ppdb-smk}"
MYSQL="${MYSQL:-/c/xampp/mysql/bin/mysql.exe}"
TMP="${TMP:-/tmp/wk13/test}"
mkdir -p "$TMP"

PASS=0
FAIL=0
GREEN='\033[0;32m'; RED='\033[0;31m'; YELLOW='\033[0;33m'; BOLD='\033[1m'; NC='\033[0m'

ok()   { PASS=$((PASS+1)); printf "  ${GREEN}[PASS]${NC} %s\n" "$1"; }
bad()  { FAIL=$((FAIL+1)); printf "  ${RED}[FAIL]${NC} %s\n         %s\n" "$1" "$2"; }
sec()  { printf "\n${BOLD}${YELLOW}%s${NC}\n" "$1"; }
note() { printf "  ${YELLOW}->${NC} %s\n" "$1"; }

# ---------- helper ----------
sql()  { "$MYSQL" -u root -N -B -e "USE db_ppdb_smk; $1" 2>/dev/null; }
body() { curl -s -b "$2" "$BASE$1"; }
code() { curl -s -b "$2" -o /dev/null -w '%{http_code}' "$BASE$1"; }
loc()  { curl -s -b "$2" -o /dev/null -w '%{redirect_url}' "$BASE$1"; }

# Ambil token CSRF dari halaman berformulir.
csrf() {
  curl -s -b "$2" -c "$2" "$BASE$1" \
    | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//; s/"$//'
}

# Login: mengembalikan "kode|redirect"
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

# POST ke $1 dengan token dari halaman form $3; sisa argumen = data form.
post() {
  local path="$1" jar="$2" form="$3"; shift 3
  local t args=() kv
  t=$(csrf "$form" "$jar")
  for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}|%{redirect_url}' \
    --data-urlencode "csrf_token=$t" "${args[@]}" "$BASE$path"
}

contains() { case "$1" in *"$2"*) return 0;; *) return 1;; esac; }

J_ADMIN="$TMP/admin.jar"
J_PANITIA="$TMP/panitia.jar"
J_VERIF="$TMP/verifikator.jar"
J_SISWA="$TMP/siswa.jar"
J_ADMIN2="$TMP/admin2.jar"
J_NOACC="$TMP/noacc.jar"

U_ADMIN="admin@smknusantara.sch.id"
U_PANITIA="panitia@smknusantara.sch.id"
U_VERIF="verifikator@smknusantara.sch.id"
U_SISWA="siswa.week13@example.com"
P_ADMIN="admin123"
P_PANITIA="Panitia123"
P_VERIF="Verifikator123"
P_SISWA="SiswaWeek13"

# ---------- Persiapan ----------
# Akun siswa uji dibuat lewat form pendaftaran publik (password diketahui).
sql "DELETE FROM users WHERE email='$U_SISWA';"
rm -f "$TMP/pub.jar"
post "/auth/register.php" "$TMP/pub.jar" "/auth/register.php" \
  "nama=Siswa Uji Week13" "email=$U_SISWA" \
  "password=$P_SISWA" "password2=$P_SISWA" >/dev/null

# Body hasil POST login (dipakai untuk memeriksa pesan penolakan).
loginbody() {
  rm -f "$3"
  local t
  t=$(csrf "/auth/login.php" "$3")
  curl -s -b "$3" -c "$3" \
    --data-urlencode "csrf_token=$t" \
    --data-urlencode "email=$1" \
    --data-urlencode "password=$2" \
    "$BASE/auth/login.php"
}

# Halaman yang memuat flash message terakhir.
flash() { body "/admin/users/index.php" "$1"; }

printf "${BOLD}Pengujian Week 13 - Multi-User Login, RBAC & CRUD Manajemen Pengguna${NC}\n"
printf "Target: %s\n" "$BASE"
# ============================================================
sec "Skenario 1-4: Login tiap role masuk ke dashboard masing-masing"
# ============================================================
r=$(login "$U_ADMIN" "$P_ADMIN" "$J_ADMIN"); code=${r%%|*}; red=${r##*|}
if [ "$code" = "302" ] && contains "$red" "/admin/dashboard.php"; then
  ok "1. Login Admin -> Dashboard Admin"
else
  bad "1. Login Admin" "code=$code redirect=$red"
fi

r=$(login "$U_PANITIA" "$P_PANITIA" "$J_PANITIA"); code=${r%%|*}; red=${r##*|}
if [ "$code" = "302" ] && contains "$red" "/panitia/dashboard.php"; then
  ok "2. Login Panitia -> Dashboard Panitia"
else
  bad "2. Login Panitia" "code=$code redirect=$red"
fi

r=$(login "$U_VERIF" "$P_VERIF" "$J_VERIF"); code=${r%%|*}; red=${r##*|}
if [ "$code" = "302" ] && contains "$red" "/verifikator/dashboard.php"; then
  ok "3. Login Verifikator -> Dashboard Verifikator"
else
  bad "3. Login Verifikator" "code=$code redirect=$red"
fi

r=$(login "$U_SISWA" "$P_SISWA" "$J_SISWA"); code=${r%%|*}; red=${r##*|}
if [ "$code" = "302" ] && contains "$red" "/siswa/dashboard.php"; then
  ok "4. Login Siswa -> Dashboard Siswa"
else
  bad "4. Login Siswa" "code=$code redirect=$red"
fi

# ============================================================
sec "Skenario 5-6: Password salah dan akses tanpa login"
# ============================================================
rm -f "$J_NOACC"
t=$(csrf "/auth/login.php" "$J_NOACC")
out=$(curl -s -b "$J_NOACC" -c "$J_NOACC" \
  --data-urlencode "csrf_token=$t" \
  --data-urlencode "email=$U_ADMIN" \
  --data-urlencode "password=passwordsalah" \
  "$BASE/auth/login.php")
if contains "$out" "Email atau password salah"; then
  ok "5. Login dengan password salah ditolak"
else
  bad "5. Login password salah" "pesan error tidak muncul"
fi

c=$(code "/admin/dashboard.php" "$J_NOACC")
l=$(loc "/admin/dashboard.php" "$J_NOACC")
if [ "$c" = "302" ] && contains "$l" "auth/login.php"; then
  ok "6. Halaman tanpa login dialihkan ke login"
else
  bad "6. Akses tanpa login" "code=$c redirect=$l"
fi

# ============================================================
sec "Skenario 7-9: Akses silang antar role ditolak"
# ============================================================
c=$(code "/admin/dashboard.php" "$J_SISWA")
if [ "$c" = "403" ]; then ok "7. Siswa membuka halaman admin -> 403"; else bad "7. Siswa -> halaman admin" "code=$c (harus 403)"; fi

c=$(code "/admin/users/index.php" "$J_PANITIA")
if [ "$c" = "403" ]; then ok "8. Panitia membuka manajemen pengguna -> 403"; else bad "8. Panitia -> manajemen pengguna" "code=$c (harus 403)"; fi

c=$(code "/admin/users/index.php" "$J_VERIF")
if [ "$c" = "403" ]; then ok "9. Verifikator membuka manajemen pengguna -> 403"; else bad "9. Verifikator -> manajemen pengguna" "code=$c (harus 403)"; fi
# ============================================================
sec "Skenario 10: Admin menambah pengguna"
# ============================================================
EMAIL_UJI="uji.week13@example.com"
sql "DELETE FROM users WHERE email='$EMAIL_UJI';"
r=$(post "/admin/users/tambah.php" "$J_ADMIN" "/admin/users/tambah.php" \
     "nama=Zulfikar Uji" "email=$EMAIL_UJI" "password=UjiPass123" "password2=UjiPass123" "role=panitia")
id_uji=$(sql "SELECT id_user FROM users WHERE email='$EMAIL_UJI';")
hash_uji=$(sql "SELECT password FROM users WHERE email='$EMAIL_UJI';")
if [ -n "$id_uji" ] && contains "$hash_uji" '$2y$'; then
  ok "10. Admin menambah pengguna (id=$id_uji, password ter-hash)"
else
  bad "10. Admin menambah pengguna" "id='$id_uji' hasil='$r'"
fi

r=$(post "/admin/users/tambah.php" "$J_ADMIN" "/admin/users/tambah.php" \
     "nama=Duplikat" "email=$U_ADMIN" "password=UjiPass123" "password2=UjiPass123" "role=admin")
n_dup=$(sql "SELECT COUNT(*) FROM users WHERE email='$U_ADMIN';")
if [ "$n_dup" = "1" ]; then
  ok "10b. Email duplikat ditolak (tidak ada akun ganda)"
else
  bad "10b. Email duplikat" "jumlah akun=$n_dup"
fi

# ============================================================
sec "Skenario 11: Admin mengedit pengguna"
# ============================================================
r=$(post "/admin/users/edit.php" "$J_ADMIN" "/admin/users/edit.php?id=$id_uji" \
     "id_user=$id_uji" "nama=Zulfikar Uji Edit" "email=$EMAIL_UJI" "role=verifikator" "password=")
nama_uji=$(sql "SELECT nama FROM users WHERE id_user=$id_uji;")
role_uji=$(sql "SELECT role FROM users WHERE id_user=$id_uji;")
if contains "$nama_uji" "Uji Edit" && [ "$role_uji" = "verifikator" ]; then
  ok "11. Admin mengedit pengguna (nama dan role berubah, password lama tetap)"
else
  bad "11. Admin mengedit pengguna" "nama='$nama_uji' role='$role_uji'"
fi

# ============================================================
sec "Skenario 12: Admin menghapus akun yang aman dihapus"
# ============================================================
r=$(post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_uji")
sisa=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_uji;")
if [ "$sisa" = "0" ]; then
  ok "12. Admin menghapus akun tanpa relasi -> terhapus"
else
  bad "12. Hapus akun aman" "masih ada=$sisa hasil=$r"
fi

id_relasi=$(sql "SELECT u.id_user FROM users u JOIN siswa s ON s.id_user=u.id_user LIMIT 1;")
if [ -n "$id_relasi" ]; then
  post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_relasi" >/dev/null
  masih=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_relasi;")
  pesan=$(flash "$J_ADMIN")
  if [ "$masih" = "1" ] && contains "$pesan" "data pendaftaran"; then
    ok "12b. Akun siswa ber-relasi tidak dihapus permanen (history aman)"
  else
    bad "12b. Hapus akun ber-relasi" "akun masih=$masih pesan penolakan tidak ditemukan"
  fi
else
  note "12b. Dilewati: tidak ada akun siswa ber-relasi di database"
fi

# ============================================================
sec "Skenario 13-14: Perlindungan akun sendiri dan admin terakhir"
# ============================================================
id_admin=$(sql "SELECT id_user FROM users WHERE email='$U_ADMIN';")
post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_admin" >/dev/null
masih=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_admin;")
pesan=$(flash "$J_ADMIN")
if [ "$masih" = "1" ] && contains "$pesan" "sedang Anda gunakan"; then
  ok "13. Admin menghapus akun sendiri -> ditolak"
else
  bad "13. Hapus diri sendiri" "akun masih=$masih pesan='$pesan'"
fi

# Admin terakhir: sistem hanya punya satu admin, hapus harus ditolak.
jml_admin=$(sql "SELECT COUNT(*) FROM users WHERE role='admin';")
if [ "$jml_admin" = "1" ]; then
  post "/admin/users/hapus.php" "$J_ADMIN" "/admin/users/index.php" "id_user=$id_admin" >/dev/null
  masih=$(sql "SELECT COUNT(*) FROM users WHERE id_user=$id_admin;")
  pesan=$(flash "$J_ADMIN")
  if [ "$masih" = "1" ] && contains "$pesan" "tidak dapat dihapus"; then
    ok "14. Admin terakhir tidak boleh dihapus (akun dilindungi)"
  else
    bad "14. Admin terakhir dihapus" "akun hilang dari database"
  fi
else
  note "14. Dilewati: jumlah akun admin bukan 1"
fi

# Admin aktif terakhir juga tidak boleh dinonaktifkan.
post "/admin/users/status.php" "$J_ADMIN" "/admin/users/index.php" \
  "id_user=$id_admin" "status=nonaktif" >/dev/null
st=$(sql "SELECT status FROM users WHERE id_user=$id_admin;")
pesan=$(flash "$J_ADMIN")
if [ "$st" = "aktif" ] && contains "$pesan" "tidak dapat dinonaktifkan"; then
  ok "14b. Admin aktif terakhir tidak boleh dinonaktifkan"
else
  bad "14b. Admin terakhir dinonaktifkan" "status=$st"
fi
# ============================================================
sec "Skenario 15-16: Pencarian dan filter pengguna"
# ============================================================
sql "DELETE FROM users WHERE email='$EMAIL_UJI';"
post "/admin/users/tambah.php" "$J_ADMIN" "/admin/users/tambah.php" \
  "nama=Bagas Pencarian" "email=$EMAIL_UJI" "password=UjiPass123" "password2=UjiPass123" "role=siswa" >/dev/null
out=$(body "/admin/users/index.php?q=Bagas+Pencarian" "$J_ADMIN")
if contains "$out" "Bagas Pencarian"; then
  ok "15. Admin mencari pengguna (nama) -> data ditemukan"
else
  bad "15. Pencarian pengguna" "data tidak muncul di hasil pencarian"
fi

out=$(body "/admin/users/index.php?role=panitia" "$J_ADMIN")
if contains "$out" "Panitia PPDB" && ! contains "$out" "Budi Santoso"; then
  ok "16. Admin memfilter berdasarkan role -> hanya role terpilih"
else
  bad "16. Filter role" "hasil tidak sesuai role"
fi

# ============================================================
sec "Skenario 17: Siswa tidak bisa melihat data siswa lain"
# ============================================================
c=$(code "/admin/siswa.php" "$J_SISWA")
if [ "$c" = "403" ]; then
  ok "17a. Siswa membuka daftar siswa admin -> 403"
else
  bad "17a. Siswa -> daftar siswa" "code=$c (harus 403)"
fi
id_berkas=$(sql "SELECT id_berkas FROM berkas WHERE jenis_berkas='Foto' LIMIT 1;")
if [ -n "$id_berkas" ]; then
  c=$(code "/siswa/lihat-foto.php?id=$id_berkas" "$J_SISWA")
  if [ "$c" = "404" ]; then
    ok "17b. Siswa membuka foto siswa lain -> 404 (akses ditolak)"
  else
    bad "17b. Akses foto milik siswa lain" "code=$c (harus 404)"
  fi
else
  note "17b. Dilewati: tidak ada berkas foto di database"
fi

# ============================================================
sec "Skenario 18: Logout mengakhiri session"
# ============================================================
c=$(curl -s -b "$J_SISWA" -c "$J_SISWA" -o /dev/null -w '%{http_code}' "$BASE/auth/logout.php")
c2=$(code "/siswa/dashboard.php" "$J_SISWA")
l2=$(loc "/siswa/dashboard.php" "$J_SISWA")
if [ "$c" = "302" ] && [ "$c2" = "302" ] && contains "$l2" "auth/login.php"; then
  ok "18. Logout -> session berakhir, halaman internal kembali ke login"
else
  bad "18. Logout" "logout=$c akses-setelah=$c2 redirect=$l2"
fi

# ============================================================
sec "Tambahan: akun nonaktif tidak bisa login"
# ============================================================
sql "UPDATE users SET status='nonaktif' WHERE email='$EMAIL_UJI';"
out=$(loginbody "$EMAIL_UJI" "UjiPass123" "$TMP/nonaktif.jar")
if contains "$out" "dinonaktifkan"; then
  ok "T1. Akun nonaktif ditolak saat login"
else
  bad "T1. Login akun nonaktif" "pesan penolakan tidak muncul"
fi

# ============================================================
sec "Tambahan: pendaftaran publik tidak bisa memilih role admin"
# ============================================================
sql "DELETE FROM users WHERE email='siswa.publik@example.com';"
r=$(post "/auth/register.php" "$TMP/pub.jar" "/auth/register.php" \
     "nama=Siswa Publik" "email=siswa.publik@example.com" \
     "password=PassSiswa1" "password2=PassSiswa1" "role=admin")
role_pub=$(sql "SELECT role FROM users WHERE email='siswa.publik@example.com';")
if [ "$role_pub" = "siswa" ]; then
  ok "T2. Role hasil pendaftaran publik dipaksa menjadi siswa"
else
  bad "T2. Privilege escalation saat daftar" "role=$role_pub"
fi
sql "DELETE FROM users WHERE email='siswa.publik@example.com';"
sql "DELETE FROM users WHERE email='$EMAIL_UJI';"
sql "DELETE FROM users WHERE email='$U_SISWA';"

# ============================================================
printf "\n${BOLD}Ringkasan:${NC} ${GREEN}$PASS lulus${NC}, "
if [ "$FAIL" -gt 0 ]; then printf "${RED}$FAIL gagal${NC}\n"; else printf "0 gagal\n"; fi
exit 0
