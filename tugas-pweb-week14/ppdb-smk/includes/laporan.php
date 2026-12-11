<?php
/**
 * Lapisan data bersama untuk halaman laporan dan PDF laporan.
 *
 * Satu fungsi query dipakai oleh UI dan PDF supaya angka di layar sama
 * persis dengan angka di berkas PDF. Semua query memakai PDO prepared
 * statement; nilai filter dari query string tidak pernah dirangkai ke SQL.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Batas jumlah baris satu daftar laporan (pratinjau layar dan PDF).
 * Melindungi server dari laporan yang sangat besar.
 *
 * Nilai bawaan 5000 baris. Environment variable LAPORAN_MAX_BARIS dapat
 * menetelnya untuk keperluan pengujian otomatis; nilai di luar rentang
 * yang masuk akal diabaikan supaya konfigurasi salah tidak membuat laporan
 * menjadi tak terbatas.
 *
 * Baris rekapitulasi tidak memakai batas ini: rekap menghitung seluruh
 * data yang cocok dengan filter, bukan hanya baris yang ditampilkan.
 */
if (!defined('LAPORAN_MAX_BARIS')) {
    $batas = getenv('LAPORAN_MAX_BARIS');
    $nilai = 5000;

    if ($batas !== false && $batas !== '' && ctype_digit(trim($batas))) {
        $nilai = (int) trim($batas);
    }
    if ($nilai < 1) {
        $nilai = 1;
    }
    if ($nilai > 100000) {
        $nilai = 100000;
    }

    define('LAPORAN_MAX_BARIS', $nilai);
}

/** True bila daftar baris dipangkas karena mencapai batas baris. */
function laporanTerpotong(int $jumlah): bool {
    return $jumlah >= LAPORAN_MAX_BARIS;
}

/** Status pendaftaran yang sah — whitelist untuk filter. */
function laporanStatusList(): array {
    return ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];
}

/**
 * Baca filter dari query string lalu bersihkan.
 * Nilai yang tidak dikenal diabaikan, bukan dianggap error.
 */
