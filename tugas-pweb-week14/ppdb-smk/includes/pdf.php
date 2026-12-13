<?php
/**
 * Lapisan PDF — laporan internal & bukti pendaftaran.
 *
 * Berisi PdfReport, turunan FPDF 1.86 (lib/fpdf/fpdf.php) yang menambahkan:
 * - kop teks sekolah + judul laporan + garis pemisah di tiap halaman,
 * - footer "Halaman X dari Y" (total halaman lewat AliasNbPages),
 * - header tabel yang otomatis diulang di setiap halaman baru,
 * - konversi teks UTF-8 ke Latin-1 supaya karakter Indonesia tetap terbaca,
 * - pembungkus Output() yang membersihkan output buffer supaya byte pertama
 *   file PDF benar-benar "%PDF-".
 *
 * Aturan pagination (penting untuk laporan panjang):
 * 1. Header kolom digambar tepat satu kali pada setiap halaman yang memuat
 *    isi tabel. Penanggung jawabnya ada di PdfReport, bukan di Header() FPDF,
 *    supaya header tidak pernah digambar dua kali.
 * 2. Header kolom selalu menyertai minimal satu baris data. Baris judul
 *    kolom tidak pernah sendirian tertinggal di kaki halaman.
 * 3. Baris data tidak pernah terbelah antarhalaman. Tinggi baris dihitung
 *    lebih dulu (replika algoritma pembungkusan MultiCell FPDF), lalu baris
 *    dipindahkan utuh ke halaman berikutnya bila tidak muat.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

class PdfReport extends FPDF
{
    /** @var string Judul laporan; dicetak di kop dan di setiap halaman. */
    private string $judul;

    /** @var string Baris kedua kop (mis. tahun ajaran atau ringkasan filter). */
    private string $subJudul;

    /** @var array<int,array{label:string,width:float,align:string}> Definisi kolom tabel. */
    private array $cols = [];

    /** @var array<int,float> Posisi X tiap kolom, dihitung dari lebar kolom. */
    private array $colX = [];

    /** @var float Koordinat X tepi kanan tabel. */
    private float $tableRight = 0.0;

    /** @var float Tinggi satu baris teks di dalam tabel (mm). */
    private float $lineHeight = 5.0;

    /** @var float Tinggi baris judul kolom (mm). */
    private float $headerHeight = 6.0;

    /** @var float Jarak kosong di bawah baris judul kolom (mm). */
    private float $headerGap = 1.5;

    /**
     * @var bool True bila baris judul kolom belum digambar. Header ditunda
     *           sampai baris data pertama supaya tidak pernah sendirian.
     */
    private bool $headerPending = false;

    /**
     * @var bool True saat menggambar isi satu baris tabel. Selama nilai ini
     *           true, pemenggalan halaman otomatis FPDF dimatikan agar baris
     *           tidak terbelah di tengah jalan.
     */
    private bool $inTableRow = false;

    public function __construct(string $judul, string $subJudul = '', string $orientasi = 'L')
    {
        parent::__construct($orientasi, 'mm', 'A4');

        $this->judul    = $judul;
        $this->subJudul = $subJudul;

        $this->SetMargins(12, 10, 12);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();
        $this->SetTitle($judul);
        $this->SetAuthor(APP_NAME);
        $this->SetFont('Helvetica', '', 9);
        $this->AddPage();
    }

    // -----------------------------------------------------------------
    // Kop & footer
    // -----------------------------------------------------------------

    /**
     * Kop setiap halaman. Halaman pertama memuat kop lengkap (nama sekolah,
     * jenis sekolah, judul laporan, garis pemisah). Halaman berikutnya
     * hanya memuat judul ringkas.
     *
     * Catatan: fungsi ini TIDAK menggambar header kolom tabel. Header tabel
     * digambar oleh drawTableRow()/flushHeader() supaya tidak pernah dobel.
     */
    public function Header()
    {
        $pertama = $this->PageNo() === 1;

        $this->SetY(10);
        $this->SetFont('Helvetica', 'B', $pertama ? 16 : 10);
        $this->SetTextColor(16, 43, 97);
        $this->Cell(0, $pertama ? 8 : 5, $this->safe(APP_NAME), 0, 1, 'C');

        if ($pertama) {
            $this->SetFont('Helvetica', '', 9);
            $this->SetTextColor(83, 104, 135);
            $this->Cell(0, 4, 'Sekolah Menengah Kejuruan', 0, 1, 'C');
        }

        $this->SetTextColor(7, 89, 189);
        $this->SetFont('Helvetica', 'B', $pertama ? 13 : 9);
        $this->Cell(0, 6, $this->safe($this->judul), 0, 1, 'C');

        if ($pertama && $this->subJudul !== '') {
            $this->SetFont('Helvetica', '', 10);
            $this->SetTextColor(83, 104, 135);
            $this->Cell(0, 5, $this->safe($this->subJudul), 0, 1, 'C');
        }

        $this->SetDrawColor(7, 89, 189);
        $this->SetLineWidth(0.4);
        $this->Line($this->lMargin, $this->y + 1, $this->w - $this->rMargin, $this->y + 1);
        $this->SetY($this->y + 3);
    }

    public function Footer()
    {
        $this->SetY(-15);
        $this->SetDrawColor(215, 231, 250);
        $this->SetLineWidth(0.2);
        $this->Line($this->lMargin, $this->y, $this->w - $this->rMargin, $this->y);

        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(83, 104, 135);
        $this->Cell(0, 5, $this->safe(APP_NAME . ' - PPDB Online'), 0, 0, 'L');
        // {nb} diganti jumlah halaman total oleh FPDF saat halaman ditutup.
        $this->Cell(0, 5, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'R');
    }

    /**
     * Pemenggalan halaman otomatis FPDF.
     *
     * Selama menggambar isi baris tabel, pemenggalan otomatis dimatikan.
     * Baris tabel dipindah utuh oleh drawTableRow() memakai perhitungan
     * tinggi, sehingga pemenggalan di tengah baris tidak pernah terjadi.
     */
    public function AcceptPageBreak()
    {
        return $this->AutoPageBreak && !$this->inTableRow;
    }

    // -----------------------------------------------------------------
    // Tabel
    // -----------------------------------------------------------------

    /**
     * Daftarkan kolom tabel. Setiap kolom: ['label' => '..', 'width' => 60, 'align' => 'L'].
     * Lebar dalam milimeter.
     *
     * Memanggil method ini memulai tabel baru: baris judul kolom tabel
     * sebelumnya digambar lebih dulu (bila masih tertunda), lalu header
     * tabel baru ditandai untuk digambar bersama baris data pertamanya.
     */
    public function setTableColumns(array $cols): void
    {
        // Tutup tabel sebelumnya lebih dulu supaya header-nya memakai kolom
        // yang lama, bukan kolom tabel yang baru.
        $this->flushHeader();

        $this->cols = [];
        foreach ($cols as $c) {
            $this->cols[] = [
                'label' => (string) ($c['label'] ?? ''),
                'width' => (float) ($c['width'] ?? 0),
                'align' => (string) ($c['align'] ?? 'L'),
            ];
        }

        $this->colX = [];
        $x = $this->lMargin;
        foreach ($this->cols as $c) {
            $this->colX[] = $x;
            $x += $c['width'];
        }
        $this->tableRight = $x;

        // Header tabel baru digambar saat baris data pertama digambar.
        $this->headerPending = true;
    }

    /**
     * Judul bagian di atas tabel (mis. "Rekapitulasi per Jurusan").
     */
    public function sectionTitle(string $text): void
    {
        // Kalau ada header tabel yang masih tertunda, gambar dulu supaya
        // urutannya tetap: header kolom, lalu judul bagian.
        $this->flushHeader();

        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(16, 43, 97);
        $this->SetY($this->y + 3);
        $this->Cell(0, 6, $this->safe($text), 0, 1);
    }

    /**
     * Cetak satu baris data. Sel yang panjang otomatis membungkus lewat
     * MultiCell dan baris tidak pernah terpotong antarhalaman.
     */
    public function drawTableRow(array $cells): void
    {
        if (!$this->cols) {
            return;
        }

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(16, 43, 97);

        $lines = 1;
        foreach ($this->cols as $i => $c) {
            $lines = max($lines, $this->countLines($this->safe((string) ($cells[$i] ?? '')), $c['width']));
        }
        $height = $lines * $this->lineHeight;

        // Ruang yang dibutuhkan: baris ini plus header kolom bila header
        // masih tertunda. Bila tidak muat, pindah halaman lebih dulu.
        $need = $height + ($this->headerPending ? $this->headerHeight + $this->headerGap : 0);
        if ($this->y + $need > $this->PageBreakTrigger) {
            $this->AddPage();
            // Halaman baru selalu butuh header kolom sendiri.
            $this->headerPending = true;
        }

        if ($this->headerPending) {
            $this->drawTableHeaderBlock();
            $this->headerPending = false;
        }

        $top = $this->y;

        $this->inTableRow = true;
        try {
            $bottom = $top;
            foreach ($this->cols as $i => $c) {
                $this->SetXY($this->colX[$i], $top);
                $this->MultiCell($c['width'], $this->lineHeight, $this->safe((string) ($cells[$i] ?? '')), 0, $c['align'] ?: 'L');
                $bottom = max($bottom, $this->y);
            }
        } finally {
            $this->inTableRow = false;
        }

        $this->drawGrid($top, $bottom);
        $this->SetY($bottom);
    }

    /**
     * Baris judul kolom: tinggi tetap, latar biru, teks putih.
     * Pemanggil wajib memastikan ruang cukup supaya baris ini tidak terpenggal.
     */
    private function drawTableHeaderRow(): void
    {
        $top = $this->y;

        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(7, 89, 189);
        $this->SetTextColor(255, 255, 255);
        foreach ($this->cols as $i => $c) {
            $this->SetXY($this->colX[$i], $top);
            $this->Cell($c['width'], $this->headerHeight, $this->safe($c['label']), 1, 0, $c['align'] ?: 'C', true);
        }

        $this->SetY($top + $this->headerHeight);

        // Pulihkan font dan warna teks: header memakai font tebal dan teks
        // putih, sedangkan isi tabel harus memakai font reguler dan teks
        // gelap. Tanpa ini, baris data pertama digambar putih di atas putih
        // sehingga tidak terlihat.
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(16, 43, 97);
    }

    /** Baris judul kolom + jarak kosong di bawahnya. */
    private function drawTableHeaderBlock(): void
    {
        $this->drawTableHeaderRow();
        $this->SetY($this->y + $this->headerGap);
    }

    /**
     * Gambar header kolom yang masih tertunda (mis. tabel tanpa data).
     * Dipanggil sebelum menggambar isi lain dan sebelum mengirim berkas.
     */
    private function flushHeader(): void
    {
        if (!$this->headerPending || !$this->cols) {
            $this->headerPending = false;
            return;
        }

        if ($this->y + $this->headerHeight > $this->PageBreakTrigger) {
            $this->AddPage();
        }

        $this->drawTableHeaderBlock();
        $this->headerPending = false;
    }

    /** Garis kisi tabel: satu garis vertikal per batas kolom + garis dasar. */
    private function drawGrid(float $top, float $bottom): void
    {
        $this->SetDrawColor(215, 231, 250);
        $this->SetLineWidth(0.2);

        foreach ($this->colX as $x) {
            $this->Line($x, $top, $x, $bottom);
        }
        $this->Line($this->tableRight, $top, $this->tableRight, $bottom);
        $this->Line($this->lMargin, $bottom, $this->tableRight, $bottom);
    }

    /**
     * Hitung jumlah baris teks setelah pembungkusan, mengikuti algoritma
     * MultiCell FPDF (patah di spasi; kata tunggal dipotong per karakter).
     * Dipakai agar tinggi baris tabel bisa diketahui sebelum digambar.
     */
    private function countLines(string $txt, float $width): int
    {
        $cw   = $this->CurrentFont['cw'];
        $wmax = ($width - 2 * $this->cMargin) * 1000 / $this->FontSize;

        $s  = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] === "\n") {
            $nb--;
        }

        $lines = 1;
        $sep   = -1;
        $i = $j = $l = 0;

        while ($i < $nb) {
            $c = $s[$i];
            if ($c === "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $lines++;
                continue;
            }
            if ($c === ' ') {
                $sep = $i;
            }
            $l += $cw[$c] ?? 0;
            if ($l > $wmax) {
                if ($sep === -1) {
                    if ($i === $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $lines++;
            } else {
                $i++;
            }
        }

        return $lines;
    }

    // -----------------------------------------------------------------
    // Blok tanda tangan
    // -----------------------------------------------------------------

    /**
     * Catatan kecil di bawah isi laporan (mis. pemberitahuan bahwa daftar
     * dipangkas oleh batas baris). Dicetak tanpa bingkai.
     */
    public function note(string $text): void
    {
        $this->flushHeader();

        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(83, 104, 135);
        $this->SetY($this->y + 2);
        $this->MultiCell($this->w - $this->lMargin - $this->rMargin, 4, $this->safe($text), 0, 'L');
    }

    /**
     * Blok tanda tangan di bawah laporan rekap.
     * Nama pejabat ditulis kosong karena nama pejabat tidak disimpan di sistem.
     */
    public function signatureBlock(string $jabatan = 'Ketua Panitia PPDB'): void
    {
        $this->flushHeader();

        $jarakAtas = 12.0;
        $tinggiBlok = 10.0; // dua baris sel

        // Blok tanda tangan harus utuh di satu halaman.
        if ($this->y + $jarakAtas + $tinggiBlok > $this->PageBreakTrigger) {
            $this->AddPage();
        }

        $this->SetY($this->y + $jarakAtas);
        $this->SetFont('Helvetica', '', 10);
        $this->SetTextColor(16, 43, 97);

        $x = $this->w - $this->rMargin - 80;
        $this->SetX($x);
        $this->Cell(80, 5, '................................., ......................', 0, 1, 'C');
        $this->Cell(80, 5, $this->safe($jabatan), 0, 1, 'C');
    }

    // -----------------------------------------------------------------
    // Utilitas
    // -----------------------------------------------------------------

    /**
     * Ubah teks UTF-8 menjadi Latin-1 supaya core font FPDF (Helvetica)
     * bisa menampilkannya. Karakter yang tidak tersedia diterjemahkan.
     */
    public function safe(string $s): string
    {
        $out = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s);
        return $out === false ? $s : $out;
    }

    /** Nama file PDF: hanya karakter aman yang lewat. */
    public static function sanitizeFilename(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name);
        $name = trim((string) $name, '-.');

        if ($name === '') {
            $name = 'laporan';
        }
        if (!preg_match('/\.pdf$/i', $name)) {
            $name .= '.pdf';
        }
        return $name;
    }

    /**
     * Kirim PDF ke browser. $dest 'D' = unduh, 'I' = pratinjau di tab.
     * Output buffer dibersihkan lebih dulu supaya tidak ada HTML atau
     * spasi yang mendahului byte "%PDF-".
     */
    public function send(string $dest = 'D', string $name = 'laporan.pdf'): void
    {
        // Tutup tabel yang masih terbuka (header tertunda digambar dulu).
        $this->flushHeader();

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        try {
            $this->Output($dest, self::sanitizeFilename($name));
        } catch (Throwable $e) {
            // Jangan tampilkan detail kesalahan ke pengguna.
            error_log('PDF output failed: ' . $e->getMessage());
            http_response_code(500);
            echo 'Gagal membuat berkas PDF.';
        }
    }
}
