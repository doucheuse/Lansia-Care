<?php
/**
 * Pusat Bantuan, Kontak Kader Posyandu RW, Faskes & Darurat.
 * Menggunakan sistem desain Warm Alabaster + Muted Sage + San Francisco.
 */

require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();

$faskesList = $pdo->query("SELECT * FROM kontak_layanan WHERE is_active = 1 AND kategori IN ('darurat', 'faskes', 'kelurahan') ORDER BY urutan ASC")->fetchAll();

$cariKader = trim((string) ($_GET['cari'] ?? ''));
if ($cariKader !== '') {
    $stmtKader = $pdo->prepare(
        "SELECT * FROM kontak_layanan
         WHERE is_active = 1 AND kategori = 'kader'
           AND (nama_kontak LIKE :q1 OR wilayah_rw LIKE :q2 OR peran_atau_subjudul LIKE :q3)
         ORDER BY urutan ASC"
    );
    $stmtKader->execute([
        ':q1' => '%' . $cariKader . '%',
        ':q2' => '%' . $cariKader . '%',
        ':q3' => '%' . $cariKader . '%',
    ]);
    $kaderList = $stmtKader->fetchAll();
} else {
    $kaderList = $pdo->query("SELECT * FROM kontak_layanan WHERE is_active = 1 AND kategori = 'kader' ORDER BY urutan ASC")->fetchAll();
}

$pageTitle = 'Kontak Kader & Bantuan';
$activeTab = 'chatbot';
$compactMain = true;
require __DIR__ . '/includes/header.php';
?>

<section class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <span class="lc-badge lc-badge-pill lc-badge-secondary" style="align-self:flex-start;">
      Direktori Resmi Kalurahan Bausasran
    </span>
    <h1 class="lc-display">Kontak Kader &amp; Layanan Darurat</h1>
    <p class="lc-body-lg" style="max-width:62ch;">
      Hubungi kader Posyandu sesuai wilayah RW, layanan Home Care tirah baring, atau fasilitas kesehatan rujukan terdekat.
    </p>
  </div>
  <a href="<?= e(app_url('chatbot.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
    <?= lc_icon('smart_toy', 'lc-icon') ?>
    <span>Kembali ke Tanya Kader AI</span>
  </a>
</section>

<!-- Daftar Kontak Kader Posyandu per Wilayah RW -->
<section aria-labelledby="heading-kader" class="lc-stack-md">
  <div class="lc-row-between">
    <h2 id="heading-kader" class="lc-h2">Kontak Kader Posyandu RW</h2>
    <form method="get" action="<?= e(app_url('bantuan.php')) ?>" class="lc-row-wrap">
      <label for="cari-kader" class="lc-sr-only">Cari nama kader atau wilayah RW</label>
      <input id="cari-kader" type="text" name="cari" value="<?= e($cariKader) ?>" placeholder="Cari nama kader atau RW..." class="lc-input" style="width:240px;"/>
      <button type="submit" class="lc-btn lc-btn-primary lc-btn-sm">Cari</button>
      <?php if ($cariKader !== ''): ?>
        <a href="<?= e(app_url('bantuan.php')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if (empty($kaderList)): ?>
    <div class="lc-card lc-empty-state">
      <p class="lc-body">Kontak kader tidak ditemukan untuk kata kunci "<?= e($cariKader) ?>".</p>
    </div>
  <?php else: ?>
    <div class="lc-grid-3">
      <?php foreach ($kaderList as $kd): ?>
        <article class="lc-card" style="justify-content:space-between;">
          <div class="lc-stack-xs">
            <span class="lc-badge lc-badge-success" style="align-self:flex-start;"><?= e($kd['wilayah_rw'] ?? 'Bausasran') ?></span>
            <h3 class="lc-h3"><?= e($kd['nama_kontak']) ?></h3>
            <p class="lc-body"><?= e($kd['peran_atau_subjudul']) ?></p>
            <p class="lc-label-sm tabular-nums" style="margin:0;color:var(--lc-on-surface);">
              HP/WA: <strong><?= e($kd['telepon']) ?></strong> • <?= e($kd['jam_layanan'] ?? '08.00 – 16.00 WIB') ?>
            </p>
          </div>
          <div class="lc-row-wrap" style="padding-top:8px;">
            <?php if (!empty($kd['whatsapp'])): ?>
              <a href="https://wa.me/<?= e(format_wa_number($kd['whatsapp'])) ?>?text=<?= rawurlencode((string) ($kd['pesan_wa_default'] ?? 'Halo kader Posyandu Bausasran')) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-whatsapp lc-btn-sm lc-flex-1">
                <?= lc_icon('chat', 'lc-icon') ?>
                <span>WhatsApp</span>
              </a>
            <?php endif; ?>
            <a href="tel:<?= e($kd['telepon']) ?>" class="lc-btn lc-btn-outline lc-btn-sm lc-flex-1">
              <?= lc_icon('call', 'lc-icon') ?>
              <span>Telepon</span>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Kontak Faskes, Kalurahan & Darurat Medis -->
<section aria-labelledby="heading-darurat" class="lc-stack-md">
  <h2 id="heading-darurat" class="lc-h2">Fasilitas Kesehatan &amp; Tanggap Darurat</h2>
  <div class="lc-grid-3">
    <?php foreach ($faskesList as $fk):
        $isEmergency = $fk['kategori'] === 'darurat';
    ?>
      <article class="lc-card" style="<?= $isEmergency ? 'border-color:var(--lc-error);background-color:var(--lc-error-container);' : '' ?>justify-content:space-between;">
        <div class="lc-stack-xs">
          <span class="lc-badge <?= $isEmergency ? 'lc-badge-error' : 'lc-badge-info' ?>" style="align-self:flex-start;">
            <?= e(strtoupper($fk['kategori'])) ?>
          </span>
          <h3 class="lc-h3"><?= e($fk['nama_kontak']) ?></h3>
          <p class="lc-body" style="color:var(--lc-on-surface);"><?= e($fk['peran_atau_subjudul']) ?></p>
          <p class="lc-label-sm" style="margin:0;">
            <?= e($fk['alamat'] ?? '') ?><br/>
            Jam: <strong><?= e($fk['jam_layanan'] ?? '-') ?></strong>
          </p>
        </div>
        <div class="lc-row-wrap" style="padding-top:8px;">
          <a href="tel:<?= e($fk['telepon']) ?>" class="lc-btn <?= $isEmergency ? 'lc-btn-danger' : 'lc-btn-primary' ?> lc-btn-sm lc-flex-1">
            <?= lc_icon('call', 'lc-icon') ?>
            <span>Telepon <?= e($fk['telepon']) ?></span>
          </a>
          <?php if (!empty($fk['maps_url'])): ?>
            <a href="<?= e($fk['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-outline lc-btn-sm">Peta</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
