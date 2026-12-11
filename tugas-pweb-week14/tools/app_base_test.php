<?php
/**
 * Uji konfigurasi dasar aplikasi: APP_BASE, helper url(), APP_TAHUN_AJARAN.
 *
 * Skenario yang diuji:
 *   1. Auto-detect saat aplikasi berada langsung di document root server
 *      (docroot/ppdb-smk) -> APP_BASE = "/ppdb-smk".
 *   2. Auto-detect saat aplikasi berada di subfolder (docroot/tugas_week_12-14/
 *      ppdb-smk) -> APP_BASE = "/tugas_week_12-14/ppdb-smk".
 *   3. Override manual lewat config/app.local.php.
 *   4. Override lewat environment variable APP_BASE.
 *   5. Environment variable dengan garis miring terbalik dinormalisasi.
 *   6. Tanpa DOCUMENT_ROOT (mis. CLI) memakai nilai bawaan "/ppdb-smk".
 *   7. url() menghasilkan path absolut, tanpa garis miring ganda, dan base
 *      berakhiran garis miring bila path-nya kosong.
 *   8. APP_TAHUN_AJARAN dan APP_NAME memakai nilai yang disepakati.
 *
 * Keluaran: satu baris "LULUS: ..." atau "GAGAL: ..." per pemeriksaan,
 * lalu ringkasan jumlah lulus/gagal. Keluar dengan kode 1 bila ada gagal.
 */

$rootApp = dirname(__DIR__) . '/ppdb-smk';

/** Salin folder aplikasi (dipakai untuk skenario subfolder). */
function salinFolder(string $asal, string $tujuan): void {
    if (!is_dir($asal)) {
        exit("Folder sumber tidak ada: $asal\n");
    }
    mkdir($tujuan, 0777, true);

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($asal, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($items as $item) {
        $tujuanItem = $tujuan . DIRECTORY_SEPARATOR . $items->getSubPathname();
        if ($item->isDir()) {
            mkdir($tujuanItem, 0777, true);
        } else {
            copy($item->getPathname(), $tujuanItem);
        }
    }
}

/**
 * Jalankan probe konfigurasi pada satu skenario.
 *
 * @param array $env Variabel lingkungan tambahan (nilainya berarti "set").
 */
function probe(string $appDir, array $env): array {
    $dasar = getenv();
    unset($dasar['APP_BASE'], $dasar['APP_DIR'], $dasar['APP_DOCROOT']);

    $proses = proc_open(
        '"' . PHP_BINARY . '" "' . __DIR__ . '/app_base_probe.php"',
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        array_merge($dasar, $env)
    );

    if (!is_resource($proses)) {
        return ['error' => 'gagal menjalankan probe'];
    }

    $keluar = stream_get_contents($pipes[1]);
    $galat  = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proses);

    $hasil = json_decode(trim((string) $keluar), true);
    if (!is_array($hasil)) {
        return ['error' => trim((string) $galat) . ' | ' . trim((string) $keluar)];
    }
    return $hasil;
}

$lulus = 0;
$gagal = 0;

function cek(string $nama, string $diharapkan, string $nyata): void {
    global $lulus, $gagal;

    if ($nyata === $diharapkan) {
        $lulus++;
        printf("LULUS: %s\n", $nama);
    } else {
        $gagal++;
        printf("GAGAL: %s (harapan=%s nyata=%s)\n", $nama, $diharapkan, $nyata);
    }
}

/** Ambil satu nilai dari hasil probe, atau pesan galatnya. */
function nilai(array $hasil, string $kunci): string {
    return (string) ($hasil[$kunci] ?? $hasil['error'] ?? 'tidak dijawab');
}

// --- Skenario 1: aplikasi langsung di document root -------------------------
$docRoot = dirname($rootApp);
$hasil   = probe($rootApp, ['APP_DIR' => $rootApp, 'APP_DOCROOT' => $docRoot]);
cek('APP_BASE auto-detect di document root', '/ppdb-smk', nilai($hasil, 'base'));

// --- Skenario 2: aplikasi di subfolder document root ------------------------
$tmpDir      = sys_get_temp_dir() . '/uji_app_base_' . getmypid();
$docRootNested = $tmpDir . '/htdocs';
$appNested     = $docRootNested . '/tugas_week_12-14/ppdb-smk';

salinFolder($rootApp, $appNested);
$hasil = probe($appNested, ['APP_DIR' => $appNested, 'APP_DOCROOT' => $docRootNested]);
cek('APP_BASE auto-detect di subfolder', '/tugas_week_12-14/ppdb-smk', nilai($hasil, 'base'));

// --- Skenario 3: override manual config/app.local.php ------------------------
file_put_contents(
    $appNested . '/config/app.local.php',
    "<?php\ndefine('APP_BASE', '/custom/manual/base');\n"
);
$hasil = probe($appNested, ['APP_DIR' => $appNested, 'APP_DOCROOT' => $docRootNested]);
cek('APP_BASE dioverride config/app.local.php', '/custom/manual/base', nilai($hasil, 'base'));
unlink($appNested . '/config/app.local.php');

// --- Skenario 4: override lewat environment variable -------------------------
$hasil = probe($appNested, [
    'APP_DIR'     => $appNested,
    'APP_DOCROOT' => $docRootNested,
    'APP_BASE'    => '/custom/env/base',
]);
cek('APP_BASE dioverride environment variable', '/custom/env/base', nilai($hasil, 'base'));

// --- Skenario 5: garis miring terbalik dinormalisasi -------------------------
$hasil = probe($appNested, [
    'APP_DIR'     => $appNested,
    'APP_DOCROOT' => $docRootNested,
    'APP_BASE'    => '\\custom\\windows\\path',
]);
cek('APP_BASE menormalisasi garis miring terbalik', '/custom/windows/path', nilai($hasil, 'base'));

// --- Skenario 6: tanpa DOCUMENT_ROOT memakai nilai bawaan --------------------
$hasil = probe($appNested, ['APP_DIR' => $appNested, 'APP_DOCROOT' => '']);
cek('APP_BASE tanpa DOCUMENT_ROOT memakai nilai bawaan', '/ppdb-smk', nilai($hasil, 'base'));

// --- Skenario 7: helper url() ------------------------------------------------
$hasil = probe($rootApp, ['APP_DIR' => $rootApp, 'APP_DOCROOT' => dirname($rootApp)]);
cek('url() path relatif', '/ppdb-smk/admin/siswa.php', nilai($hasil, 'url1'));
cek('url() tanpa argumen berakhiran garis miring', '/ppdb-smk/', nilai($hasil, 'url2'));
cek('url() tanpa garis miring ganda', '/ppdb-smk/admin/siswa.php', nilai($hasil, 'url3'));

// --- Skenario 8: konstanta aplikasi ------------------------------------------
cek('APP_TAHUN_AJARAN', '2026/2027', nilai($hasil, 'tahun'));
cek('APP_NAME', 'SMK Nusantara', nilai($hasil, 'nama'));

// Bersihkan folder sementara.
$items = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($items as $item) {
    $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
}
rmdir($tmpDir);

printf("lulus=%d gagal=%d\n", $lulus, $gagal);
exit($gagal === 0 ? 0 : 1);
