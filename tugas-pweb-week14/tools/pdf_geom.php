<?php
/**
 * Periksa geometri tata letak PDF hasil FPDF.
 *
 * Pemeriksaan ini melengkapi tools/pdf_verify.php (yang memeriksa struktur
 * per halaman). Di sini yang diperiksa adalah posisi sebenarnya:
 *
 *   1. Semua teks berada di dalam area cetak halaman (tidak terpotong tepi).
 *   2. Lebar teks dihitung dengan metrik font FPDF, lalu dibandingkan dengan
 *      kotak selnya: teks tidak boleh meluber ke kolom sebelah.
 *   3. Dua teks pada satu garis dasar tidak boleh saling bertumpuk.
 *   4. Garis dasar teks berada di dalam pita baris (baris tabel) yang
 *      memuatnya, sehingga teks tidak menabrak baris di atas atau di bawah.
 *   5. Garis kisi tabel tidak keluar dari area cetak.
 *   6. Teks berwarna putih selalu berada di atas sel berlatar; tanpa latar
 *      teks putih tidak terlihat (putih di atas putih).
 *
 * Lebar teks dihitung memakai FPDF::GetStringWidth() dari lib/fpdf, jadi
 * angkanya sama persis dengan yang dipakai FPDF saat menggambar.
 *
 * Cara pakai:
 *   php tools/pdf_geom.php <berkas.pdf>
 *
 * Keluaran: ringkasan per berkas + daftar pelanggaran. Keluar dengan kode 1
 * bila ada pelanggaran.
 */

require_once __DIR__ . '/../ppdb-smk/lib/fpdf/fpdf.php';

$file = $argv[1] ?? '';
$data = @file_get_contents($file);

if ($data === false) {
    fwrite(STDERR, "Gagal membaca berkas: $file\n");
    exit(1);
}

// --- Halaman dan ukuran ---------------------------------------------------
$halaman = [];
if (preg_match_all('/(\d+) 0 obj\s*<<([^>]*?\/Type\s*\/Page(?![s])[^>]*?)>>/s', $data, $m, PREG_SET_ORDER)) {
    foreach ($m as $hit) {
        if (preg_match('/\/Contents\s+(\d+) 0 R/', $hit[2], $c)) {
            $halaman[] = (int) $c[1];
        }
    }
}

$lebarHalaman  = 595.28;
$tinggiHalaman = 841.89;
if (preg_match('/\/MediaBox\s*\[\s*0\s+0\s+([\d.]+)\s+([\d.]+)/', $data, $mb)) {
    $lebarHalaman  = (float) $mb[1];
    $tinggiHalaman = (float) $mb[2];
}

// --- Stream konten --------------------------------------------------------
$stream = [];
if (preg_match_all('/(\d+) 0 obj\s*<<([^>]*)>>\s*stream\r?\n/', $data, $m, PREG_SET_ORDER)) {
    foreach ($m as $hit) {
        $mulai = strpos($data, $hit[0]) + strlen($hit[0]);
        $akhir = strpos($data, 'endstream', $mulai);
        if ($akhir === false) {
            continue;
        }
        $isi = substr($data, $mulai, $akhir - $mulai);
        if (strpos($hit[2], '/FlateDecode') !== false) {
            $inflate = @gzuncompress($isi);
            if ($inflate === false) {
                continue;
            }
            $isi = $inflate;
        }
        $stream[(int) $hit[1]] = $isi;
    }
}

// --- Peta font: /F1 -> BaseFont -------------------------------------------
$objekFont = [];
if (preg_match_all('/(\d+) 0 obj\s*<<([^>]*?\/BaseFont\s*\/([A-Za-z0-9\-]+)[^>]*?)>>/s', $data, $m, PREG_SET_ORDER)) {
    foreach ($m as $hit) {
        $objekFont[(int) $hit[1]] = $hit[3];
    }
}

