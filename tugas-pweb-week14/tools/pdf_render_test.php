<?php
/**
 * Render contoh PDF untuk pemeriksaan pagination tanpa database.
 *
 * Menghasilkan tiga berkas:
 * - tabel.pdf     : satu tabel panjang (memaksa beberapa halaman)
 * - multi.pdf     : beberapa tabel dengan judul bagian (mirip statistik)
 * - bukti.pdf     : dokumen portrait satu halaman (mirip bukti pendaftaran)
 *
 * Baris tabel memakai penanda "MARKERxxxx" pada baris pertama sel nama dan
 * kata "Pembungkusan" pada baris lanjutannya. Bila ada baris yang terbelah
 * antarhalaman, kedua penanda itu akan menghitung berbeda per halaman
 * (diperiksa oleh tools/pdf_verify.php).
 *
 * Cara pakai: php tools/pdf_render_test.php [direktori-keluaran]
 */

require_once __DIR__ . '/../ppdb-smk/includes/pdf.php';

$dir = $argv[1] ?? (sys_get_temp_dir() . '/pdf-render-test');
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$jumlahBaris = (int) ($argv[2] ?? 260);

$kolomPendaftaran = [
    ['label' => 'No',              'width' => 12, 'align' => 'C'],
    ['label' => 'No. Pendaftaran', 'width' => 38, 'align' => 'L'],
    ['label' => 'Nama Lengkap',    'width' => 74, 'align' => 'L'],
    ['label' => 'NISN',            'width' => 26, 'align' => 'C'],
    ['label' => 'Jurusan',         'width' => 62, 'align' => 'L'],
    ['label' => 'Status',          'width' => 30, 'align' => 'C'],
    ['label' => 'Tgl Daftar',      'width' => 31, 'align' => 'C'],
];

// --- 1. Tabel panjang ------------------------------------------------------
$pdf = new PdfReport('Laporan Daftar Pendaftar', 'Tahun Ajaran ' . APP_TAHUN_AJARAN);
$pdf->setTableColumns($kolomPendaftaran);

for ($i = 1; $i <= $jumlahBaris; $i++) {
    $pdf->drawTableRow([
        (string) $i,
        sprintf('PPDB-2026-%04d', $i),
        sprintf('MARKER%04d Nama Panjang Sekali Untuk Menguji Pembungkusan', $i),
        '32165487' . str_pad((string) ($i % 100), 2, '0', STR_PAD_LEFT),
        'Teknik Komputer dan Jaringan',
        'Diverifikasi',
        '15-07-2026',
    ]);
}
$pdf->signatureBlock();
$pdf->Output('F', $dir . '/tabel.pdf');

// --- 2. Beberapa tabel dalam satu dokumen ----------------------------------
$pdf2 = new PdfReport('Laporan Rekapitulasi Pendaftaran', 'Tahun Ajaran ' . APP_TAHUN_AJARAN . '   |   Status: seluruh status');
$pdf2->sectionTitle('A. Rekapitulasi per Jurusan');
$pdf2->setTableColumns([
    ['label' => 'Jurusan',    'width' => 90, 'align' => 'L'],
    ['label' => 'Kuota',      'width' => 28, 'align' => 'C'],
    ['label' => 'Daftar',     'width' => 32, 'align' => 'C'],
    ['label' => 'Diterima',   'width' => 38, 'align' => 'C'],
    ['label' => 'Ditolak',    'width' => 38, 'align' => 'C'],
    ['label' => 'Sisa Kuota', 'width' => 47, 'align' => 'C'],
]);
for ($i = 1; $i <= 40; $i++) {
    $pdf2->drawTableRow([
        sprintf('MARKER%04d Jurusan Nomor ' . $i . ' dengan Nama Panjang Untuk Menguji Pembungkusan', $i),
        '36', '40', '12', '3', '24',
    ]);
}

$pdf2->sectionTitle('B. Rekapitulasi per Status');
$pdf2->setTableColumns([
    ['label' => 'Status',     'width' => 120, 'align' => 'L'],
    ['label' => 'Jumlah',     'width' => 70,  'align' => 'C'],
    ['label' => 'Persentase', 'width' => 83,  'align' => 'C'],
]);
foreach (['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'] as $s) {
    $pdf2->drawTableRow([$s, '25', '25,0%']);
}

$pdf2->sectionTitle('C. Ringkasan');
$pdf2->setTableColumns([
    ['label' => 'Keterangan', 'width' => 180, 'align' => 'L'],
    ['label' => 'Jumlah',     'width' => 93,  'align' => 'C'],
]);
$pdf2->drawTableRow(['Total pendaftar', '100']);
$pdf2->drawTableRow(['Diterima', '25']);
$pdf2->signatureBlock();
$pdf2->Output('F', $dir . '/multi.pdf');

// --- 3. Dokumen portrait satu halaman --------------------------------------
$pdf3 = new PdfReport('Bukti Pendaftaran Peserta Didik Baru', 'Tahun Ajaran ' . APP_TAHUN_AJARAN, 'P');
$pdf3->setTableColumns([
    ['label' => 'Keterangan', 'width' => 60,  'align' => 'L'],
    ['label' => 'Isi',        'width' => 120, 'align' => 'L'],
]);
$baris = [
    ['Nomor Pendaftaran', 'PPDB-2026-0001'],
    ['Nama Lengkap', 'Siti Nurhaliza binti Muhammad Abdullah'],
    ['NISN', '3216548790'],
    ['Alamat', 'Jl. Contoh Nomor 1, RT 005 RW 003, Kel_overrideplaceholder, Kecamatan Gambir, Jakarta Pusat, DKI Jakarta 10110'],
];
foreach ($baris as [$label, $nilai]) {
    $pdf3->drawTableRow([$label, $nilai]);
}
$pdf3->signatureBlock('Kepala SMK Nusantara');
$pdf3->Output('F', $dir . '/bukti.pdf');

foreach (['tabel.pdf', 'multi.pdf', 'bukti.pdf'] as $f) {
    $path = $dir . '/' . $f;
    printf("%-12s %7d byte  %s\n", $f, filesize($path), substr(file_get_contents($path), 0, 5));
}
