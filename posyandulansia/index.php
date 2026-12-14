<?php
/**
 * SCR-01: Beranda Lansia Care Kalurahan Bausasran
 * Fidelity tinggi desain Stitch `sc_01_beranda_lansia_care`:
 * - Hero Editorial 2 Kolom (salam hangat, CTA Tanya Kader AI & Lihat Jadwal, ilustrasi lokal)
 * - Pengumuman Resmi (dinamis dari tabel announcements)
 * - Jadwal Terdekat (dinamis dari tabel jadwal_posyandu)
 * - Akses Layanan Lainnya (Catatan Sehatku KMS Digital & Info Alur Layanan)
 */

require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();

// Ambil Pengumuman Resmi terbaru yang aktif (prioritas disematkan / pinned)
$pengumumanUtama = $pdo->query(
    'SELECT * FROM announcements
     WHERE is_active = 1
     ORDER BY is_pinned DESC, published_at DESC, id DESC
     LIMIT 1'
)->fetch();

// Ambil Jadwal Posyandu terdekat berstatus Akan Datang
$jadwalTerdekat = $pdo->query(
    "SELECT * FROM jadwal_posyandu
     WHERE status = 'Akan Datang' AND tanggal_kegiatan >= CURDATE()
     ORDER BY tanggal_kegiatan ASC, jam_mulai ASC
     LIMIT 1"
)->fetch();

if (!$jadwalTerdekat) {
    $jadwalTerdekat = $pdo->query(
        "SELECT * FROM jadwal_posyandu
         WHERE status = 'Akan Datang'
         ORDER BY tanggal_kegiatan DESC
         LIMIT 1"
    )->fetch();
}

$sessionUser = current_user();
$kmsLink = ($sessionUser && $sessionUser['role'] === 'user')
    ? app_url('modules/warga/index.php')
    : app_url('login.php?role=user');

$pageTitle = 'Beranda';
$activeTab = 'beranda';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero Editorial 2 Kolom (Desktop) / 1 Kolom (Mobile) -->
<section aria-label="Sambutan dan Pintasan Utama" class="lc-grid-hero">
  <div class="lc-stack-md">
    <span class="lc-badge lc-badge-pill lc-badge-secondary" style="align-self:flex-start;">
      Layanan Terpadu Kalurahan Bausasran
    </span>
    <h1 class="lc-display"><?= e(salam_waktu_id()) ?></h1>
    <p class="lc-body-lg" style="max-width:58ch;">
      Satu pintu informasi jadwal posyandu, panduan pemeriksaan, catatan KMS digital, dan tanya jawab kader yang ramah serta mudah dibaca.
    </p>
    <div class="lc-row-wrap" style="padding-top:4px;">
      <a href="<?= e(app_url('chatbot.php')) ?>" class="lc-btn lc-btn-primary">
        <?= lc_icon('smart_toy', 'lc-icon') ?>
        <span>Tanya Kader AI</span>
      </a>
      <a href="<?= e(app_url('jadwal.php')) ?>" class="lc-btn lc-btn-outline">
        <?= lc_icon('calendar_month', 'lc-icon') ?>
        <span>Lihat Jadwal</span>
      </a>
    </div>
  </div>

  <div>
    <div class="lc-hero-frame">
      <img
        src="<?= e(app_url('assets/img/hero-lansia-posyandu.svg')) ?>"
        alt="Ilustrasi warga lansia dan kader Posyandu Bausasran berbincang hangat di balai RW"
        class="lc-hero-img"
      />
    </div>
  </div>
</section>

