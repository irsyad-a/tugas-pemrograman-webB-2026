<?php
require_once __DIR__ . '/../config/app.php';
?>
  <footer class="site-footer">
    <div class="footer-brand">
      <span class="footer-mark" aria-hidden="true">⌂</span>
      <b>SMK Nusantara</b>
    </div>
    <p>PPDB Online SMK Nusantara · Tahun Ajaran <?= e(APP_TAHUN_AJARAN) ?></p>
    <small>Informasi jadwal dan kontak dapat berubah sesuai pengumuman resmi sekolah.</small>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
          crossorigin="anonymous"></script>
  <script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>

