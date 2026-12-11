<?php
/**
 * PDF — Rekapitulasi pendaftaran.
 *
 * Cakupannya mengikuti filter tahun ajaran, jurusan, dan pencarian. Filter
 * status tidak dipakai di sini: rincian "per status" akan jadi tidak
 * bermakna bila hanya satu status yang dihitung (R5).
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/laporan.php';
require_once __DIR__ . '/../../includes/pdf.php';

requireRole('admin', 'panitia', 'verifikator');

$filter  = laporanFilterLuas(laporanFilters());
$jurusan = laporanJurusan();
$rows    = laporanPendaftaran($filter);
$rekap   = laporanRekap($rows, $jurusan);

$pdf = new PdfReport('Laporan Rekapitulasi Pendaftaran', laporanDeskripsi($filter, $jurusan) . '   |   Status: seluruh status');

$persen = static function (int $jumlah, int $total): string {
    return $total > 0 ? number_format($jumlah / $total * 100, 1, ',', '.') . '%' : '0,0%';
};

// --- Tabel 1: per jurusan -----------------------------------------
$pdf->sectionTitle('A. Rekapitulasi per Jurusan');
$pdf->setTableColumns([
    ['label' => 'Jurusan',    'width' => 90, 'align' => 'L'],
    ['label' => 'Kuota',      'width' => 28, 'align' => 'C'],
    ['label' => 'Daftar',     'width' => 32, 'align' => 'C'],
    ['label' => 'Diterima',   'width' => 38, 'align' => 'C'],
    ['label' => 'Ditolak',    'width' => 38, 'align' => 'C'],
    ['label' => 'Sisa Kuota', 'width' => 47, 'align' => 'C'],
]);

foreach ($rekap['jurusan'] as $j) {
    $pdf->drawTableRow([
        $j['kode'] . ' - ' . $j['nama'],
        (string) $j['kuota'],
        (string) $j['daftar'],
        (string) $j['diterima'],
        (string) $j['ditolak'],
        (string) $j['sisa'],
    ]);
}

// --- Tabel 2: per status ------------------------------------------
$pdf->sectionTitle('B. Rekapitulasi per Status');
$pdf->setTableColumns([
    ['label' => 'Status',      'width' => 120, 'align' => 'L'],
    ['label' => 'Jumlah',      'width' => 70,  'align' => 'C'],
    ['label' => 'Persentase',  'width' => 83,  'align' => 'C'],
]);

foreach ($rekap['status'] as $s => $n) {
    $pdf->drawTableRow([
        $s,
        (string) $n,
        $persen((int) $n, (int) $rekap['total']),
    ]);
}

// --- Tabel 3: per jenis kelamin -----------------------------------
$pdf->sectionTitle('C. Rekapitulasi per Jenis Kelamin');
$pdf->setTableColumns([
    ['label' => 'Jenis Kelamin', 'width' => 120, 'align' => 'L'],
    ['label' => 'Jumlah',        'width' => 70,  'align' => 'C'],
    ['label' => 'Persentase',    'width' => 83,  'align' => 'C'],
]);

foreach ($rekap['jk'] as $jk => $n) {
    $pdf->drawTableRow([
        $jk,
        (string) $n,
        $persen((int) $n, (int) $rekap['total']),
    ]);
}

// --- Ringkasan ----------------------------------------------------
$pdf->sectionTitle('D. Ringkasan');
$pdf->setTableColumns([
    ['label' => 'Keterangan', 'width' => 180, 'align' => 'L'],
    ['label' => 'Jumlah',     'width' => 93,  'align' => 'C'],
]);

$pdf->drawTableRow(['Total pendaftar', (string) $rekap['total']]);
$pdf->drawTableRow(['Diterima', (string) $rekap['status']['Diterima']]);
$pdf->drawTableRow(['Ditolak', (string) $rekap['status']['Ditolak']]);
$pdf->drawTableRow(['Menunggu verifikasi', (string) $rekap['status']['Menunggu']]);

$pdf->signatureBlock();

$mode = (string) ($_GET['mode'] ?? '');
$dest = in_array($mode, ['preview', 'pratinjau'], true) ? 'I' : 'D';

$pdf->send($dest, 'rekapitulasi-' . $filter['tahun_ajaran'] . '.pdf');