<!-- Pengumuman Resmi & Jadwal Terdekat (2 Kolom di Desktop) -->
<section aria-label="Pengumuman Resmi dan Jadwal Terdekat" class="lc-grid-2">
  <!-- Pengumuman Resmi -->
  <div class="lc-stack-sm">
    <div class="lc-row-between" style="min-height:44px;">
      <h2 class="lc-h2">Pengumuman Resmi</h2>
      <a href="<?= e(app_url('jadwal.php#pengumuman')) ?>" class="lc-link-inline">Semua Info</a>
    </div>

    <?php if ($pengumumanUtama): ?>
      <article class="lc-card lc-flex-1">
        <div class="lc-row-between">
          <span role="status" class="lc-badge lc-badge-warning">
            <?= e($pengumumanUtama['category_badge']) ?> • <?= e(format_tanggal_singkat_id($pengumumanUtama['published_at'])) ?>
          </span>
        </div>
        <h3 class="lc-h3"><?= e($pengumumanUtama['title']) ?></h3>
        <p class="lc-body"><?= e($pengumumanUtama['content']) ?></p>
      </article>
    <?php else: ?>
      <article class="lc-card lc-flex-1">
        <div class="lc-empty-state" style="padding:20px;">
          <p class="lc-body">Belum ada pengumuman resmi terbaru saat ini.</p>
        </div>
      </article>
    <?php endif; ?>
  </div>

  <!-- Jadwal Terdekat -->
  <div class="lc-stack-sm">
    <div class="lc-row-between" style="min-height:44px;">
      <h2 class="lc-h2">Jadwal Terdekat</h2>
      <a href="<?= e(app_url('jadwal.php')) ?>" class="lc-link-inline">Semua Jadwal</a>
    </div>

    <?php if ($jadwalTerdekat): ?>
      <article class="lc-card lc-flex-1" style="justify-content:space-between;">
        <header class="lc-row-between" style="align-items:flex-start;">
          <div class="lc-stack-xs">
            <h3 class="lc-h3"><?= e($jadwalTerdekat['judul_kegiatan']) ?></h3>
            <p class="lc-label-sm tabular-nums" style="margin:0;color:var(--lc-on-surface-variant);">
              <?= e(format_hari_tanggal_singkat_id($jadwalTerdekat['tanggal_kegiatan'])) ?> • <?= e(format_waktu_wib($jadwalTerdekat['jam_mulai'], $jadwalTerdekat['jam_selesai'])) ?>
            </p>
          </div>
          <span role="status" class="lc-badge lc-badge-success">
            <?= e($jadwalTerdekat['status']) ?>
          </span>
        </header>
        <p class="lc-body">
          <strong>Lokasi:</strong> <?= e($jadwalTerdekat['nama_lokasi']) ?>.
          <strong>Layanan:</strong> <?= e($jadwalTerdekat['layanan_tersedia']) ?>
        </p>
      </article>
    <?php else: ?>
      <article class="lc-card lc-flex-1">
        <div class="lc-empty-state" style="padding:20px;">
          <p class="lc-body">Belum ada jadwal kegiatan mendatang yang diterbitkan kader.</p>
        </div>
      </article>
    <?php endif; ?>
  </div>
</section>

<!-- Pintasan Layanan Lainnya -->
<section aria-labelledby="heading-pintasan" class="lc-stack-sm">
  <h2 id="heading-pintasan" class="lc-h2">Akses Layanan Lainnya</h2>
  <div class="lc-grid-2-tight">
    <a href="<?= e($kmsLink) ?>" class="lc-card lc-card-interactive">
      <header class="lc-row-between">
        <h3 class="lc-h3">Catatan Sehatku (KMS Digital)</h3>
        <span style="color:var(--lc-primary);"><?= lc_icon('arrow_forward', 'lc-icon-lg') ?></span>
      </header>
      <p class="lc-body">
        Masuk sebagai Lansia atau Wali untuk melihat riwayat tekanan darah, berat badan, IMT, dan catatan kader.
      </p>
    </a>

    <a href="<?= e(app_url('info-layanan.php')) ?>" class="lc-card lc-card-interactive">
      <header class="lc-row-between">
        <h3 class="lc-h3">Info &amp; Alur Layanan</h3>
        <span style="color:var(--lc-primary);"><?= lc_icon('arrow_forward', 'lc-icon-lg') ?></span>
      </header>
      <p class="lc-body">
        Panduan langkah pemeriksaan Meja 1–5 dan dokumen yang perlu dibawa sebelum berangkat.
      </p>
    </a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
