<?php
/**
 * SC-05: Masuk Akun Multi-Role (Lansia/Wali vs Pengelola Kader)
 * Fidelity tinggi desain Stitch `sc_05_masuk_akun_multi_role`:
 * - Header kontekstual (`Kembali ke Beranda` + label)
 * - Tab pemilih peran (`Lansia / Wali` vs `Pengelola Kader`)
 * - Validasi CSRF & server-side, error message jelas Bahasa Indonesia
 * - Regenerasi session ID saat login berhasil
 */

require_once __DIR__ . '/includes/auth.php';

start_secure_session();
if (is_logged_in()) {
    $u = current_user();
    if ($u['role'] === 'pengelola') {
        redirect('modules/dashboard/index.php');
    }
    redirect('modules/warga/index.php');
}

$selectedRole = ($_POST['login_role'] ?? ($_GET['role'] ?? 'user')) === 'pengelola' ? 'pengelola' : 'user';
$identityVal = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();
    $identityVal = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $expectedRole = $selectedRole;

    $res = attempt_login($identityVal, $password, $expectedRole);
    if ($res['ok']) {
        $loggedUser = $res['user'];
        set_flash('success', 'Selamat datang, ' . $loggedUser['nama_lengkap'] . '.');
        if ($loggedUser['role'] === 'pengelola') {
            redirect('modules/dashboard/index.php');
        }
        redirect('modules/warga/index.php');
    } else {
        $error = $res['message'];
    }
}

$isUserRole = $selectedRole === 'user';
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="<?= e($csrf) ?>"/>
  <title>Masuk Akun Multi-Role — Lansia Care Kalurahan Bausasran</title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>"/>
</head>
<body class="lc-shell">
  <a href="#main-content" class="lc-skip-link">Langsung ke konten utama</a>

  <!-- Contextual Header (Identik SC-05) -->
  <header class="lc-header">
    <div class="lc-container lc-header-inner">
      <a href="<?= e(app_url('index.php')) ?>" class="lc-btn lc-btn-outline lc-btn-sm" style="border-color:transparent;">
        <?= lc_icon('arrow_back', 'lc-icon') ?>
        <span>Kembali ke Beranda</span>
      </a>
      <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface-variant);">Lansia Care • Kalurahan Bausasran</p>
    </div>
  </header>

  <main id="main-content" tabindex="-1" class="lc-container" style="flex:1;display:flex;align-items:center;justify-content:center;padding-top:32px;padding-bottom:120px;">
    <section class="lc-card" style="width:100%;max-width:460px;padding:32px 24px;gap:24px;">
      <div class="lc-stack-xs">
        <h1 class="lc-display">Masuk Akun</h1>
        <p class="lc-body">
          Pilih peran Anda untuk mengakses Catatan Sehatku (KMS Digital) atau Dashboard Kader.
        </p>
      </div>

      <?php
      $flash = get_flash();
      if ($flash):
      ?>
        <div class="lc-alert <?= $flash['type'] === 'error' ? 'lc-alert-error' : 'lc-alert-success' ?>" role="status">
          <?= lc_icon($flash['type'] === 'error' ? 'error' : 'check_circle', 'lc-icon') ?>
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>

      <div role="tablist" aria-label="Pilih peran akun" class="lc-tablist">
        <button id="role-user" type="button" role="tab" aria-selected="<?= $isUserRole ? 'true' : 'false' ?>" class="lc-tab">
          Lansia / Wali
        </button>
        <button id="role-kader" type="button" role="tab" aria-selected="<?= !$isUserRole ? 'true' : 'false' ?>" class="lc-tab">
          Pengelola Kader
        </button>
      </div>

      <form id="login-form" method="post" action="<?= e(app_url('login.php')) ?>" class="lc-stack-md" novalidate>
        <?= csrf_field() ?>
        <input id="login-role" type="hidden" name="login_role" value="<?= e($selectedRole) ?>"/>

        <div class="lc-field">
          <label id="id-label" for="login-id" class="lc-label">
            <?= $isUserRole ? 'Nomor HP atau ID Warga' : 'Username / ID Kader Posyandu' ?>
          </label>
          <input
            id="login-id"
            name="identity"
            type="text"
            required
            autocomplete="username"
            value="<?= e($identityVal) ?>"
            placeholder="<?= $isUserRole ? 'Contoh: 081234567899 atau warga' : 'Contoh: kader' ?>"
            class="lc-input"
          />
        </div>

        <div class="lc-field">
          <label for="login-pin" class="lc-label">Kata Sandi / PIN</label>
          <div class="lc-input-wrap">
            <input
              id="login-pin"
              name="password"
              type="password"
              required
              autocomplete="current-password"
              placeholder="<?= $isUserRole ? 'Masukkan PIN / Kata Sandi' : 'Masukkan Kata Sandi Kader' ?>"
              class="lc-input"
            />
            <button id="toggle-pin" type="button" aria-label="Tampilkan kata sandi" class="lc-input-eye">
              <span data-icon-show><?= lc_icon('visibility', 'lc-icon') ?></span>
              <span data-icon-hide hidden><?= lc_icon('visibility_off', 'lc-icon') ?></span>
            </button>
          </div>
        </div>

        <?php if ($error !== ''): ?>
          <div id="login-feedback" role="alert" class="lc-alert lc-alert-error">
            <?= lc_icon('error', 'lc-icon') ?>
            <span><?= e($error) ?></span>
          </div>
        <?php endif; ?>

        <button type="submit" class="lc-btn lc-btn-primary lc-btn-block">
          <?= lc_icon('login', 'lc-icon') ?>
          <span id="submit-label"><?= $isUserRole ? 'Masuk ke Catatan Sehatku' : 'Masuk ke Dashboard Kader' ?></span>
        </button>
      </form>

      <div class="lc-card lc-card-sm lc-card-secondary" style="box-shadow:none;gap:6px;">
        <span class="lc-label-sm" style="font-weight:700;color:var(--lc-primary);">Akun Demo Pengujian Lokal:</span>
        <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface);">
          <strong>Lansia / Wali:</strong> ID <code>081234567899</code> (atau <code>warga</code>) • PIN <code>123456</code>
        </p>
        <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface);">
          <strong>Pengelola Kader:</strong> ID <code>kader</code> • Sandi <code>kader123</code>
        </p>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/includes/a11y_widget.php'; ?>
  <script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>
</html>
