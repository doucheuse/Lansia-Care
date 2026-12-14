<?php
/**
 * Layout Sidebar untuk Dashboard Pengelola / Kader Posyandu (Role: pengelola).
 * Variabel pemanggil:
 * - $pageTitle (string)
 * - $activeMenu ('dashboard' | 'pemeriksaan' | 'jadwal' | 'knowledge' | 'logs' | 'kontak')
 */

require_once __DIR__ . '/auth.php';
$adminUser = require_role('pengelola');
$csrf = csrf_token();
$activeMenu = $activeMenu ?? 'dashboard';
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — Dashboard Kader Lansia Care' : 'Dashboard Kader — Lansia Care';

$navItems = [
    ['key' => 'dashboard',   'href' => app_url('modules/dashboard/index.php'),      'icon' => 'dashboard',      'label' => 'Ringkasan Dashboard'],
    ['key' => 'pemeriksaan', 'href' => app_url('modules/pemeriksaan/index.php'),    'icon' => 'monitor_heart',  'label' => 'Pemeriksaan & KMS'],
    ['key' => 'jadwal',      'href' => app_url('modules/jadwal/index.php'),         'icon' => 'calendar_month', 'label' => 'Jadwal & Pengumuman'],
    ['key' => 'knowledge',   'href' => app_url('modules/knowledge/index.php'),      'icon' => 'menu_book',      'label' => 'Basis Pengetahuan (KM)'],
    ['key' => 'logs',        'href' => app_url('modules/log_pertanyaan/index.php'), 'icon' => 'forum',          'label' => 'Log Pertanyaan Warga'],
    ['key' => 'kontak',      'href' => app_url('modules/kontak/index.php'),         'icon' => 'contact_phone',  'label' => 'Kontak Kader & Faskes'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= e($csrf) ?>"/>
  <meta name="base-url" content="<?= e(rtrim(BASE_URL, '/')) ?>"/>
  <title><?= e($titleText) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>"/>
</head>
<body class="lc-admin-shell">
  <a href="#main-content" class="lc-skip-link">Langsung ke konten utama</a>

  <div class="lc-admin-topbar">
    <a href="<?= e(app_url('modules/dashboard/index.php')) ?>" class="lc-brand">
      <span class="lc-brand-mark" style="width:40px;height:40px;">
        <?= lc_icon('volunteer_activism', 'lc-icon') ?>
      </span>
      <div>
        <p class="lc-brand-title" style="font-size:1.05rem;">Dashboard Kader</p>
        <p class="lc-brand-sub" style="font-size:0.85rem;">Lansia Care Bausasran</p>
      </div>
    </a>
    <button id="admin-menu-toggle" type="button" aria-expanded="false" aria-controls="admin-sidebar" class="lc-btn lc-btn-secondary lc-btn-sm">
      <?= lc_icon('menu', 'lc-icon') ?>
      <span>Menu</span>
    </button>
  </div>

  <aside id="admin-sidebar" class="lc-sidebar" aria-label="Sidebar Pengelola Kader">
    <div class="lc-stack-lg">
      <a href="<?= e(app_url('index.php')) ?>" class="lc-brand" style="padding-bottom:16px;border-bottom:1px solid var(--lc-outline);">
        <span class="lc-brand-mark">
          <?= lc_icon('volunteer_activism', 'lc-icon-lg') ?>
        </span>
        <div>
          <p class="lc-brand-title">Lansia Care</p>
          <p class="lc-brand-sub">Admin Kader</p>
        </div>
      </a>

      <nav aria-label="Menu Pengelola" class="lc-sidebar-nav">
        <?php foreach ($navItems as $item):
            $isActive = ($activeMenu === $item['key']);
        ?>
          <a href="<?= e($item['href']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?> class="lc-sidebar-link<?= $isActive ? ' is-active' : '' ?>">
            <?= lc_icon($item['icon'], 'lc-icon') ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>

    <div class="lc-stack-sm" style="padding-top:16px;border-top:1px solid var(--lc-outline);">
      <div class="lc-card lc-card-sm lc-card-secondary" style="box-shadow:none;gap:2px;">
        <span class="lc-label-sm" style="color:var(--lc-primary);font-weight:700;">Pengelola Aktif</span>
        <strong style="color:var(--lc-on-surface);"><?= e($adminUser['nama_lengkap']) ?></strong>
        <span class="lc-label-sm"><?= e($adminUser['wilayah_rw'] ?? 'Kalurahan Bausasran') ?></span>
      </div>
      <a href="<?= e(app_url('index.php')) ?>" class="lc-btn lc-btn-outline lc-btn-sm lc-btn-block">
        <?= lc_icon('visibility', 'lc-icon') ?>
        <span>Lihat Portal Warga</span>
      </a>
      <a href="<?= e(app_url('logout.php')) ?>" class="lc-btn lc-btn-danger lc-btn-sm lc-btn-block">
        <?= lc_icon('logout', 'lc-icon') ?>
        <span>Keluar Akun</span>
      </a>
    </div>
  </aside>

  <div class="lc-admin-main">
    <main id="main-content" tabindex="-1" class="lc-admin-inner">
      <?php
      $flash = get_flash();
      if ($flash):
          $alertClass = $flash['type'] === 'error' ? 'lc-alert-error' : ($flash['type'] === 'warning' ? 'lc-alert-warning' : 'lc-alert-success');
          $alertIcon = $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warning' ? 'warning' : 'check_circle');
      ?>
        <div class="lc-alert <?= $alertClass ?>" role="status">
          <?= lc_icon($alertIcon, 'lc-icon') ?>
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>