$baseFont = [];
if (preg_match_all('/\/(F\d+)\s+(\d+) 0 R/', $data, $m, PREG_SET_ORDER)) {
    foreach ($m as $hit) {
        $baseFont[$hit[1]] = $objekFont[(int) $hit[2]] ?? 'Helvetica';
    }
}

/** Cache alat ukur FPDF per kombinasi font+ukuran. */
$alatUkur = [];
function lebarTeks(string $teks, string $base, float $ukuran): float {
    global $alatUkur;

    $kunci = $base . '|' . $ukuran;
    if (!isset($alatUkur[$kunci])) {
        [$family, $style] = gayaFont($base);
        $ukur            = new FPDF('P', 'mm', 'A4');
        $ukur->SetFont($family, $style, $ukuran);
        $alatUkur[$kunci] = $ukur;
    }

    return $alatUkur[$kunci]->GetStringWidth($teks) * 72 / 25.4;
}

/**
 * Ubah nama font FPDF menjadi pasangan [family, style].
 *
 * Nama BaseFont dan kode gaya FPDF tidak sama: FPDF memakai gaya "BI"
 * (bukan "BO") untuk font tebal+miring, dan "Times-Roman" untuk Times polos.
 * Peta di bawah ini mengikuti 14 font inti FPDF apa adanya supaya metrik
 * lebarnya sama persis dengan yang dipakai FPDF saat menggambar.
 */
function gayaFont(string $base): array {
    static $peta = [
        'Helvetica'             => ['Helvetica', ''],
        'Helvetica-Bold'        => ['Helvetica', 'B'],
        'Helvetica-Oblique'     => ['Helvetica', 'I'],
        'Helvetica-BoldOblique' => ['Helvetica', 'BI'],
        'Times-Roman'           => ['Times', ''],
        'Times-Bold'            => ['Times', 'B'],
        'Times-Italic'          => ['Times', 'I'],
        'Times-BoldItalic'      => ['Times', 'BI'],
        'Courier'               => ['Courier', ''],
        'Courier-Bold'          => ['Courier', 'B'],
        'Courier-Oblique'       => ['Courier', 'I'],
        'Courier-BoldOblique'   => ['Courier', 'BI'],
        'Symbol'                => ['Symbol', ''],
        'ZapfDingbats'          => ['ZapfDingbats', ''],
    ];

    if (isset($peta[$base])) {
        return $peta[$base];
    }

    // Nama di luar 14 font inti FPDF: tebakan aman yang tetap bisa dimuat FPDF.
    $family = 'Helvetica';
    if (str_contains($base, 'Times')) {
        $family = 'Times';
    } elseif (str_contains($base, 'Courier')) {
        $family = 'Courier';
    }
    $style = (str_contains($base, 'Bold') ? 'B' : '')
        . (str_contains($base, 'Oblique') || str_contains($base, 'Italic') ? 'I' : '');

    return [$family, $style];
}

/** Lepaskan escape string PDF: \( \) \\ dan oktal. */
function lepasEscape(string $s): string {
    return preg_replace_callback(
        '/\\\\([()\\\\]|[0-7]{1,3})/',
        static function ($m) {
            $c = $m[1];
            if ($c === '(' || $c === ')' || $c === '\\') {
                return $c;
            }
            return chr(octdec($c));
        },
        $s
    );
}

/**
 * Urai isi stream halaman: teks, kotak sel, dan garis kisi.
 *
 * @return array{teks:array,kotak:array,garis:array}
 */
