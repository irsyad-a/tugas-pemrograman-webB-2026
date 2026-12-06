<?php
require_once __DIR__ . '/../includes/auth.php';
requireSiswa();

$db   = getDB();
$user = currentUser();

// -----------------------------------------------------------------
// 1. Pastikan siswa sudah mengisi biodata
// -----------------------------------------------------------------
$bioStmt = $db->prepare("SELECT id_siswa FROM siswa WHERE id_user = ?");
$bioStmt->execute([$user['id_user']]);
$siswa = $bioStmt->fetch();

if (!$siswa) {
    flashSet('err', 'Lengkapi biodata terlebih dahulu sebelum upload foto.');
    header('Location: /ppdb-smk/siswa/biodata.php');
    exit;
}

// -----------------------------------------------------------------
// 2. Pastikan siswa sudah mendaftar
// -----------------------------------------------------------------
$pendStmt = $db->prepare("
    SELECT id_pendaftaran, no_pendaftaran, status
    FROM pendaftaran
    WHERE id_siswa = ? AND tahun_ajaran = '2026/2027'
    LIMIT 1
");
$pendStmt->execute([$siswa['id_siswa']]);
$pend = $pendStmt->fetch();

if (!$pend) {
    flashSet('err', 'Lakukan pendaftaran terlebih dahulu sebelum upload pas foto.');
    header('Location: /ppdb-smk/siswa/pendaftaran.php');
    exit;
}

// -----------------------------------------------------------------
// 3. Ambil data foto yang sudah ada (jika pernah upload)
// -----------------------------------------------------------------
$fotoStmt = $db->prepare("
    SELECT id_berkas, nama_file, nama_file_asli, mime_type, ukuran_file, status_verifikasi, tanggal_upload
    FROM berkas
    WHERE id_pendaftaran = ? AND jenis_berkas = 'Foto'
    LIMIT 1
");
$fotoStmt->execute([$pend['id_pendaftaran']]);
$foto = $fotoStmt->fetch();

$errors   = [];
$maxBytes = 2 * 1024 * 1024; // 2 MB
$uploadDir = __DIR__ . '/../uploads/foto';

// -----------------------------------------------------------------
// 4. Handle POST — proses upload
// -----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if ($pend['status'] !== 'Menunggu') {
        $errors[] = 'Pas foto tidak dapat diubah setelah pendaftaran diproses oleh admin.';

    } elseif (!isset($_FILES['file_foto']) || (int)$_FILES['file_foto']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Pilih file foto terlebih dahulu.';

    } else {
        $file = $_FILES['file_foto'];

        // -- Error upload PHP --
        $phpUploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas konfigurasi PHP (upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas formulir.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara PHP tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file ke disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.',
        ];

        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = $phpUploadErrors[(int)$file['error']] ?? 'Upload gagal (kode: ' . (int)$file['error'] . ').';

        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Sumber file upload tidak valid.';

        } elseif ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
            $errors[] = 'Ukuran foto harus lebih dari 0 byte dan maksimal 2 MB.';

        } else {
            // -- Validasi MIME lewat magic bytes (bukan ekstensi!) --
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

            if (!is_string($mime) || !isset($allowed[$mime])) {
                $errors[] = 'Format foto tidak valid. Gunakan JPG atau PNG.';

            } else {
                // -- Verifikasi integritas sebagai gambar --
                $imageInfo = @getimagesize($file['tmp_name']);
                if ($imageInfo === false || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                    $errors[] = 'File tidak terdeteksi sebagai gambar JPG/PNG yang valid.';
                }
            }

            if (!$errors) {
                // -- Siapkan folder penyimpanan --
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
                    $errors[] = 'Folder penyimpanan foto tidak dapat dibuat di server.';

                } elseif (!is_writable($uploadDir)) {
                    $errors[] = 'Folder uploads/foto tidak memiliki izin tulis. Hubungi admin server.';

                } else {
                    $ext            = $allowed[$mime];
                    $namaFileSimpan = bin2hex(random_bytes(20)) . '.' . $ext;
                    $rawName        = basename(str_replace('\\', '/', (string)$file['name']));
                    $namaFileAsli   = function_exists('mb_substr') ? mb_substr($rawName, 0, 255) : substr($rawName, 0, 255);
                    $destination    = $uploadDir . DIRECTORY_SEPARATOR . $namaFileSimpan;
                    $namaLama       = $foto['nama_file'] ?? null;

                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        $errors[] = 'File gagal dipindahkan ke server. Coba kembali.';

                    } else {
                        try {
                            if ($foto) {
                                // UPDATE record berkas yang sudah ada
                                $upd = $db->prepare("
                                    UPDATE berkas
                                    SET nama_file        = ?,
                                        nama_file_asli   = ?,
                                        mime_type        = ?,
                                        ukuran_file      = ?,
                                        status_verifikasi = 'pending',
                                        tanggal_upload   = NOW()
                                    WHERE id_berkas = ?
                                ");
                                $upd->execute([
                                    $namaFileSimpan,
                                    $namaFileAsli,
                                    $mime,
                                    (int)$file['size'],
                                    (int)$foto['id_berkas'],
                                ]);
                            } else {
                                // INSERT record baru
                                $ins = $db->prepare("
                                    INSERT INTO berkas
                                        (id_pendaftaran, jenis_berkas, nama_file, nama_file_asli, mime_type, ukuran_file, status_verifikasi)
                                    VALUES (?, 'Foto', ?, ?, ?, ?, 'pending')
                                ");
                                $ins->execute([
                                    (int)$pend['id_pendaftaran'],
                                    $namaFileSimpan,
                                    $namaFileAsli,
                                    $mime,
                                    (int)$file['size'],
                                ]);
                            }

                            // Hapus file foto lama dari disk
                            if ($namaLama && $namaLama !== $namaFileSimpan) {
                                $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename($namaLama);
                                if (is_file($oldPath)) {
                                    @unlink($oldPath);
                                }
                            }

                            flashSet('ok', 'Pas foto berhasil ' . ($foto ? 'diperbarui' : 'diunggah') . '!');
                            header('Location: /ppdb-smk/siswa/upload-foto.php');
                            exit;

                        } catch (Exception $ex) {
                            // Rollback: hapus file yang baru saja disimpan
                            if (is_file($destination)) {
                                @unlink($destination);
                            }
                            error_log('upload-foto error: ' . $ex->getMessage());
                            $errors[] = 'Gagal menyimpan data ke database. Coba kembali.';
                        }
                    }
                }
            }
        }
    }

    // Re-fetch setelah POST gagal (agar preview tetap tampil)
    $fotoStmt->execute([$pend['id_pendaftaran']]);
    $foto = $fotoStmt->fetch();
}