function laporanFilters(): array {
    $tahun = trim((string) ($_GET['tahun_ajaran'] ?? ''));
    if ($tahun === '' || strlen($tahun) > 9) {
        $tahun = APP_TAHUN_AJARAN;
    }

    $jurusan = trim((string) ($_GET['jurusan'] ?? ''));
    if ($jurusan !== '' && !ctype_digit($jurusan)) {
        $jurusan = '';
    }

    $status = trim((string) ($_GET['status'] ?? ''));
    if (!in_array($status, laporanStatusList(), true)) {
        $status = '';
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    if (strlen($q) > 100) {
        $q = substr($q, 0, 100);
    }

    return [
        'tahun_ajaran' => $tahun,
        'jurusan'      => $jurusan,
        'status'       => $status,
        'q'            => $q,
    ];
}

/** Buang batas status — laporan rekapitulasi memakai cakupan yang lebih luas (R5). */
function laporanFilterLuas(array $filter): array {
    $filter['status'] = '';
    return $filter;
}

/** Tahun ajaran yang tersedia untuk dropdown filter. */
function laporanTahunAjaran(): array {
    $db   = getDB();
    $rows = $db->query("SELECT DISTINCT tahun_ajaran FROM pendaftaran ORDER BY tahun_ajaran DESC")->fetchAll();

    $tahun = array_column($rows, 'tahun_ajaran');
    if (!in_array(APP_TAHUN_AJARAN, $tahun, true)) {
        array_unshift($tahun, APP_TAHUN_AJARAN);
    }
    return $tahun;
}

/** Daftar jurusan aktif beserta kuota. */
function laporanJurusan(): array {
    $db = getDB();
    return $db->query(
        "SELECT id_jurusan, kode_jurusan, nama_jurusan, kuota
           FROM jurusan
          WHERE aktif = 1
       ORDER BY kode_jurusan"
    )->fetchAll();
}

/**
 * Syarat WHERE untuk laporan pendaftaran, dipakai bersama oleh query data
 * dan query jumlah baris supaya keduanya tidak pernah berbeda.
 *
 * @return array{0:string,1:array} fragmen SQL dan daftar parameter
 */
function laporanWherePendaftaran(array $filter): array {
    $sql    = ' WHERE p.tahun_ajaran = ?';
    $params = [$filter['tahun_ajaran']];

    if ($filter['jurusan'] !== '') {
        $sql .= ' AND j.id_jurusan = ?';
        $params[] = (int) $filter['jurusan'];
    }
    if ($filter['status'] !== '') {
        $sql .= ' AND p.status = ?';
        $params[] = $filter['status'];
    }
    if ($filter['q'] !== '') {
        $sql .= ' AND (p.no_pendaftaran LIKE ? OR s.nama_lengkap LIKE ? OR s.nisn LIKE ?)';
        $like = '%' . $filter['q'] . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    return [$sql, $params];
}

/**
 * Jumlah seluruh baris pendaftaran yang cocok dengan filter.
 * Dipakai untuk memberi tahu pengguna kalau daftar dipangkas oleh batas baris.
 */
function laporanHitungPendaftaran(array $filter): int {
    $db = getDB();
    [$where, $params] = laporanWherePendaftaran($filter);

    $stmt = $db->prepare(
        'SELECT COUNT(*)
           FROM pendaftaran p
           JOIN siswa   s ON s.id_siswa   = p.id_siswa
           JOIN jurusan j ON j.id_jurusan = p.id_jurusan' . $where
    );
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Baris pendaftaran sesuai filter.
 * $urut: 'pendaftaran' (berdasar nomor pendaftaran), 'nama', atau
 *        'tanggal' (terbaru dulu).
 * $batas: jumlah baris maksimum yang dikembalikan. Null = tanpa batas
 *         (dipakai untuk rekapitulasi). Pemotongan dapat terdeteksi lewat
 *         laporanTerpotong(count($baris)).
 */
function laporanPendaftaran(array $filter, string $urut = 'pendaftaran', ?int $batas = null): array {
    $db = getDB();
    [$where, $params] = laporanWherePendaftaran($filter);

    $sql = "
        SELECT p.id_pendaftaran, p.no_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
               s.nisn, s.nama_lengkap, s.jenis_kelamin, s.asal_sekolah,
               j.id_jurusan, j.kode_jurusan, j.nama_jurusan
          FROM pendaftaran p
          JOIN siswa   s ON s.id_siswa   = p.id_siswa
          JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        $where
    ";

    if ($urut === 'nama') {
        $sql .= ' ORDER BY s.nama_lengkap, p.no_pendaftaran';
    } elseif ($urut === 'tanggal') {
        $sql .= ' ORDER BY p.tanggal_daftar DESC';
    } else {
        $sql .= ' ORDER BY j.kode_jurusan, p.no_pendaftaran';
    }

    // Ambil satu baris lebih banyak daripada batas supaya pemotongan bisa
    // terdeteksi tanpa query hitung terpisah.
    if ($batas !== null) {
        $sql .= ' LIMIT ?';
        $params[] = $batas + 1;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    if ($batas !== null && count($rows) > $batas) {
        $rows = array_slice($rows, 0, $batas);
    }

    return $rows;
}

/**
 * Baris siswa — seluruh siswa, termasuk yang belum mendaftar.
 * Populasi dan kolom pencarian sama dengan halaman admin/siswa.php,
 * sehingga hasil PDF dan tabel layar bisa dibandingkan.
 */
function laporanSiswa(array $filter, ?int $batas = null): array {
    $db = getDB();
    [$where, $whereParams] = laporanWhereSiswa($filter);

    $sql = "
        SELECT s.id_siswa, s.nisn, s.nama_lengkap, s.jenis_kelamin, s.asal_sekolah,
               u.email,
               (SELECT p.status FROM pendaftaran p
                 WHERE p.id_siswa = s.id_siswa AND p.tahun_ajaran = ?
              ORDER BY p.id_pendaftaran DESC LIMIT 1) AS status_pend
          FROM siswa s
          JOIN users u ON u.id_user = s.id_user
        $where
         ORDER BY s.nama_lengkap
    ";

    // Parameter subquery status muncul lebih dulu di dalam SQL.
    $params = array_merge([$filter['tahun_ajaran']], $whereParams);

    // Ambil satu baris lebih banyak daripada batas supaya pemotongan bisa
    // terdeteksi tanpa query hitung terpisah.
    if ($batas !== null) {
        $sql .= ' LIMIT ?';
        $params[] = $batas + 1;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    if ($batas !== null && count($rows) > $batas) {
        $rows = array_slice($rows, 0, $batas);
    }

    return $rows;
}

/**
 * Syarat WHERE untuk laporan siswa — dipakai bersama oleh query data dan
 * query jumlah baris.
 *
 * Parameter subquery status PPDB tidak termasuk di sini; subquery itu
 * hanya ada pada query data, bukan pada query hitung.
 *
 * @return array{0:string,1:array} fragmen SQL dan daftar parameter
 */
function laporanWhereSiswa(array $filter): array {
    $sql    = ' WHERE 1 = 1';
    $params = [];

    if ($filter['q'] !== '') {
        $sql .= ' AND (s.nama_lengkap LIKE ? OR s.nisn LIKE ? OR u.email LIKE ?)';
        $like = '%' . $filter['q'] . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    // Jurusan dan status tidak berlaku pada siswa, melainkan pada
    // pendaftaran yang dimilikinya.
    if ($filter['jurusan'] !== '' || $filter['status'] !== '') {
        $sql .= ' AND EXISTS (SELECT 1 FROM pendaftaran p2
                             WHERE p2.id_siswa = s.id_siswa AND p2.tahun_ajaran = ?';
        $params[] = $filter['tahun_ajaran'];
        if ($filter['jurusan'] !== '') {
            $sql .= ' AND p2.id_jurusan = ?';
            $params[] = (int) $filter['jurusan'];
        }
        if ($filter['status'] !== '') {
            $sql .= ' AND p2.status = ?';
            $params[] = $filter['status'];
        }
        $sql .= ')';
    }

    return [$sql, $params];
}

/** Jumlah seluruh siswa yang cocok dengan filter. */
function laporanHitungSiswa(array $filter): int {
    $db = getDB();
    [$where, $params] = laporanWhereSiswa($filter);

    $stmt = $db->prepare(
        'SELECT COUNT(*)
           FROM siswa s
           JOIN users u ON u.id_user = s.id_user' . $where
    );
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Rekapitulasi dari sekumpulan baris pendaftaran.
 * $rows     : hasil laporanPendaftaran()
 * $jurusan  : daftar jurusan aktif (dipakai untuk kuota)
 */
function laporanRekap(array $rows, array $jurusan): array {
    $status = array_fill_keys(laporanStatusList(), 0);
    $jk     = ['Laki-laki' => 0, 'Perempuan' => 0];

    $perJurusan = [];
    foreach ($jurusan as $j) {
        $perJurusan[(int) $j['id_jurusan']] = [
            'kode'     => $j['kode_jurusan'],
            'nama'     => $j['nama_jurusan'],
            'kuota'    => (int) $j['kuota'],
            'daftar'   => 0,
            'diterima' => 0,
            'ditolak'  => 0,
            'menunggu' => 0,
            'sisa'     => (int) $j['kuota'],
        ];
    }

    foreach ($rows as $r) {
        if (isset($status[$r['status']])) {
            $status[$r['status']]++;
        }
        if (isset($jk[$r['jenis_kelamin']])) {
            $jk[$r['jenis_kelamin']]++;
        }

        $id = (int) $r['id_jurusan'];
        if (isset($perJurusan[$id])) {
            $perJurusan[$id]['daftar']++;
            if ($r['status'] === 'Diterima') {
                $perJurusan[$id]['diterima']++;
            } elseif ($r['status'] === 'Ditolak') {
                $perJurusan[$id]['ditolak']++;
            } else {
                $perJurusan[$id]['menunggu']++;
            }
        }
    }

    foreach ($perJurusan as $id => $j) {
        $perJurusan[$id]['sisa'] = max(0, $j['kuota'] - $j['diterima']);
    }

    return [
        'total'   => count($rows),
        'status'  => $status,
        'jk'      => $jk,
        'jurusan' => array_values($perJurusan),
    ];
}

/** Ringkasan filter aktif — dipakai sebagai subjudul kop PDF. */
function laporanDeskripsi(array $filter, array $jurusan = []): string {
    $bagian = ['Tahun Ajaran ' . $filter['tahun_ajaran']];

    if ($filter['jurusan'] !== '') {
        $nama = '';
        foreach ($jurusan as $j) {
            if ((int) $j['id_jurusan'] === (int) $filter['jurusan']) {
                $nama = $j['kode_jurusan'] . ' - ' . $j['nama_jurusan'];
                break;
            }
        }
        $bagian[] = 'Jurusan: ' . ($nama !== '' ? $nama : $filter['jurusan']);
    }
    if ($filter['status'] !== '') {
        $bagian[] = 'Status: ' . $filter['status'];
    }
    if ($filter['q'] !== '') {
        $bagian[] = 'Pencarian: "' . $filter['q'] . '"';
    }

    return implode('   |   ', $bagian);
}

/** Query string untuk meneruskan filter aktif ke endpoint PDF. */
function laporanQueryString(array $filter): string {
    $bersih = array_filter([
        'tahun_ajaran' => $filter['tahun_ajaran'],
        'jurusan'      => $filter['jurusan'],
        'status'       => $filter['status'],
        'q'            => $filter['q'],
    ], static fn($v) => $v !== '');

    return $bersih ? '?' . http_build_query($bersih) : '';
}