function uraiHalaman(string $isi): array {
    $teks  = [];
    $kotak = [];
    $garis = [];
    $urutan = [];

    if (preg_match_all('/\/(F\d+)\s+([\d.]+)\s+Tf/', $isi, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $urutan[] = [$hit[0][1], 'font', [$hit[1][0], (float) $hit[2][0]]];
        }
    }
    if (preg_match_all('/BT\s+(-?[\d.]+)\s+(-?[\d.]+)\s+Td\s*\(((?:[^()\\\\]|\\\\.)*)\)\s*Tj/s', $isi, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $urutan[] = [$hit[0][1], 'teks', [
                'x' => (float) $hit[1][0],
                'y' => (float) $hit[2][0],
                't' => lepasEscape($hit[3][0]),
            ]];
        }
    }
    if (preg_match_all('/(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+re\s+B/', $isi, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $urutan[] = [$hit[0][1], 'kotak', [
                'x' => (float) $hit[1][0],
                'y' => (float) $hit[2][0],
                'w' => (float) $hit[3][0],
                'h' => (float) $hit[4][0],
            ]];
        }
    }
    if (preg_match_all('/(-?[\d.]+)\s+(-?[\d.]+)\s+m\s+(-?[\d.]+)\s+(-?[\d.]+)\s+l\s+S/', $isi, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $urutan[] = [$hit[0][1], 'garis', [
                'x1' => (float) $hit[1][0],
                'y1' => (float) $hit[2][0],
                'x2' => (float) $hit[3][0],
                'y2' => (float) $hit[4][0],
            ]];
        }
    }

    usort($urutan, static fn($a, $b) => $a[0] <=> $b[0]);

    $font  = ['F1', 9.0];
    foreach ($urutan as $op) {
        if ($op[1] === 'font') {
            $font = $op[2];
            continue;
        }
        if ($op[1] === 'teks') {
            $op[2]['font'] = $font[0];
            $op[2]['size'] = $font[1];
            $teks[] = $op[2];
        } elseif ($op[1] === 'kotak') {
            $kotak[] = $op[2];
        } else {
            $garis[] = $op[2];
        }
    }

    return ['teks' => $teks, 'kotak' => $kotak, 'garis' => $garis];
}

/**
 * (6) Teks putih harus berada di atas sel berlatar.
 *
 * FPDF menggambar sel berlatar sebagai "x y w h re B" (isi + garis) dan
 * teksnya sebagai "q <warna> rg BT x y Td (...) Tj ET Q". Warna latar sel
 * berasal dari SetFillColor yang mengeluarkan operator "rg" berdiri
 * sendiri, sedangkan warna teks keluar di dalam scope "q ... Q" milik sel
 * itu sendiri.
 *
 * Karena teks putih di atas sel berwarna tetap terlihat, pemeriksa tidak
 * bisa hanya mencari "teks putih". Yang diperiksa adalah: apakah teks
 * putih itu berdiri di atas sel berlatar yang warnanya bukan putih.
 * Kalau tidak ada sel berlatar, teks putih berada di atas kertas putih
 * dan tidak terlihat sama sekali.
 *
 * @return array<int,string> daftar pelanggaran
 */
function periksaTeksPutih(string $isi): array
{
    $violasi = [];
    $kotak   = []; // sel berlatar yang sudah digambar (urutan stream)

    foreach (uraiPeristiwaPdf($isi) as $p) {
        if ($p['tipe'] === 'kotak') {
            $kotak[] = $p;
            continue;
        }
        if ($p['tipe'] !== 'teks' || !warnaPutih($p['warna'])) {
            continue;
        }

        // Latar teks = sel berlatar terakhir yang memuat garis dasar teks.
        $latar = null;
        foreach ($kotak as $k) {
            if ($k['x1'] - 1.0 <= $p['x'] && $p['x'] <= $k['x2'] + 1.0
                && $k['y1'] - 1.0 <= $p['y'] && $p['y'] <= $k['y2'] + 1.0) {
                $latar = $k;
            }
        }

        if ($latar !== null && !warnaPutih($latar['warna'])) {
            continue; // teks putih di atas sel berwarna: terlihat, boleh
        }

        $violasi[] = $latar === null
            ? sprintf('teks putih tanpa sel berlatar (tidak terlihat): "%s"', substr($p['t'], 0, 40))
            : sprintf('teks putih di atas sel berlatar putih (tidak terlihat): "%s"', substr($p['t'], 0, 40));
    }

    return $violasi;
}

/** True bila warna (r, g, b) dianggap putih. */
function warnaPutih(array $warna): bool
{
    return $warna[0] > 0.99 && $warna[1] > 0.99 && $warna[2] > 0.99;
}

