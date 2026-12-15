<?php
/**
 * Konfigurasi environment aplikasi Lansia Care.
 * Mendukung environment variables (Railway/hosting/dotenv) dengan fallback default lokal XAMPP.
 */

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Lansia Care — Posyandu Bausasran');
}
if (!defined('APP_SUBTITLE')) {
    define('APP_SUBTITLE', 'Posyandu Bausasran');
}

// Muat file .env jika ada di root proyek
$dotenvPath = dirname(__DIR__) . '/.env';
if (is_readable($dotenvPath)) {
    $lines = file($dotenvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $parts = explode('=', $trimmed, 2);
        if (count($parts) === 2) {
            $k = trim($parts[0]);
            $v = trim($parts[1], " \t\n\r\0\x0B'\"");
            if (getenv($k) === false && !isset($_ENV[$k])) {
                putenv($k . '=' . $v);
                $_ENV[$k] = $v;
            }
        }
    }
}

$envGet = static function (string $key, string $default): string {
    $val = getenv($key);
    if ($val === false || $val === '') {
        $val = $_ENV[$key] ?? $default;
    }
    return (string) $val;
};

if (!defined('BASE_URL')) {
    $customBase = $envGet('APP_BASE_URL', '');
    if ($customBase !== '') {
        define('BASE_URL', $customBase === '/' ? '' : '/' . trim($customBase, '/'));
    } else {
        $detectedBase = '/posyandulansia';
        if (!empty($_SERVER['DOCUMENT_ROOT']) && !empty($_SERVER['SCRIPT_FILENAME'])) {
            $docRoot = str_replace('\\', '/', realpath((string) $_SERVER['DOCUMENT_ROOT']) ?: '');
            $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
            if ($docRoot !== '' && $appRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
                $rel = substr($appRoot, strlen($docRoot));
                $detectedBase = $rel === '' ? '' : '/' . trim($rel, '/');
            }
        }
        define('BASE_URL', $detectedBase);
    }
}

// Konfigurasi Database MySQL/MariaDB (mendukung MYSQLHOST/MYSQLPORT/MYSQLDATABASE/MYSQLUSER/MYSQLPASSWORD atau DB_*)
$defaultHost = $envGet('MYSQLHOST', 'localhost');
$defaultPort = $envGet('MYSQLPORT', '3306');
$defaultName = $envGet('MYSQLDATABASE', 'lansia_care');
$defaultUser = $envGet('MYSQLUSER', 'root');
$defaultPass = $envGet('MYSQLPASSWORD', '');

if (!defined('DB_HOST')) {
    define('DB_HOST', $envGet('DB_HOST', $defaultHost));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', $envGet('DB_PORT', $defaultPort));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', $envGet('DB_NAME', $defaultName));
}
if (!defined('DB_USER')) {
    define('DB_USER', $envGet('DB_USER', $defaultUser));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', $envGet('DB_PASS', $defaultPass));
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', $envGet('DB_CHARSET', 'utf8mb4'));
}
// Konfigurasi Gemini AI untuk Asisten Tanya-Jawab
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', $envGet('GEMINI_API_KEY', ''));
}
if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', $envGet('GEMINI_MODEL', 'gemini-3.5-flash-lite'));
}
if (!defined('GEMINI_API_TIMEOUT')) {
    define('GEMINI_API_TIMEOUT', 15);
}
// Zona waktu lokal Yogyakarta (WIB)
date_default_timezone_set('Asia/Jakarta');