// -----------------------------------------------------------------
// 5. Label status verifikasi
// -----------------------------------------------------------------
$statusLabel = [
    'pending' => ['Menunggu Verifikasi', 'badge-menunggu'],
    'valid'   => ['Disetujui',           'badge-diterima'],
    'invalid' => ['Ditolak Admin',       'badge-ditolak'],
];
$fotoStatus = $foto ? ($statusLabel[$foto['status_verifikasi']] ?? ['Tidak Diketahui', 'badge-menunggu']) : null;

$pageTitle = 'Upload Pas Foto | PPDB Online SMK Nusantara';
include __DIR__ . '/../includes/header.php';
$flash_ok  = flashGet('ok');
$flash_err = flashGet('err');
?>

<header class="site-header">
  <div class="nav-wrap">
    <a class="brand" href="/ppdb-smk/">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round">
          <path d="M5 20 24 6l19 14v22H5z"/><path d="M18 42V27h12v15M11 23h26" stroke-linecap="round"/>
        </svg>
      </span>
      <span>SMK Nusantara</span>
    </a>
    <a class="nav-cta" href="/ppdb-smk/auth/logout.php">Keluar</a>
  </div>
</header>

<div class="dashboard-wrap">
  <!-- Sidebar -->
  <aside class="sidebar" aria-label="Menu siswa">
    <div class="sidebar-brand">
      <div style="font-size:36px">&#x1F393;</div>
      <b><?= e($user['nama']) ?></b>
      <small>Calon Siswa</small>
    </div>
    <ul class="sidebar-nav">
      <li><a href="/ppdb-smk/siswa/dashboard.php"><i class="nav-icon">&#x25A0;</i>Dashboard</a></li>
      <li><a href="/ppdb-smk/siswa/biodata.php"><i class="nav-icon">&#x270D;</i>Biodata</a></li>
      <li><a href="/ppdb-smk/siswa/pendaftaran.php"><i class="nav-icon">&#x270E;</i>Pendaftaran</a></li>
      <li><a href="/ppdb-smk/siswa/status.php"><i class="nav-icon">&#x25CE;</i>Status</a></li>
      <li><a href="/ppdb-smk/siswa/upload-foto.php" class="active"><i class="nav-icon">&#x1F4F7;</i>Upload Foto</a></li>
      <li><a href="/ppdb-smk/auth/logout.php"><i class="nav-icon">&#x21B0;</i>Keluar</a></li>
    </ul>
  </aside>

  <!-- Konten Utama -->
  <main>
    <h1 class="page-title">Upload Pas Foto Pendaftar</h1>

    <?php if ($flash_ok): ?><div class="flash flash-ok"  role="alert"><?= e($flash_ok) ?></div><?php endif ?>
    <?php if ($flash_err): ?><div class="flash flash-err" role="alert"><?= e($flash_err) ?></div><?php endif ?>

    <?php if ($errors): ?>
      <div class="flash flash-err" role="alert">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach ?>
      </div>
    <?php endif ?>

    <!-- Info pendaftaran -->
    <div class="card-ppdb" style="margin-bottom:16px;padding:14px 20px;background:var(--pale);border:1px solid var(--line)">
      <span style="font-size:13px;color:var(--muted)">
        No. Pendaftaran: <b><?= e($pend['no_pendaftaran']) ?></b>
        &nbsp;·&nbsp;
        Status: <span class="badge-ppdb badge-<?= strtolower(str_replace(' ','',$pend['status'])) ?>"><?= e($pend['status']) ?></span>
      </span>
    </div>

    <!-- Layout dua kolom: preview | form -->
    <div class="foto-upload-wrap">

      <!-- Kolom kiri: Preview foto -->
      <div class="foto-preview-panel">
        <div class="card-ppdb" style="text-align:center">
          <h3 style="font-size:14px;margin:0 0 14px;color:var(--deep)">Preview Foto Saat Ini</h3>

          <?php if ($foto): ?>
            <img class="foto-preview-img"
                 src="/ppdb-smk/siswa/lihat-foto.php?id=<?= (int)$foto['id_berkas'] ?>"
                 alt="Pas foto pendaftar">
          <?php else: ?>
            <div class="foto-placeholder">
              <div style="font-size:48px;line-height:1">&#x1F464;</div>
              <div>Belum ada foto</div>
            </div>
          <?php endif ?>

          <?php if ($foto): ?>
            <div style="margin-top:12px">
              <p style="font-size:12px;color:var(--muted);margin:0 0 6px">
                <b><?= e($foto['nama_file_asli'] ?: $foto['nama_file']) ?></b><br>
                <?= number_format((int)$foto['ukuran_file'] / 1024, 1) ?> KB
                · <?= date('d M Y, H:i', strtotime($foto['tanggal_upload'])) ?>
              </p>
              <?php if ($fotoStatus): ?>
                <span class="badge-ppdb <?= e($fotoStatus[1]) ?>" style="font-size:11px">
                  <?= e($fotoStatus[0]) ?>
                </span>
              <?php endif ?>
            </div>
          <?php endif ?>
        </div>
      </div>

      <!-- Kolom kanan: Form upload + ketentuan -->
      <div class="foto-form-panel">

        <!-- Form upload -->
        <?php if ($pend['status'] === 'Menunggu'): ?>
        <div class="card-ppdb">
          <h3 style="font-size:15px;margin:0 0 16px;color:var(--deep)">
            <?= $foto ? 'Ganti Pas Foto' : 'Upload Pas Foto' ?>
          </h3>

          <form id="form-upload-foto" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="mb-field">
              <label for="file_foto">Pilih File Foto <span style="color:#c00">*</span></label>
              <input type="file" id="file_foto" name="file_foto"
                     accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                     class="form-control"
                     required
                     aria-describedby="foto-help">
              <small id="foto-help" style="color:var(--muted);font-size:12px">
                Format: JPG/JPEG/PNG · Maksimal 2 MB
              </small>
            </div>

            <!-- Preview live sebelum upload -->
            <div id="live-preview-wrap" style="display:none;margin:12px 0;text-align:center">
              <p style="font-size:12px;color:var(--muted);margin:0 0 8px" id="live-preview-info"></p>
              <img id="live-preview-img" class="foto-preview-img" alt="Preview foto baru">
            </div>

            <button type="submit" class="btn-ppdb btn-blue" style="width:100%;margin-top:8px">
              <?= $foto ? '&#x1F504; Ganti Foto' : '&#x2B06; Upload Foto' ?>
            </button>
          </form>
        </div>
        <?php else: ?>
        <div class="card-ppdb" style="background:#fff9e6;border-color:#ffd12e">
          <p style="font-size:14px;margin:0;color:var(--ink)">
            &#x26A0; Foto tidak dapat diubah karena status pendaftaran sudah
            <b><?= e($pend['status']) ?></b>. Hubungi panitia PPDB jika ada kendala.
          </p>
        </div>
        <?php endif ?>

        <!-- Ketentuan foto -->
        <div class="card-ppdb foto-ketentuan">
          <h3 style="font-size:14px;margin:0 0 12px;color:var(--deep)">&#x2714; Ketentuan Pas Foto</h3>
          <ul style="margin:0;padding-left:18px;font-size:13px;color:var(--ink);line-height:1.8">
            <li>Foto formal terbaru (3 bulan terakhir)</li>
            <li>Latar belakang <b>merah</b> atau <b>biru</b></li>
            <li>Wajah terlihat jelas, tidak menggunakan kacamata</li>
            <li>Format: <b>JPG, JPEG, atau PNG</b></li>
            <li>Ukuran file: maksimal <b>2 MB</b></li>
            <li>Rasio disarankan: <b>3:4</b> (portrait)</li>
            <li>Resolusi minimal: <b>300 × 400 piksel</b></li>
          </ul>
        </div>

      </div>
    </div>

  </main>
</div>

<script>
(function () {
  const input      = document.getElementById('file_foto');
  const wrap       = document.getElementById('live-preview-wrap');
  const previewImg = document.getElementById('live-preview-img');
  const infoText   = document.getElementById('live-preview-info');

  if (!input) return;

  input.addEventListener('change', function () {
    const file = this.files && this.files[0];
    if (!file) { wrap.style.display = 'none'; return; }

    // Validasi client-side (double-check sebelum submit)
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
      alert('Format tidak valid. Pilih foto JPG atau PNG.');
      this.value = '';
      wrap.style.display = 'none';
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      alert('Ukuran foto melebihi 2 MB. Pilih foto yang lebih kecil.');
      this.value = '';
      wrap.style.display = 'none';
      return;
    }

    // Revoke URL lama
    if (previewImg.dataset.objectUrl) {
      URL.revokeObjectURL(previewImg.dataset.objectUrl);
    }

    const url = URL.createObjectURL(file);
    previewImg.src = url;
    previewImg.dataset.objectUrl = url;

    infoText.textContent = 'Preview: ' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
    wrap.style.display = 'block';
  });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
