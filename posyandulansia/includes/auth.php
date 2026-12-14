<?php
/**
 * Manajemen Session Aman, Token CSRF, Autentikasi Multi-Role, dan Otorisasi.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helper.php';

/**
 * Memulai session PHP dengan pengaturan keamanan dasar.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Mengambil atau membuat token CSRF pada session aktif.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF untuk form HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi token CSRF pada request POST/mutasi.
 */
function verify_csrf_or_abort(?string $token = null, bool $isJson = false): void
{
    start_secure_session();
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $valid = !empty($_SESSION['csrf_token']) && is_string($submitted) && hash_equals($_SESSION['csrf_token'], $submitted);

    if (!$valid) {
        http_response_code(403);
        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'      => false,
                'message' => 'Sesi keamanan (CSRF) tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.',
            ]);
            exit;
        }
        exit('<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>403 - Permintaan Ditolak</title></head><body><h1>403 - Permintaan Ditolak</h1><p>Token keamanan (CSRF) tidak valid atau telah kedaluwarsa. Silakan kembali dan muat ulang halaman.</p></body></html>');
    }
}

/**
 * Mengembalikan data user yang sedang login, atau null jika belum login.
 */
function current_user(): ?array
{
    start_secure_session();
    return $_SESSION['user'] ?? null;
}

/**
 * Mengecek apakah pengguna sudah login.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Mengecek apakah role pengguna saat ini termasuk salah satu role yang diizinkan.
 */
function has_role(string ...$roles): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }
    return in_array($user['role'], $roles, true);
}

/**
 * Proses autentikasi pengguna (username, nomor HP, atau email + kata sandi/PIN).
 * Jika $expectedRole diberikan ('user' atau 'pengelola'), menolak peran yang tidak sesuai.
 *
 * @return array{ok: bool, message: string, user?: array}
 */
function attempt_login(string $identity, string $password, ?string $expectedRole = null): array
{
    start_secure_session();
    $identity = trim($identity);

    if ($identity === '' || $password === '') {
        return ['ok' => false, 'message' => 'Mohon lengkapi ID (Nomor HP/Username) dan kata sandi/PIN terlebih dahulu.'];
    }

    $normalizedPhone = preg_replace('/[\s\-]+/', '', $identity) ?? $identity;

    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, username, phone, nama_lengkap, email, password_hash, role, wilayah_rw, linked_lansia_id, is_active
         FROM users
         WHERE (username = :u OR email = :e OR phone = :p)
         LIMIT 1'
    );
    $stmt->execute([
        ':u' => $identity,
        ':e' => $identity,
        ':p' => $normalizedPhone,
    ]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'message' => 'ID warga/kader atau kata sandi/PIN yang Anda masukkan salah.'];
    }

    if ((int) $user['is_active'] !== 1) {
        return ['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi koordinator kader.'];
    }

    if ($expectedRole !== null && in_array($expectedRole, ['user', 'pengelola'], true) && $user['role'] !== $expectedRole) {
        $roleLabel = $expectedRole === 'pengelola' ? 'Pengelola Kader' : 'Lansia / Wali';
        return ['ok' => false, 'message' => 'Akun ini tidak terdaftar pada peran ' . $roleLabel . '. Silakan pilih tab peran yang sesuai.'];
    }

    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['user'] = [
        'id'               => (int) $user['id'],
        'username'         => $user['username'],
        'phone'            => $user['phone'],
        'nama_lengkap'     => $user['nama_lengkap'],
        'email'            => $user['email'],
        'role'             => $user['role'],
        'wilayah_rw'       => $user['wilayah_rw'],
        'linked_lansia_id' => $user['linked_lansia_id'] !== null ? (int) $user['linked_lansia_id'] : null,
    ];

    return [
        'ok'      => true,
        'message' => 'Berhasil masuk ke sistem.',
        'user'    => $_SESSION['user'],
    ];
}

/**
 * Keluar dari sistem secara aman.
 */
function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Mewajibkan pengguna sudah login; jika belum, arahkan ke halaman login.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Mewajibkan pengguna memiliki salah satu role yang diizinkan; jika tidak, kirim HTTP 403.
 */
function require_role(string ...$allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        $homeLink = $user['role'] === 'pengelola' ? app_url('modules/dashboard/index.php') : app_url('modules/warga/index.php');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<title>Akses Ditolak — Lansia Care</title>';
        echo '<link rel="stylesheet" href="' . e(app_url('assets/css/app.css')) . '">';
        echo '</head><body class="lc-shell" style="align-items:center;justify-content:center;padding:24px;">';
        echo '<section class="lc-card" style="max-width:480px;width:100%;border-color:var(--lc-error);">';
        echo '<span class="lc-badge lc-badge-error" style="align-self:flex-start;">403 • Akses Ditolak</span>';
        echo '<h1 class="lc-h1">Halaman Khusus Pengelola</h1>';
        echo '<p class="lc-body">Maaf, akun Anda (peran: <strong>' . e($user['role']) . '</strong>) tidak memiliki hak akses untuk membuka halaman ini.</p>';
        echo '<div class="lc-row-wrap" style="padding-top:8px;">';
        echo '<a href="' . e($homeLink) . '" class="lc-btn lc-btn-primary">Kembali ke Halaman Anda</a>';
        echo '<a href="' . e(app_url('logout.php')) . '" class="lc-btn lc-btn-secondary">Keluar Akun</a>';
        echo '</div></section></body></html>';
        exit;
    }
    return $user;
}
