<?php
/**
 * PDF — Data Siswa.
 *
 * Memakai filter yang sama dengan halaman admin/laporan.php.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/laporan.php';
require_once __DIR__ . '/../../includes/pdf.php';

requireRole('admin', 'panitia', 'verifikator');

$filter  = laporanFilters();
$jurusan = laporanJurusan();
$rows    = laporanSiswa($filter, LAPORAN_MAX_BARIS);
$total   = laporanHitungSiswa($filter);

$pdf = new PdfReport('Laporan Data Siswa', laporanDeskripsi($filter, $jurusan));
$pdf->setTableColumns([
    ['label' => 'No',             'width' => 12, 'align' => 'C'],
    ['label' => 'NISN',           'width' => 28, 'align' => 'C'],
    ['label' => 'Nama Lengkap',   'width' => 85, 'align' => 'L'],
    ['label' => 'Jenis Kelamin',  'width' => 24, 'align' => 'C'],
    ['label' => 'Asal Sekolah',   'width' => 85, 'align' => 'L'],
    ['label' => 'Status PPDB',    'width' => 39, 'align' => 'C'],
]);

foreach ($rows as $i => $r) {
    $pdf->drawTableRow([
        (string) ($i + 1),
        $r['nisn'] ?: '-',
        $r['nama_lengkap'],
        $r['jenis_kelamin'],
        $r['asal_sekolah'] ?: '-',
        $r['status_pend'] ?: 'Belum mendaftar',
    ]);
}

if (!$rows) {
    $pdf->sectionTitle('Tidak ada data siswa untuk filter tersebut.');
} elseif ($total > count($rows)) {
    $pdf->note(
        'Catatan: daftar dipangkas pada batas ' . LAPORAN_MAX_BARIS . ' baris. '
        . 'Total data yang cocok dengan filter: ' . $total . ' data. '
        . 'Sempitkan filter untuk melihat seluruh data.'
    );
}

$mode = (string) ($_GET['mode'] ?? '');
$dest = in_array($mode, ['preview', 'pratinjau'], true) ? 'I' : 'D';

$pdf->send($dest, 'data-siswa-' . $filter['tahun_ajaran'] . '.pdf');
