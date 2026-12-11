<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/laporan.php';

// Laporan internal boleh dibuka admin, panitia, dan verifikator.
requireRole('admin', 'panitia', 'verifikator');

$filter    = laporanFilters();
$jurusan   = laporanJurusan();
$tahunList = laporanTahunAjaran();
$user      = currentUser();

// Baris tabel pratinjau — mengikuti seluruh filter aktif.
// Dibatasi LAPORAN_MAX_BARIS; jumlah sebenarnya dihitung terpisah supaya
// pengguna tahu kalau daftarnya dipangkas.
$rows            = laporanPendaftaran($filter, 'pendaftaran', LAPORAN_MAX_BARIS);
$totalPendaftaran = laporanHitungPendaftaran($filter);
$terpotong        = laporanTerpotong(count($rows)) && $totalPendaftaran > count($rows);

// Rekapitulasi memakai cakupan tanpa batas status (R5) dan tanpa batas baris.
$rekap = laporanRekap(laporanPendaftaran(laporanFilterLuas($filter)), $jurusan);

$qs       = laporanQueryString($filter);
$deskripsi = laporanDeskripsi($filter, $jurusan);

$pageTitle = 'Laporan | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';
?>

<?php
$brandUrl   = url('admin/dashboard.php');
$topbarText = roleLabel($user['role']) . ': ' . $user['nama'];
include __DIR__ . '/../includes/topbar.php';
?>

