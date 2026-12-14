<?php
/**
 * SC-03: Info & Alur Layanan Posyandu Lansia Kalurahan Bausasran
 * Fidelity tinggi desain Stitch `sc_03_info_alur_layanan`:
 * - 5 langkah layanan Meja 1–5 dari tabel `layanan_meja`
 * - Checklist `Yang Perlu Dibawa Saat Hadir` (persisten di localStorage)
 * - Ringkasan edukasi KB (Gizi 2050/1600 Kal, 1.8L air, Senam BBTT, Kesehatan Gigi, Batas Wewenang Medis)
 */

require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
$daftarMeja = $pdo->query('SELECT * FROM layanan_meja ORDER BY nomor_meja ASC')->fetchAll();

$pageTitle = 'Info & Alur Layanan';
$activeTab = 'info-layanan';
$compactMain = true;
require __DIR__ . '/includes/header.php';
?>

<section class="lc-stack-xs">
  <h1 class="lc-display">Info &amp; Alur Layanan</h1>
  <p class="lc-body-lg" style="max-width:62ch;">
    Ikuti 5 langkah layanan Posyandu Lansia di Kalurahan Bausasran secara berurutan. Seluruh pemeriksaan dasar gratis tanpa dipungut biaya.
  </p>
</section>

<div class="lc-grid-info">
  <!-- Alur 5 Langkah / Meja -->
  <section aria-label="Langkah alur layanan posyandu" class="lc-stack-sm">
    <?php foreach ($daftarMeja as $meja): ?>
      <article class="lc-card lc-step-card" style="flex-direction:row;">
        <div class="lc-step-num" aria-hidden="true"><?= (int) $meja['nomor_meja'] ?></div>
        <div class="lc-stack-xs" style="min-width:0;">
          <h2 class="lc-h3"><?= e($meja['judul_meja']) ?></h2>
          <p class="lc-body"><?= e($meja['deskripsi']) ?></p>
          <p class="lc-label-sm" style="margin:4px 0 0;color:var(--lc-primary);">
            <?= lc_icon('check_circle', 'lc-icon') ?>
            <span><?= e($meja['catatan_ramah_lansia']) ?></span>
          </p>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <!-- Checklist Persiapan & Batas Wewenang -->
  <div class="lc-stack-md">
    <aside aria-labelledby="heading-syarat" class="lc-card lc-card-secondary">
      <h2 id="heading-syarat" class="lc-h3">Yang Perlu Dibawa Saat Hadir</h2>
      <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface-variant);">
        Centang daftar persiapan berikut sebelum berangkat ke Balai RW:
      </p>
      <div class="lc-stack-sm">
        <?php
        $items = [
            ['key' => 'ktp', 'label' => 'KTP atau fotokopi KK Kalurahan Bausasran (untuk warga baru).', 'checked' => true],
            ['key' => 'kms', 'label' => 'Buku KMS fisik (jika masih menyimpan) atau catatan obat rutin.', 'checked' => true],
            ['key' => 'puasa', 'label' => 'Puasa 8–10 jam khusus jika mengikuti jadwal cek gula darah puasa.', 'checked' => false],
            ['key' => 'minum', 'label' => 'Botol air minum pribadi untuk menjaga hidrasi saat menunggu.', 'checked' => false],
        ];
        foreach ($items as $item):
        ?>
          <label class="lc-checklist-item">
            <input type="checkbox" class="elder-checklist-item" data-check-key="<?= e($item['key']) ?>" <?= $item['checked'] ? 'checked' : '' ?>/>
            <span class="lc-body" style="color:var(--lc-on-surface);"><?= e($item['label']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </aside>

    <aside aria-label="Batas Wewenang Medis" class="lc-card" style="background-color:var(--lc-warning-container);border-color:var(--lc-warning);">
      <div class="lc-row-wrap" style="color:var(--lc-warning);">
        <?= lc_icon('warning', 'lc-icon') ?>
        <h2 class="lc-h3" style="color:var(--lc-warning);">Batas Wewenang &amp; Rujukan</h2>
      </div>
      <p class="lc-body" style="color:var(--lc-on-surface);">
        Kader Posyandu tidak memberikan resep obat keras maupun diagnosis klinis. Lansia dengan tensi tinggi (&ge;160/100 mmHg), dugaan 2 gejala TBC, atau keluhan mental &gt;3 bulan akan dirujuk ke <strong>Puskesmas Danurejan I</strong>.
      </p>
    </aside>
  </div>
</div>

<!-- Edukasi Operasional Posyandu (Berdasarkan KB Permenkes 67/2015) -->
<section aria-labelledby="heading-edukasi" class="lc-stack-sm">
  <h2 id="heading-edukasi" class="lc-h2">Panduan Sehat Harian Lansia (Pedoman Kader)</h2>
  <div class="lc-grid-2-tight">
    <article class="lc-card">
      <h3 class="lc-h3">Gizi Seimbang, Kalsium &amp; Hidrasi (CERDIK)</h3>
      <ul class="lc-body" style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px;">
        <li>Kecukupan energi harian: sekitar <strong>2050 Kalori (pria)</strong> dan <strong>1600 Kalori (wanita)</strong>.</li>
        <li>Minum air putih minimal <strong>1,8 liter per hari</strong> (7–8 gelas).</li>
        <li>Konsumsi pangan lokal sumber kalsium &amp; protein hewani: <strong>ikan teri, susu, ikan laut, dan telur</strong>.</li>
        <li>Terapkan pola hidup <strong>CERDIK</strong> serta sikat gigi 2x sehari (gigi tiruan dilepas &amp; direndam air bersih saat tidur malam).</li>
      </ul>
    </article>

    <article class="lc-card">
      <h3 class="lc-h3">Latihan Fisik Aman Lansia (Prinsip BBTT)</h3>
      <ul class="lc-body" style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px;">
        <li><strong>Frekuensi:</strong> 3–5 kali seminggu, pemanasan 10–15 menit, latihan inti maks <strong>30 menit</strong>, pendinginan 10 menit.</li>
        <li><strong>Pantau Napas (Talk Test):</strong> Jika berbicara mulai terengah-engah, segera turunkan intensitas.</li>
        <li><strong>Gerakan Dilarang:</strong> Melompat/memantul, angkat beban berat, berdiri 1 kaki tanpa pegangan, rotasi leher 360&deg;, dan membungkuk ekstrem.</li>
      </ul>
    </article>
  </div>
</section>

<section class="lc-card lc-card-secondary" style="flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
  <div class="lc-stack-xs">
    <h2 class="lc-h3">Masih ada pertanyaan seputar layanan?</h2>
    <p class="lc-body">Tanyakan langsung ke Asisten AI Posyandu atau hubungi kader melalui WhatsApp.</p>
  </div>
  <div class="lc-row-wrap">
    <a href="<?= e(app_url('chatbot.php')) ?>" class="lc-btn lc-btn-primary">
      <?= lc_icon('smart_toy', 'lc-icon') ?>
      <span>Tanya Kader AI</span>
    </a>
    <a href="<?= e(app_url('bantuan.php')) ?>" class="lc-btn lc-btn-outline">
      <?= lc_icon('contact_phone', 'lc-icon') ?>
      <span>Kontak Kader &amp; Darurat</span>
    </a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