/**
 * Urai stream konten menjadi daftar peristiwa: perubahan warna, sel
 * berlatar, dan teks beserta warna teksnya.
 *
 * String literal dilindungi lebih dulu (diganti penanda), supaya huruf di
 * dalam teks seperti "q", "Q", atau "rg" tidak dibaca sebagai operator PDF.
 *
 * @return array<int,array{tipe:string,x:float,y:float,x1:float,x2:float,y1:float,y2:float,warna:array,t:string}>
 */
function uraiPeristiwaPdf(string $isi): array
{
    // --- 1. Lindungi string literal -------------------------------------
    $string = [];
    $isi    = preg_replace_callback(
        '/\((?:[^()\\\\]|\\\\.)*\)/',
        static function ($m) use (&$string) {
            $string[] = $m[0];
            return '@@STR' . (count($string) - 1) . '@@';
        },
        $isi
    );

    // --- 2. Kumpulkan peristiwa sesuai urutan kemunculannya --------------
    // Nama grup dipakai agar tiap cabangnya jelas; grup yang tidak muncul
    // bernilai null.
    $pola = '/
        (?<scope>q)\s+(?<sr>[\d.]+)\s+(?<sg>[\d.]+)\s+(?<sb>[\d.]+)\s+rg\b
      | (?<scopeG>q)\s+(?<sg1>[01](?:\.\d+)?)\s+g\b
      | (?<ir>[\d.]+)\s+(?<ig>[\d.]+)\s+(?<ib>[\d.]+)\s+rg\b
      | (?<kx>-?[\d.]+)\s+(?<ky>-?[\d.]+)\s+(?<kw>-?[\d.]+)\s+(?<kh>-?[\d.]+)\s+re\s+(?<kop>[fB])\b
      | BT\s+(?<tx>-?[\d.]+)\s+(?<ty>-?[\d.]+)\s+Td\s+(?<tstr>@@STR\d+@@)\s+Tj\s*ET
      | (?<hitam>[01](?:\.\d+)?)\s+g\b
      | (?<tutup>\bQ\b)
    /x';

    preg_match_all($pola, $isi, $temu, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

    // --- 3. Jalankan mesin keadaan --------------------------------------
    // Warna isi bawaan FPDF adalah hitam ("0 g"); warna itu berlaku sampai
    // diganti SetFillColor, dan teks memakai warna isi itu juga selama
    // FPDF tidak perlu menuliskan warna teks secara eksplisit.
    $warna     = [0.0, 0.0, 0.0];
    $tumpukan  = [];
    $peristiwa = [];

    foreach ($temu as $m) {
        $scope = $m['scope'] ?? null;
        $ir    = $m['ir']    ?? null;
        $kx    = $m['kx']    ?? null;
        $tx    = $m['tx']    ?? null;
        $hitam = $m['hitam'] ?? null;
        $tutup = $m['tutup'] ?? null;

        if ($scope !== null) {
            // Scope "q <warna> rg": warna teks untuk sel ini saja.
            $tumpukan[] = $warna;
            $warna = [(float) $m['sr'], (float) $m['sg'], (float) $m['sb']];
            continue;
        }

        if (($m['scopeG'] ?? null) !== null) {
            // Scope "q 0 g": warna teks hitam.
            $tumpukan[] = $warna;
            $warna = [0.0, 0.0, 0.0];
            continue;
        }

        if ($ir !== null) {
            // Warna isi (hasil SetFillColor).
            $warna = [(float) $m['ir'], (float) $m['ig'], (float) $m['ib']];
            continue;
        }

        if ($kx !== null) {
            // Sel berlatar: "x y w h re f|B". Tinggi FPDF selalu negatif
            // (sumbu y PDF tumbuh ke atas), jadi dinormalkan di sini.
            $x = (float) $m['kx'];
            $y = (float) $m['ky'];
            $w = (float) $m['kw'];
            $h = (float) $m['kh'];
            $peristiwa[] = [
                'tipe'  => 'kotak',
                'x'     => $x,
                'y'     => $y,
                'x1'    => min($x, $x + $w),
                'x2'    => max($x, $x + $w),
                'y1'    => min($y, $y + $h),
                'y2'    => max($y, $y + $h),
                'warna' => $warna,
                't'     => '',
            ];
            continue;
        }

        if ($tx !== null) {
            $peristiwa[] = [
                'tipe'  => 'teks',
                'x'     => (float) $m['tx'],
                'y'     => (float) $m['ty'],
                'x1'    => 0.0,
                'x2'    => 0.0,
                'y1'    => 0.0,
                'y2'    => 0.0,
                'warna' => $warna,
                't'     => ambilTeksPdf($string, (string) $m['tstr']),
            ];
            continue;
        }

        if ($hitam !== null) {
            $warna = [0.0, 0.0, 0.0];
            continue;
        }

        if ($m['tutup'] !== null) {
            // Scope "q ... Q" ditutup: kembali ke warna sebelumnya.
            $warna = array_pop($tumpukan) ?? [0.0, 0.0, 0.0];
            continue;
        }
    }

    return $peristiwa;
}

/**
 * Ambil isi teks dari penanda string literal "@@STR<n>@@".
 */
function ambilTeksPdf(array $string, string $penanda): string
{
    if (!preg_match('/@@STR(\d+)@@/', $penanda, $m)) {
        return '';
    }

    $asli = $string[(int) $m[1]] ?? '';
    $asli = substr($asli, 1, -1); // buang tanda kurung pembuka/penutup

    return lepasEscape($asli);
}

// --- Pemeriksaan -----------------------------------------------------------
$violasi   = [];
$jumlahTeks = 0;

// Margin cetak aplikasi: 12 mm kiri dan kanan.
$kiri  = 34.02;
$kanan = $lebarHalaman - 34.02;
$toleransi = 0.75;

foreach ($halaman as $no => $nomorObj) {
    $isi = $stream[$nomorObj] ?? '';
    $ura = uraiHalaman($isi);

    $teks  = $ura['teks'];
    $kotak = $ura['kotak'];
    $garis = $ura['garis'];
    $jumlahTeks += count($teks);

    // Batas kolom per baris: tepi kotak sel dan garis kisi vertikal.
    $batas = [];
    foreach ($kotak as $k) {
        $batas[] = ['x' => $k['x'],             'min' => min($k['y'], $k['y'] + $k['h']), 'max' => max($k['y'], $k['y'] + $k['h'])];
        $batas[] = ['x' => $k['x'] + $k['w'],   'min' => min($k['y'], $k['y'] + $k['h']), 'max' => max($k['y'], $k['y'] + $k['h'])];
    }
    foreach ($garis as $g) {
        if (abs($g['x1'] - $g['x2']) < 0.01) {
            $batas[] = ['x' => $g['x1'], 'min' => min($g['y1'], $g['y2']), 'max' => max($g['y1'], $g['y2'])];
        }
    }

    foreach ($teks as $t) {
        $lebar = lebarTeks($t['t'], $baseFont[$t['font']] ?? 'Helvetica', (float) $t['size']);
        $x0 = $t['x'];
        $x1 = $t['x'] + $lebar;

        // (1) Teks di dalam area cetak.
        if ($x0 < $kiri - $toleransi || $x1 > $kanan + $toleransi) {
            $violasi[] = sprintf(
                'halaman %d: teks keluar area cetak (x=%.1f..%.1f): "%s"',
                $no + 1,
                $x0,
                $x1,
                substr($t['t'], 0, 40)
            );
        }

        // (2) Teks tidak boleh melewati batas kolomnya.
        //     (4) Garis dasar harus berada di dalam pita baris yang memuatnya.
        // Batas yang memuat garis dasar teks = tepi sel pada baris itu.
        $batasBaris = [];
        foreach ($batas as $b) {
            if ($b['min'] - 0.5 <= $t['y'] && $t['y'] <= $b['max'] + 0.5) {
                $batasBaris[] = $b;
            }
        }
        usort($batasBaris, static fn($a, $b) => $a['x'] <=> $b['x']);

        $kiriKolom  = null;
        $kananKolom = null;
        foreach ($batasBaris as $b) {
            if ($b['x'] <= $x0 + 0.5) {
                $kiriKolom = $b;
                continue;
            }
            $kananKolom = $b;
            break;
        }

        if ($kananKolom !== null && $x1 > $kananKolom['x'] + $toleransi) {
            $violasi[] = sprintf(
                'halaman %d: teks melewati kolomnya (x1=%.1f > kolom=%.1f): "%s"',
                $no + 1,
                $x1,
                $kananKolom['x'],
                substr($t['t'], 0, 40)
            );
        }

        $pita = null;
        if ($kiriKolom !== null && $kananKolom !== null) {
            $pita = [max($kiriKolom['min'], $kananKolom['min']), min($kiriKolom['max'], $kananKolom['max'])];
        } elseif ($kiriKolom !== null) {
            $pita = [$kiriKolom['min'], $kiriKolom['max']];
        }
        if ($pita !== null && ($t['y'] < $pita[0] - 0.5 || $t['y'] > $pita[1] + 0.5)) {
            $violasi[] = sprintf(
                'halaman %d: garis dasar teks di luar pita baris (y=%.1f, pita=%.1f..%.1f): "%s"',
                $no + 1,
                $t['y'],
                $pita[0],
                $pita[1],
                substr($t['t'], 0, 40)
            );
        }
    }

    // (3) Teks pada satu garis dasar tidak boleh bertumpuk.
    $perBaris = [];
    foreach ($teks as $t) {
        $lebar = lebarTeks($t['t'], $baseFont[$t['font']] ?? 'Helvetica', (float) $t['size']);
        $perBaris[(string) round($t['y'], 1)][] = [$t['x'], $t['x'] + $lebar, $t['t']];
    }
    foreach ($perBaris as $y => $item) {
        usort($item, static fn($a, $b) => $a[0] <=> $b[0]);
        for ($i = 1; $i < count($item); $i++) {
            if ($item[$i][0] < $item[$i - 1][1] - 0.5) {
                $violasi[] = sprintf(
                    'halaman %d: dua teks bertumpuk pada y=%.1f ("%s" dan "%s")',
                    $no + 1,
                    $y,
                    substr($item[$i - 1][2], 0, 25),
                    substr($item[$i][2], 0, 25)
                );
            }
        }
    }

    // (5) Garis kisi tidak keluar area cetak dan tidak melewati halaman.
    foreach ($garis as $g) {
        foreach ([[$g['x1'], $g['y1']], [$g['x2'], $g['y2']]] as $titik) {
            if ($titik[0] < $kiri - 1 || $titik[0] > $kanan + 1 || $titik[1] < -1 || $titik[1] > $tinggiHalaman + 1) {
                $violasi[] = sprintf(
                    'halaman %d: garis kisi keluar area (%.1f,%.1f)',
                    $no + 1,
                    $titik[0],
                    $titik[1]
                );
                break;
            }
        }
    }

    // (6) Teks putih tanpa sel berlatar tidak terlihat.
    foreach (periksaTeksPutih($isi) as $v) {
        $violasi[] = sprintf('halaman %d: %s', $no + 1, $v);
    }
}

printf("berkas    : %s\n", $file);
printf("halaman   : %d\n", count($halaman));
printf("ukuran    : %.1f x %.1f titik\n", $lebarHalaman, $tinggiHalaman);
printf("jumlah teks: %d\n", $jumlahTeks);
printf("pelanggaran: %d\n", count($violasi));

if ($violasi) {
    echo "PELANGGARAN:\n";
    foreach ($violasi as $v) {
        echo "  - $v\n";
    }
    exit(1);
}

echo "OK\n";
exit(0);
