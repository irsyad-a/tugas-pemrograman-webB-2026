<?php
/**
 * PDF — Daftar Pendaftar.
 *
 * Memakai filter yang sama dengan halaman admin/laporan.php sehingga
 * angka baris di PDF sama dengan angka di layar.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/laporan.php';
require_once __DIR__ . '/../../includes/pdf.php';

requireRole('admin', 'panitia', 'verifikator');

$filter  = laporanFilters();
$jurusan = laporanJurusan();

// Urutan baris; whitelist agar tidak ada input liar.
$urut = (string) ($_GET['urut'] ?? 'pendaftaran');
if (!in_array($urut, ['pendaftaran', 'nama', 'tanggal'], true)) {
    $urut = 'pendaftaran';
}
$rows = laporanPendaftaran($filter, $urut, LAPORAN_MAX_BARIS);
$total = laporanHitungPendaftaran($filter);

$pdf = new PdfReport('Laporan Daftar Pendaftar', laporanDeskripsi($filter, $jurusan));
$pdf->setTableColumns([
    ['label' => 'No',              'width' => 12, 'align' => 'C'],
    ['label' => 'No. Pendaftaran', 'width' => 38, 'align' => 'L'],
    ['label' => 'Nama Lengkap',    'width' => 74, 'align' => 'L'],
    ['label' => 'NISN',            'width' => 26, 'align' => 'C'],
    ['label' => 'Jurusan',         'width' => 62, 'align' => 'L'],
    ['label' => 'Status',          'width' => 30, 'align' => 'C'],
    ['label' => 'Tgl Daftar',      'width' => 31, 'align' => 'C'],
]);

foreach ($rows as $i => $r) {
    $pdf->drawTableRow([
        (string) ($i + 1),
        $r['no_pendaftaran'],
        $r['nama_lengkap'],
        $r['nisn'] ?: '-',
        $r['kode_jurusan'] . ' - ' . $r['nama_jurusan'],
        $r['status'],
        date('d-m-Y', strtotime($r['tanggal_daftar'])),
    ]);
}

if (!$rows) {
    $pdf->sectionTitle('Tidak ada data pendaftaran untuk filter tersebut.');
} elseif ($total > count($rows)) {
    $pdf->note(
        'Catatan: daftar dipangkas pada batas ' . LAPORAN_MAX_BARIS . ' baris. '
        . 'Total data yang cocok dengan filter: ' . $total . ' data. '
        . 'Sempitkan filter untuk melihat seluruh data.'
    );
}

$mode = (string) ($_GET['mode'] ?? '');
$dest = in_array($mode, ['preview', 'pratinjau'], true) ? 'I' : 'D';

$pdf->send($dest, 'daftar-pendaftar-' . $filter['tahun_ajaran'] . '.pdf');
