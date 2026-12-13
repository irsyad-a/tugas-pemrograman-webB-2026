<?php
/**
 * Uji mandiri untuk tools/pdf_geom.php.
 *
 * Menghasilkan beberapa berkas PDF:
 * - rusak.pdf  : teks meluber melewati kolomnya dan dua teks bertumpuk.
 * - benar.pdf  : tata letak rapi.
 * - font.pdf   : memakai seluruh 14 font inti FPDF; pemeriksa tidak boleh
 *                gagal memuat font dan tidak boleh salah menghitung lebarnya.
 * - tepi.pdf   : teks mampir di tepi kanan area cetak;Lebarnya harus
 *                dihitung dengan metrik font yang tepat.
 *
 * Pemeriksa geometri harus menandai berkas rusak dan menerima berkas benar.
 * Tanpa uji ini, "OK" dari pemeriksa tidak berarti apa-apa.
 *
 * Cara pakai:
 *   php tools/pdf_geom_selftest.php [direktori-keluaran]
 *   Keluar dengan kode 0 bila hasilnya sesuai harapan.
 */

require_once __DIR__ . '/../ppdb-smk/lib/fpdf/fpdf.php';

$dir = $argv[1] ?? (sys_get_temp_dir() . '/pdf-geom-selftest');
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

/**
 * Gambar tabel dengan batas kolom dan satu baris teks.
 *
 * @param int   $jumlahHuruf panjang teks sel pertama (jumlah huruf)
 * @param bool  $tumpuk      bila true, teks kedua ditumpuk di atas teks pertama
 */
