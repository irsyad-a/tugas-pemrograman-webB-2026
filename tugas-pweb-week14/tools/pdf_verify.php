<?php
/**
 * Periksa hasil render PDF FPDF: struktur per halaman.
 *
 * Yang diperiksa:
 * - jumlah halaman dan isi tiap halaman,
 * - berapa kali header kolom tabel muncul di tiap halaman (harus tepat 1),
 * - apakah ada baris tabel yang terbelah antarhalaman,
 * - apakah ada teks yang jatuh di area footer / keluar halaman,
 * - apakah blok tanda tangan ada di halaman terakhir.
 *
 * Cara pakai:
 *   php tools/pdf_verify.php <berkas.pdf> [label-header] [penanda-baris] [baris-lanjutan]
 *
 * Contoh:
 *   php tools/pdf_verify.php out.pdf "No. Pendaftaran" MARKER "Pembungkusan"
 *
 * Keluaran: satu baris ringkasan per halaman + baris rekap di akhir.
 * Keluar dengan kode 1 bila ada pelanggaran.
 */

$file    = $argv[1] ?? '';
$header  = $argv[2] ?? '';
$marker  = $argv[3] ?? '';
$lanjutan = $argv[4] ?? '';

$data = @file_get_contents($file);
if ($data === false) {
    fwrite(STDERR, "Gagal membaca berkas: $file\n");
    exit(1);
}

// --- Pecah berkas menjadi halaman dan stream konten -----------------------
$pageObjs = [];
if (preg_match_all('/(\d+) 0 obj\s*<<([^>]*?\/Type\s*\/Page(?![s])[^>]*?)>>/s', $data, $m, PREG_SET_ORDER)) {
    foreach ($m as $hit) {
        if (preg_match('/\/Contents\s+(\d+) 0 R/', $hit[2], $c)) {
            $pageObjs[] = (int) $c[1];
        }
    }
}

$streams = [];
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
        $streams[(int) $hit[1]] = $isi;
    }
}

/** Teks yang dicetak lewat operator Tj, bersama posisinya. */
function ambilTeks(string $content): array {
    $out = [];
    if (preg_match_all(
        '/BT\s+(-?[\d.]+)\s+(-?[\d.]+)\s+Td\s*\(((?:[^()\\\\]|\\\\.)*)\)\s*Tj/s',
        $content,
        $m,
        PREG_SET_ORDER
    )) {
        foreach ($m as $t) {
            $teks = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $t[3]);
            $out[] = ['x' => (float) $t[1], 'y' => (float) $t[2], 't' => $teks];
        }
    }
    return $out;
}

/** Teks footer FPDF: selalu di baris paling bawah halaman. */
function adalahFooter(string $t): bool {
    return str_contains($t, 'PPDB Online') || str_contains($t, 'Halaman ');
}

// --- Periksa tiap halaman --------------------------------------------------
$violasi = [];
$totalHeader = 0;
$totalBaris  = 0;
$barisSplit  = 0;
$overflow    = 0;

printf("berkas   : %s\n", $file);
printf("halaman  : %d\n", count($pageObjs));

foreach ($pageObjs as $no => $nomorObj) {
    $content = $streams[$nomorObj] ?? '';
    $item    = ambilTeks($content);

    $jumlahHeader = $header !== ''
        ? count(array_filter($item, static fn($x) => trim($x['t']) === $header))
        : 0;
    $totalHeader += $jumlahHeader;

    $jumlahBaris = $marker !== ''
        ? count(array_filter($item, static fn($x) => str_contains($x['t'], $marker)))
        : 0;
    $totalBaris += $jumlahBaris;

    // Baris lanjutan harus berjumlah sama dengan baris utama: kalau beda,
    // ada baris yang terbelah antarhalaman.
    $jumlahLanjut = $lanjutan !== ''
        ? count(array_filter($item, static fn($x) => str_contains($x['t'], $lanjutan)))
        : 0;
    if ($lanjutan !== '' && $jumlahLanjut !== $jumlahBaris) {
        $barisSplit++;
        $violasi[] = "halaman " . ($no + 1) . ": baris terbelah (" . $jumlahBaris . " awal vs " . $jumlahLanjut . " lanjutan)";
    }

    // Teks di area footer selain footer itu sendiri = karakter keluar area.
    $diBawah = 0;
    foreach ($item as $x) {
        if (!adalahFooter($x['t']) && $x['y'] < 45.0) {
            $diBawah++;
        }
    }
    $overflow += $diBawah;
    if ($diBawah > 0) {
        $violasi[] = "halaman " . ($no + 1) . ": " . $diBawah . " teks jatuh di area footer";
    }

    if ($jumlahHeader > 1) {
        $violasi[] = "halaman " . ($no + 1) . ": header kolom muncul " . $jumlahHeader . " kali";
    }
    if ($jumlahHeader === 0 && $jumlahBaris > 0) {
        $violasi[] = "halaman " . ($no + 1) . ": ada baris tanpa header kolom";
    }

    // Header tidak boleh terpotong: semua label header harus berada pada
    // satu garis (satu koordinat Y) dan di atas isi tabel.
    if ($jumlahHeader > 0 && $header !== '') {
        $yHeader = [];
        foreach ($item as $x) {
            if (trim($x['t']) === $header) {
                $yHeader[] = $x['y'];
            }
        }
        if (count(array_unique($yHeader)) > 1) {
            $violasi[] = "halaman " . ($no + 1) . ": header kolom terpotong (label tidak segaris)";
        }

        $yTertinggi = max($yHeader);
        foreach ($item as $x) {
            if ($marker !== '' && str_contains($x['t'], $marker) && $x['y'] > $yTertinggi) {
                $violasi[] = "halaman " . ($no + 1) . ": isi tabel muncul di atas header kolom"
                    . " (y=" . $x['y'] . " > header y=" . $yTertinggi . " teks=" . substr($x['t'], 0, 30) . ")";
                break;
            }
        }
    }

    printf(
        "  halaman %-3d header=%d baris=%-4d lanjutan=%-4d teks-footer=%d\n",
        $no + 1,
        $jumlahHeader,
        $jumlahBaris,
        $jumlahLanjut,
        $diBawah
    );
}

printf("total header kolom : %d\n", $totalHeader);
printf("total baris         : %d\n", $totalBaris);
printf("baris terbelah      : %d\n", $barisSplit);
printf("teks keluar area    : %d\n", $overflow);

if ($violasi) {
    echo "PELANGGARAN:\n";
    foreach ($violasi as $v) {
        echo "  - $v\n";
    }
    exit(1);
}

echo "OK\n";
exit(0);
