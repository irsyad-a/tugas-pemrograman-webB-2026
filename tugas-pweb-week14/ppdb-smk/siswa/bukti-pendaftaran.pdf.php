<?php
/**
 * PDF — Bukti pendaftaran untuk siswa.
 *
 * Identitas siswa diambil dari session, bukan dari parameter URL, sehingga
 * siswa tidak bisa mengunduh bukti pendaftaran siswa lain.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pdf.php';

requireSiswa();

$db   = getDB();
$user = currentUser();

// Biodata siswa pemilik session.
$siswaStmt = $db->prepare("
    SELECT id_siswa, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir,
           agama, alamat, asal_sekolah, no_hp
      FROM siswa
     WHERE id_user = ?
");
$siswaStmt->execute([$user['id_user']]);
$siswa = $siswaStmt->fetch();

if (!$siswa) {
    http_response_code(404);
    exit('Data biodata siswa tidak ditemukan.');
}

// Pendaftaran milik siswa tersebut pada tahun ajaran aktif.
$pendStmt = $db->prepare("
    SELECT p.no_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
           j.kode_jurusan, j.nama_jurusan
      FROM pendaftaran p
      JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     WHERE p.id_siswa = ? AND p.tahun_ajaran = ?
");
$pendStmt->execute([$siswa['id_siswa'], APP_TAHUN_AJARAN]);
$pend = $pendStmt->fetch();

if (!$pend) {
    http_response_code(404);
    exit('Belum ada pendaftaran untuk tahun ajaran ' . APP_TAHUN_AJARAN . '.');
}

$pdf = new PdfReport(
    'Bukti Pendaftaran Peserta Didik Baru',
    'Tahun Ajaran ' . APP_TAHUN_AJARAN,
    'P'
);

$pdf->setTableColumns([
    ['label' => 'Keterangan', 'width' => 60, 'align' => 'L'],
    ['label' => 'Isi',        'width' => 120, 'align' => 'L'],
]);

$baris = [
    ['Nomor Pendaftaran', $pend['no_pendaftaran']],
    ['Nama Lengkap', $siswa['nama_lengkap']],
    ['NISN', $siswa['nisn'] ?: '-'],
    ['Jenis Kelamin', $siswa['jenis_kelamin']],
    ['Tempat, Tanggal Lahir', ($siswa['tempat_lahir'] ?: '-') . ', ' . ($siswa['tanggal_lahir'] ? date('d-m-Y', strtotime($siswa['tanggal_lahir'])) : '-')],
    ['Agama', $siswa['agama'] ?: '-'],
    ['Alamat', $siswa['alamat'] ?: '-'],
    ['Asal Sekolah', $siswa['asal_sekolah'] ?: '-'],
    ['Nomor HP', $siswa['no_hp'] ?: '-'],
    ['Jurusan yang Dipilih', $pend['kode_jurusan'] . ' - ' . $pend['nama_jurusan']],
    ['Tahun Ajaran', $pend['tahun_ajaran']],
    ['Status Pendaftaran', $pend['status']],
    ['Tanggal Pendaftaran', date('d-m-Y', strtotime($pend['tanggal_daftar']))],
];

foreach ($baris as [$label, $nilai]) {
    $pdf->drawTableRow([$label, $nilai]);
}

$pdf->SetY($pdf->GetY() + 4);
$pdf->SetFont('Helvetica', 'I', 8);
$pdf->SetTextColor(83, 104, 135);
$pdf->MultiCell(180, 4, 'Bukti ini dicetak otomatis oleh sistem PPDB Online SMK Nusantara dan sah tanpa tanda tangan basah.', 0, 'L');

$pdf->signatureBlock('Kepala SMK Nusantara');

$mode = (string) ($_GET['mode'] ?? '');
$dest = in_array($mode, ['preview', 'pratinjau'], true) ? 'I' : 'D';

$pdf->send($dest, 'bukti-pendaftaran-' . $pend['no_pendaftaran'] . '.pdf');