function gambarTabel(string $namaBerkas, int $jumlahHuruf, bool $tumpuk): string {
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(12, 10, 12);
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', '', 9);

    $kiri      = 12.0;
    $lebarKolom = 40.0;

    // Baris judul kolom: kotak sel digambar FPDF sebagai "re B".
    $pdf->SetXY($kiri, 20);
    $pdf->SetFillColor(7, 89, 189);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell($lebarKolom, 6, 'Kolom', 1, 0, 'C', true);

    // Kisi tabel: garis vertikal di setiap batas kolom.
    $atas   = 26.0;
    $bawah = 40.0;
    foreach ([$kiri, $kiri + $lebarKolom, $kiri + $lebarKolom + 80] as $x) {
        $pdf->Line($x, $atas, $x, $bawah);
    }
    $pdf->Line($kiri, $bawah, $kiri + $lebarKolom + 80, $bawah);

    // Isi baris: teks mulai dari tepi kiri kolom.
    $pdf->SetTextColor(16, 43, 97);
    $pdf->SetXY($kiri + 1, $atas + 2);
    $pdf->Cell(0, 5, str_repeat('X', $jumlahHuruf), 0, 0, 'L');

    if ($tumpuk) {
        // Teks kedua ditumpuk persis di atas teks pertama.
        $pdf->SetXY($kiri + 1, $atas + 2);
        $pdf->Cell(0, 5, str_repeat('Y', $jumlahHuruf), 0, 0, 'L');
    }

    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/**
 * 14 font inti FPDF sebagai pasangan [family, style].
 *
 * @return array<int,array{0:string,1:string}>
 */
function daftarFontInti(): array {
    $daftar = [];
    foreach (['Helvetica', 'Times', 'Courier'] as $keluarga) {
        foreach (['', 'B', 'I', 'BI'] as $gaya) {
            $daftar[] = [$keluarga, $gaya];
        }
    }
    $daftar[] = ['Symbol', ''];
    $daftar[] = ['ZapfDingbats', ''];

    return $daftar;
}

/**
 * PDF yang memakai seluruh 14 font inti FPDF, satu baris per font.
 *
 * Pemeriksa harus memuat semua font itu tanpa gagal. Dulu pemeriksa memakai
 * gaya "BO" untuk Helvetica-BoldOblique, yang tidak dikenal FPDF, sehingga
 * pemeriksa berhenti dengan galat PHP.
 */
function gambarFont(string $namaBerkas): string {
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(12, 12, 12);
    $pdf->AddPage();

    $y = 20.0;
    foreach (daftarFontInti() as [$keluarga, $gaya]) {
        $pdf->SetFont($keluarga, $gaya, 9);
        $pdf->Text(12, $y, 'Akuntansi 0123456789');
        $y += 8;
    }

    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/**
 * PDF dengan satu teks mampir di tepi kanan area cetak.
 *
 * Lebar teks dihitung dengan metrik font yang benar (Times-BoldItalic),
 * sehingga teksnya tepat muat. Kalau pemeriksa salah memetakan gaya font,
 * lebarnya jadi lebih besar dan teks dilaporkan keluar area cetak.
 */
function gambarTepi(string $namaBerkas): string {
    $teks   = 'Akuntansi dan Keuangan';
    $ukuran = 9;

    // Lebar sebenarnya, diukur dengan FPDF.
    $ukur = new FPDF('P', 'mm', 'A4');
    $ukur->SetFont('Times', 'BI', $ukuran);
    $lebar = $ukur->GetStringWidth($teks);

    // Area cetak A4 dengan margin 12 mm: 12 mm .. 198 mm.
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(12, 12, 12);
    $pdf->AddPage();
    $pdf->SetFont('Times', 'BI', $ukuran);
    $pdf->Text(198 - 0.2 - $lebar, 20, $teks);

    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/**
 * PDF dengan teks putih tanpa sel berlatar (putih di atas putih).
 *
 * Ini rekonstruksi persis perilaku versi lama PdfReport: header tabel
 * menggambar sel berlatar biru dengan teks putih, lalu tidak memulihkan
 * warna teks. Baris data pertama ikut terwarnai putih, padahal selnya
 * tidak berlatar — sehingga baris itu tidak terlihat di kertas.
 *
 * Pemeriksa WAJIB menolak berkas ini.
 */
function gambarPutihTanpaLatar(string $namaBerkas): string {
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(12, 10, 12);
    $pdf->AddPage();

    $kiri   = 12.0;
    $lebar  = 40.0;

    // Header tabel: sel berlatar biru, teks putih.
    $pdf->SetXY($kiri, 20);
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetFillColor(7, 89, 189);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell($lebar, 6, 'No', 1, 0, 'C', true);

    // Baris data: PERMASALAHANNYA di sini. Warna teks masih putih
    // (versi lama tidak memulihkannya) dan selnya tidak berlatar.
    $pdf->SetXY($kiri, 26);
    $pdf->Cell($lebar, 6, '1', 0, 0, 'C');

    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/**
 * PDF dengan header putih di atas sel biru.
 *
 * Pemeriksa WAJIB menerima: teks putih di atas latar berwarna tetap
 * terlihat, jadi bukan pelanggaran.
 */
function gambarPutihDiAtasBiru(string $namaBerkas): string {
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(12, 10, 12);
    $pdf->AddPage();

    $pdf->SetXY(12, 20);
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetFillColor(7, 89, 189);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(40, 6, 'No', 1, 0, 'C', true);
    $pdf->SetXY(52, 20);
    $pdf->Cell(40, 6, 'Nama', 1, 0, 'C', true);

    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/**
 * PDF dengan teks gelap di atas kertas putih.
 *
 * Pemeriksa WAJIB menerima.
 */
function gambarGelapDiAtasPutih(string $namaBerkas): string {
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(12, 10, 12);
    $pdf->AddPage();

    $pdf->SetXY(12, 20);
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->SetTextColor(16, 43, 97);
    $pdf->Cell(40, 6, '1', 0, 0, 'C');
    $pdf->SetXY(52, 20);
    $pdf->Cell(40, 6, 'Siswa Contoh', 0, 0, 'L');

    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/**
 * PDF yang dibuat oleh class PdfReport aplikasi (kode yang sudah diperbaiki).
 *
 * Pemeriksa WAJIB menerima hasil ini: baris data pertama memakai teks
 * gelap di atas kertas putih.
 */
function gambarLaporanAplikasi(string $namaBerkas): string {
    require_once __DIR__ . '/../ppdb-smk/includes/pdf.php';

    $pdf = new PdfReport('Laporan Daftar Pendaftar', 'Uji mandiri pemeriksa geometri');
    $pdf->setTableColumns([
        ['label' => 'No',           'width' => 12, 'align' => 'C'],
        ['label' => 'Nama Lengkap', 'width' => 60, 'align' => 'L'],
        ['label' => 'NISN',         'width' => 30, 'align' => 'C'],
    ]);
    $pdf->drawTableRow(['1', 'Siswa Uji Geometri', '1234567890']);
    $pdf->drawTableRow(['2', 'Siswa Uji Geometri Dua', '1234567891']);

    // Kirim ke berkas: 'F' = tulis ke file lokal.
    $pdf->Output('F', $namaBerkas);

    return $namaBerkas;
}

/** Jalankan pemeriksa geometri; kembalikan kode keluar dan keluarannya. */
function jalankanPemeriksa(string $berkas): array {
    $perintah = '"' . PHP_BINARY . '" "' . __DIR__ . '/pdf_geom.php" ' . escapeshellarg($berkas) . ' 2>&1';
    $baris = [];
    $kode  = 0;
    exec($perintah, $baris, $kode);

    return [$kode, implode("\n", $baris)];
}

$rusak = gambarTabel($dir . '/rusak.pdf', 60, true);
$benar = gambarTabel($dir . '/benar.pdf', 12, false);
$font  = gambarFont($dir . '/font.pdf');
$tepi  = gambarTepi($dir . '/tepi.pdf');

$gagal = 0;

[$kode, $keluar] = jalankanPemeriksa($rusak);
if ($kode === 1 && str_contains($keluar, 'PELANGGARAN')) {
    printf("LULUS: pemeriksa geometri menemukan pelanggaran pada tata letak rusak\n");
} else
{
    $gagal++;
    printf("GAGAL: pemeriksa geometri tidak menemukan pelanggaran pada tata letak rusak (kode=%d)\n%s\n", $kode, $keluar);
}

[$kode, $keluar] = jalankanPemeriksa($benar);
if ($kode === 0 && str_contains($keluar, 'OK')) {
    printf("LULUS: pemeriksa geometri menerima tata letak yang rapi\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri menolak tata letak yang rapi (kode=%d)\n%s\n", $kode, $keluar);
}

[$kode, $keluar] = jalankanPemeriksa($font);
if ($kode === 0 && str_contains($keluar, 'OK')) {
    printf("LULUS: pemeriksa geometri menangani seluruh 14 font inti FPDF\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri gagal menangani 14 font inti FPDF (kode=%d)\n%s\n", $kode, $keluar);
}

[$kode, $keluar] = jalankanPemeriksa($tepi);
if ($kode === 0 && str_contains($keluar, 'OK')) {
    printf("LULUS: pemeriksa geometri menghitung lebar teks dengan metrik font yang tepat\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri salah menghitung lebar teks (kode=%d)\n%s\n", $kode, $keluar);
}

// --- Aturan (6): teks putih harus berada di atas sel berlatar ---------------
$putihTanpaLatar = gambarPutihTanpaLatar($dir . '/putih-tanpa-latar.pdf');
$putihDiBiru     = gambarPutihDiAtasBiru($dir . '/putih-di-biru.pdf');
$gelapDiPutih    = gambarGelapDiAtasPutih($dir . '/gelap-di-putih.pdf');
$laporan         = gambarLaporanAplikasi($dir . '/laporan-aplikasi.pdf');

[$kode, $keluar] = jalankanPemeriksa($putihTanpaLatar);
if ($kode === 1 && str_contains($keluar, 'putih')) {
    printf("LULUS: pemeriksa geometri menolak teks putih tanpa sel berlatar\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri tidak menolak teks putih tanpa sel berlatar (kode=%d)\n%s\n", $kode, $keluar);
}

[$kode, $keluar] = jalankanPemeriksa($putihDiBiru);
if ($kode === 0 && str_contains($keluar, 'OK')) {
    printf("LULUS: pemeriksa geometri menerima teks putih di atas sel biru\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri menolak teks putih di atas sel biru (kode=%d)\n%s\n", $kode, $keluar);
}

[$kode, $keluar] = jalankanPemeriksa($gelapDiPutih);
if ($kode === 0 && str_contains($keluar, 'OK')) {
    printf("LULUS: pemeriksa geometri menerima teks gelap di atas kertas putih\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri menolak teks gelap di atas kertas putih (kode=%d)\n%s\n", $kode, $keluar);
}

[$kode, $keluar] = jalankanPemeriksa($laporan);
if ($kode === 0 && str_contains($keluar, 'OK')) {
    printf("LULUS: pemeriksa geometri menerima PDF laporan aplikasi yang sudah diperbaiki\n");
} else {
    $gagal++;
    printf("GAGAL: pemeriksa geometri menolak PDF laporan aplikasi (kode=%d)\n%s\n", $kode, $keluar);
}

printf("gagal=%d\n", $gagal);
exit($gagal === 0 ? 0 : 1);
