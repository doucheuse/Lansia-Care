<?php
/**
 * Koneksi PDO singleton ke MySQL/MariaDB.
 */

require_once __DIR__ . '/env.php';

/**
 * Mengembalikan instance PDO yang terkonfigurasi aman.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        error_log('Database connection error: ' . $e->getMessage());
        exit('Maaf, sistem belum dapat terhubung ke basis data. Pastikan layanan MySQL XAMPP aktif dan database lansia_care sudah diimpor.');
    }
}
