<?php
/**
 * Mobile Bottom Navigation Bar (Hanya tampil di layar < 900px, 4 tab sesuai Stitch).
 */

$active = $activeTab ?? '';
$tabs = [
    ['key' => 'beranda',      'href' => app_url('index.php'),        'icon' => 'home',           'label' => 'Beranda'],
    ['key' => 'jadwal',       'href' => app_url('jadwal.php'),       'icon' => 'calendar_month', 'label' => 'Jadwal'],
    ['key' => 'info-layanan', 'href' => app_url('info-layanan.php'), 'icon' => 'info',           'label' => 'Alur'],
    ['key' => 'chatbot',      'href' => app_url('chatbot.php'),      'icon' => 'support_agent',  'label' => 'Chatbot'],
];
?>
<nav aria-label="Navigasi Utama Mobile" class="lc-bottom-nav">
  <div class="lc-bottom-nav-grid">
    <?php foreach ($tabs as $tab):
        $isActive = ($active === $tab['key']);
    ?>
      <a href="<?= e($tab['href']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?> class="lc-bottom-nav-item<?= $isActive ? ' is-active' : '' ?>">
        <?= lc_icon($tab['icon'], 'lc-icon') ?>
        <span><?= e($tab['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</nav>
