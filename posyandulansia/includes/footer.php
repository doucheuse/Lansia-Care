  </main>

  <footer class="lc-footer">
    <div class="lc-container lc-footer-inner">
      <div class="lc-row-wrap">
        <img src="<?= e(app_url('assets/img/logo-posyandu.svg')) ?>" alt="Logo Posyandu Lansia Kalurahan Bausasran" width="28" height="28"/>
        <span><strong>Lansia Care</strong> — Layanan Terpadu Posyandu Lansia Kalurahan Bausasran, Danurejan, Yogyakarta.</span>
      </div>
      <div class="lc-row-wrap">
        <a href="<?= e(app_url('jadwal.php')) ?>" class="lc-link-inline">Jadwal</a>
        <a href="<?= e(app_url('info-layanan.php')) ?>" class="lc-link-inline">Alur 5 Meja</a>
        <a href="<?= e(app_url('chatbot.php')) ?>" class="lc-link-inline">Tanya Kader AI</a>
        <a href="<?= e(app_url('bantuan.php')) ?>" class="lc-link-inline">Kontak Kader &amp; Darurat</a>
      </div>
    </div>
  </footer>

  <?php require __DIR__ . '/nav_bottom.php'; ?>
  <?php require __DIR__ . '/a11y_widget.php'; ?>
  <script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>
</html>
