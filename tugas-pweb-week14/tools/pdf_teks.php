<?php
/**
 * Ambil teks dari berkas PDF hasil FPDF.
 *
 * Dipakai pengujian otomatis untuk memeriksa isi PDF (jumlah baris, kop,
 * nomor halaman) tanpa bergantung pada pembaca PDF eksternal.
 *
 * Cara pakai: php tools/pdf_teks.php <berkas.pdf>
 * Setiap potongan teks dicetak satu baris.
 */

$file = $argv[1] ?? '';
$data = @file_get_contents($file);

if ($data === false) {
    fwrite(STDERR, "Gagal membaca berkas: $file\n");
    exit(1);
}

// Kumpulkan seluruh stream (di-inflate bila dikompresi).
$stream = '';
if (preg_match_all('/(\d+) 0 obj\s*<<([^>]*)>>\s*stream\r?\n/', $data, $temu, PREG_SET_ORDER)) {
    foreach ($temu as $t) {
        $mulai = strpos($data, $t[0]) + strlen($t[0]);
        $akhir = strpos($data, 'endstream', $mulai);
        if ($akhir === false) {
            continue;
        }
        $isi = substr($data, $mulai, $akhir - $mulai);

        if (strpos($t[2], '/FlateDecode') !== false) {
            $inflate = @gzuncompress($isi);
            if ($inflate === false) {
                continue;
            }
            $isi = $inflate;
        }
        $stream .= $isi;
    }
}

// Teks yang dicetak lewat operator Tj.
if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*Tj/', $stream, $teks)) {
    foreach ($teks[1] as $baris) {
        echo str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $baris), "\n";
    }
}
