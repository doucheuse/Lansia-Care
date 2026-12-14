<?php
/**
 * Konfigurasi environment aplikasi Lansia Care.
 * Mendeteksi BASE_URL secara otomatis agar berjalan di subpath XAMPP mana pun.
 */

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Lansia Care — Posyandu Bausasran');
}
if (!defined('APP_SUBTITLE')) {
    define('APP_SUBTITLE', 'Posyandu Bausasran');
}
if (!defined('BASE_URL')) {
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

// Konfigurasi Database MySQL/MariaDB (default XAMPP)
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'lansia_care');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

// Zona waktu lokal Yogyakarta (WIB)
date_default_timezone_set('Asia/Jakarta');
