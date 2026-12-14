<?php
/**
 * Header Publik Utama — Fidelity tinggi desain Stitch (SC-01 s.d. SC-03).
 * Variabel pemanggil:
 * - $pageTitle (string)
 * - $activeTab ('beranda' | 'jadwal' | 'info-layanan' | 'chatbot' | '')
 * - $compactMain (bool, opsional)
 */

require_once __DIR__ . '/auth.php';
start_secure_session();
$csrf = csrf_token();
$user = current_user();
$active = $activeTab ?? '';
$titleText = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — Lansia Care Kalurahan Bausasran' : 'Lansia Care — Kalurahan Bausasran';

$desktopNav = [
    ['key' => 'beranda',      'href' => app_url('index.php'),        'label' => 'Beranda'],
    ['key' => 'jadwal',       'href' => app_url('jadwal.php'),       'label' => 'Jadwal & Kegiatan'],
    ['key' => 'info-layanan', 'href' => app_url('info-layanan.php'), 'label' => 'Info & Alur Layanan'],
    ['key' => 'chatbot',      'href' => app_url('chatbot.php'),      'label' => 'Chatbot'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
  <meta name="csrf-token" content="<?= e($csrf) ?>"/>
  <meta name="base-url" content="<?= e(rtrim(BASE_URL, '/')) ?>"/>
  <title><?= e($titleText) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>"/>
</head>
<body class="lc-shell">
  <a href="#main-content" class="lc-skip-link">Langsung ke konten utama</a>

  <header class="lc-header">
    <div class="lc-container lc-header-inner">
      <a href="<?= e(app_url('index.php')) ?>" class="lc-brand">
        <span class="lc-brand-mark">
          <?= lc_icon('volunteer_activism', 'lc-icon-lg') ?>
        </span>
        <div>
          <p class="lc-brand-title">Lansia Care</p>
          <p class="lc-brand-sub">Posyandu Bausasran</p>
        </div>
      </a>

      <nav aria-label="Navigasi Utama Desktop" class="lc-desktop-nav">
        <?php foreach ($desktopNav as $nav):
            $isAct = ($active === $nav['key']);
        ?>
          <a href="<?= e($nav['href']) ?>"<?= $isAct ? ' aria-current="page"' : '' ?> class="lc-nav-link<?= $isAct ? ' is-active' : '' ?>">
            <span><?= e($nav['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="lc-header-actions">
        <?php if ($user && $user['role'] === 'pengelola'): ?>
          <a href="<?= e(app_url('modules/dashboard/index.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
            <?= lc_icon('dashboard', 'lc-icon') ?>
            <span>Dashboard Kader</span>
          </a>
        <?php elseif ($user && $user['role'] === 'user'): ?>
          <a href="<?= e(app_url('modules/warga/index.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
            <?= lc_icon('monitor_heart', 'lc-icon') ?>
            <span>Catatan Sehatku</span>
          </a>
        <?php else: ?>
          <a href="<?= e(app_url('login.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
            <?= lc_icon('person', 'lc-icon') ?>
            <span>Masuk Akun</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main id="main-content" tabindex="-1" class="lc-container lc-main<?= !empty($compactMain) ? ' lc-main-compact' : '' ?>">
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