<div class="dashboard-wrap">
  <?php
  $activeNav = 'laporan';
  include __DIR__ . '/../includes/sidebar.php';
  ?>

  <main>
    <h1 class="page-title">Laporan Pendaftaran</h1>

    <!-- Filter -->
    <form method="GET" class="card-ppdb" style="margin-bottom:20px">
      <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end">
        <div class="mb-field" style="margin:0;min-width:150px">
          <label for="tahun_ajaran">Tahun Ajaran</label>
          <select id="tahun_ajaran" name="tahun_ajaran" class="form-control">
            <?php foreach ($tahunList as $t): ?>
              <option value="<?= e($t) ?>" <?= $filter['tahun_ajaran'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach ?>
          </select>
        </div>

        <div class="mb-field" style="margin:0;min-width:190px">
          <label for="jurusan">Jurusan</label>
          <select id="jurusan" name="jurusan" class="form-control">
            <option value="">Semua jurusan</option>
            <?php foreach ($jurusan as $j): ?>
              <option value="<?= (int) $j['id_jurusan'] ?>" <?= $filter['jurusan'] === (string) $j['id_jurusan'] ? 'selected' : '' ?>>
                <?= e($j['kode_jurusan'] . ' - ' . $j['nama_jurusan']) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>

        <div class="mb-field" style="margin:0;min-width:150px">
          <label for="status">Status</label>
          <select id="status" name="status" class="form-control">
            <option value="">Semua status</option>
            <?php foreach (laporanStatusList() as $s): ?>
              <option value="<?= e($s) ?>" <?= $filter['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach ?>
          </select>
        </div>

        <div class="mb-field" style="margin:0;min-width:220px;flex:1">
          <label for="q">Pencarian</label>
          <input type="search" id="q" name="q" class="form-control"
                 value="<?= e($filter['q']) ?>" placeholder="Nama, NISN, atau nomor pendaftaran...">
        </div>

        <button type="submit" class="btn-ppdb btn-blue">Terapkan</button>
        <a href="<?= e(url('admin/laporan.php')) ?>" class="btn-ppdb btn-outline">Reset</a>
      </div>
    </form>

    <!-- Rekapitulasi -->
    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-num"><?= (int) $rekap['total'] ?></div>
        <div class="stat-lbl">Total Pendaftar</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#d97706"><?= (int) $rekap['status']['Menunggu'] ?></div>
        <div class="stat-lbl">Menunggu</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#059669"><?= (int) $rekap['status']['Diterima'] ?></div>
        <div class="stat-lbl">Diterima</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:#dc2626"><?= (int) $rekap['status']['Ditolak'] ?></div>
        <div class="stat-lbl">Ditolak</div>
      </div>
    </div>

    <!-- Ekspor PDF -->
    <div class="card-ppdb">
      <h3>Ekspor Laporan PDF</h3>
      <p style="font-size:12px;color:var(--muted);margin:0 0 12px">
        Filter aktif: <?= e($deskripsi) ?>.<br>
        Pencarian pada "Data Siswa" mencocokkan nama, NISN, atau email; pada laporan lain
        mencocokkan nama, NISN, atau nomor pendaftaran. "Data Siswa" memuat seluruh siswa,
        termasuk yang belum mendaftar.
      </p>
      <table class="tbl-ppdb">
        <thead>
          <tr>
            <th>Laporan</th>
            <th style="width:42%">Isi</th>
            <th style="width:230px">Berkas</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $laporanPdf = [
              ['pendaftaran.pdf.php', 'Daftar Pendaftar', 'No, No. Pendaftaran, Nama, NISN, Jurusan, Status, Tgl Daftar'],
              ['data-siswa.pdf.php',   'Data Siswa',       'No, NISN, Nama, Jenis Kelamin, Asal Sekolah, Status PPDB'],
              ['statistik.pdf.php',    'Rekapitulasi',     'Per jurusan, per status, per jenis kelamin'],
          ];
          foreach ($laporanPdf as [$file, $judul, $isi]):
              $linkUnduh  = url('admin/laporan/' . $file) . $qs;
              $linkPratin = $linkUnduh . ($qs === '' ? '?' : '&') . 'mode=preview';
          ?>
            <tr>
              <td><b><?= e($judul) ?></b></td>
              <td style="font-size:12px;color:var(--muted)"><?= e($isi) ?></td>
              <td>
                <a class="btn-ppdb btn-blue" style="padding:8px 16px;font-size:12px" href="<?= e($linkUnduh) ?>">Unduh PDF</a>
                <a class="btn-ppdb btn-outline" style="padding:8px 16px;font-size:12px" href="<?= e($linkPratin) ?>">Pratinjau</a>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>

    <!-- Pratinjau data -->
    <div class="card-ppdb" style="overflow-x:auto">
      <h3>Pratinjau Daftar Pendaftar</h3>
      <p style="font-size:12px;color:var(--muted);margin:0 0 10px">
        <?= count($rows) ?> data ditemukan<?= $filter['q'] ? ' untuk "' . e($filter['q']) . '"' : '' ?>.
        Isi PDF "Daftar Pendaftar" memakai filter yang sama.
      </p>
      <?php if ($terpotong): ?>
        <p style="font-size:12px;color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:8px 10px;margin:0 0 10px">
          Daftar dipangkas pada batas <?= (int) LAPORAN_MAX_BARIS ?> baris.
          Total data yang cocok dengan filter: <?= (int) $totalPendaftaran ?> data.
          Sempitkan filter (tahun ajaran, jurusan, status, atau pencarian) untuk melihat seluruh data.
        </p>
      <?php endif; ?>
      <?php if ($rows): ?>
        <table class="tbl-ppdb">
          <thead>
            <tr>
              <th style="width:44px">No</th>
              <th>No. Pendaftaran</th>
              <th>Nama Lengkap</th>
              <th>NISN</th>
              <th>Jurusan</th>
              <th>Status</th>
              <th>Tgl Daftar</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($r['no_pendaftaran']) ?></td>
                <td><?= e($r['nama_lengkap']) ?></td>
                <td><?= e($r['nisn'] ?: '-') ?></td>
                <td><?= e($r['kode_jurusan'] . ' - ' . $r['nama_jurusan']) ?></td>
                <td><span class="badge-ppdb badge-<?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><?= e(date('d-m-Y', strtotime($r['tanggal_daftar']))) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="font-size:14px;color:var(--muted)">Tidak ada data untuk filter tersebut.</p>
      <?php endif ?>
    </div>

    <!-- Rekapitulasi per jurusan -->
    <div class="card-ppdb" style="overflow-x:auto">
      <h3>Rekapitulasi per Jurusan</h3>
      <p style="font-size:12px;color:var(--muted);margin:0 0 10px">
        Rekapitulasi mengikuti filter tahun ajaran, jurusan, dan pencarian — status tidak dibatasi
        agar rincian per status tetap utuh. Isi PDF "Rekapitulasi" sama dengan tabel ini.
      </p>
      <table class="tbl-ppdb">
        <thead>
          <tr>
            <th>Jurusan</th>
            <th style="width:90px">Kuota</th>
            <th style="width:90px">Daftar</th>
            <th style="width:100px">Diterima</th>
            <th style="width:100px">Ditolak</th>
            <th style="width:100px">Sisa Kuota</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rekap['jurusan'] as $j): ?>
            <tr>
              <td><?= e($j['kode'] . ' - ' . $j['nama']) ?></td>
              <td><?= (int) $j['kuota'] ?></td>
              <td><?= (int) $j['daftar'] ?></td>
              <td><?= (int) $j['diterima'] ?></td>
              <td><?= (int) $j['ditolak'] ?></td>
              <td><?= (int) $j['sisa'] ?></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>

    <!-- Rekapitulasi per status dan jenis kelamin -->
    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:18px">
      <div class="card-ppdb" style="overflow-x:auto">
        <h3>Rekapitulasi per Status</h3>
        <table class="tbl-ppdb">
          <thead>
            <tr><th>Status</th><th style="width:90px">Jumlah</th><th style="width:90px">Persentase</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rekap['status'] as $s => $n): ?>
              <tr>
                <td><span class="badge-ppdb badge-<?= e(strtolower($s)) ?>"><?= e($s) ?></span></td>
                <td><?= (int) $n ?></td>
                <td><?= $rekap['total'] ? number_format($n / $rekap['total'] * 100, 1, ',', '.') : '0,0' ?>%</td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>

      <div class="card-ppdb" style="overflow-x:auto">
        <h3>Rekapitulasi per Jenis Kelamin</h3>
        <table class="tbl-ppdb">
          <thead>
            <tr><th>Jenis Kelamin</th><th style="width:90px">Jumlah</th><th style="width:90px">Persentase</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rekap['jk'] as $jk => $n): ?>
              <tr>
                <td><?= e($jk) ?></td>
                <td><?= (int) $n ?></td>
                <td><?= $rekap['total'] ? number_format($n / $rekap['total'] * 100, 1, ',', '.') : '0,0' ?>%</td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
