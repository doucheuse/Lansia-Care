<?php
/**
 * Kumpulan fungsi utilitas umum, format Bahasa Indonesia, hitung medis Posyandu, & proteksi UU PDP.
 */

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/icons.php';

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan URL absolut relatif terhadap BASE_URL.
 */
function app_url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? $base . '/' : $base . '/' . $cleanPath;
}

/**
 * Redirect aman dan hentikan eksekusi.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') || str_starts_with($path, '/')
        ? $path
        : app_url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Simpan pesan flash sementara di session.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash_message'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }
}

/**
 * Ambil dan hapus pesan flash dari session.
 */
function get_flash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

/**
 * Salam kontekstual berdasarkan jam lokal WIB.
 */
function salam_waktu_id(): string
{
    $hour = (int) date('G');
    if ($hour < 11) {
        return 'Selamat Pagi, Ibu/Bapak.';
    }
    if ($hour < 15) {
        return 'Selamat Siang, Ibu/Bapak.';
    }
    if ($hour < 18) {
        return 'Selamat Sore, Ibu/Bapak.';
    }
    return 'Selamat Malam, Ibu/Bapak.';
}

/**
 * Format tanggal SQL (YYYY-MM-DD) menjadi format Bahasa Indonesia lengkap.
 */
function format_tanggal_id(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return $date;
    }

    $hari = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
    ];
    $bulan = [
        1  => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5  => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9  => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $namaHari = $hari[date('l', $timestamp)] ?? '';
    $tgl = (int) date('j', $timestamp);
    $namaBulan = $bulan[(int) date('n', $timestamp)] ?? '';
    $tahun = date('Y', $timestamp);

    return sprintf('%s, %d %s %s', $namaHari, $tgl, $namaBulan, $tahun);
}

/**
 * Format tanggal singkat (mis. 12 Des 2026).
 */
function format_tanggal_singkat_id(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    return sprintf('%d %s %s', (int) date('j', $ts), $bulan[(int) date('n', $ts)] ?? '', date('Y', $ts));
}

/**
 * Format tanggal + hari singkat untuk kartu jadwal (mis. Sabtu, 14 Des 2026).
 */
function format_hari_tanggal_singkat_id(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $hari = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
    ];
    return ($hari[date('l', $ts)] ?? '') . ', ' . format_tanggal_singkat_id($date);
}

/**
 * Format rentang waktu WIB (mis. 08.00 – 11.00 WIB).
 */
function format_waktu_wib(string $jamMulai, string $jamSelesai): string
{
    $start = str_replace(':', '.', substr($jamMulai, 0, 5));
    $end = str_replace(':', '.', substr($jamSelesai, 0, 5));
    return "{$start} – {$end} WIB";
}

/**
 * Hitung Indeks Massa Tubuh (IMT) = BB (kg) / TB (m)^2.
 */
function hitung_imt(?float $beratKg, ?float $tinggiCm): ?float
{
    if ($beratKg === null || $tinggiCm === null || $beratKg <= 0 || $tinggiCm <= 0) {
        return null;
    }
    $tinggiM = $tinggiCm / 100.0;
    return round($beratKg / ($tinggiM * $tinggiM), 1);
}

/**
 * Klasifikasi status IMT & skor komponen MNA.
 *
 * @return array{label: string, badge: string}
 */
function status_imt(?float $imt): array
{
    if ($imt === null) {
        return ['label' => 'Belum diukur', 'badge' => 'neutral'];
    }
    if ($imt < 18.5) {
        return ['label' => 'Berat Kurang', 'badge' => 'warning'];
    }
    if ($imt <= 23.0) {
        return ['label' => 'Gizi Baik', 'badge' => 'success'];
    }
    if ($imt <= 27.0) {
        return ['label' => 'Berlebih', 'badge' => 'warning'];
    }
    return ['label' => 'Obesitas', 'badge' => 'error'];
}

/**
 * Klasifikasi status Tekanan Darah (Hipertensi) berdasarkan aturan Posyandu Lansia.
 *
 * @return array{label: string, badge: string}
 */
function status_tekanan_darah(?int $sys, ?int $dia): array
{
    if ($sys === null || $dia === null) {
        return ['label' => 'Belum diukur', 'badge' => 'neutral'];
    }
    if ($sys >= 160 || $dia >= 100) {
        return ['label' => 'Tinggi (Perlu Rujukan)', 'badge' => 'error'];
    }
    if ($sys >= 140 || $dia >= 90) {
        return ['label' => 'Waspada Hipertensi', 'badge' => 'warning'];
    }
    if ($sys < 90 || $dia < 60) {
        return ['label' => 'Tensi Rendah', 'badge' => 'warning'];
    }
    return ['label' => 'Normal', 'badge' => 'success'];
}

/**
 * Klasifikasi status Gula Darah Sewaktu (mg/dL).
 *
 * @return array{label: string, badge: string}
 */
function status_gula_darah(?int $mgDl): array
{
    if ($mgDl === null) {
        return ['label' => 'Tidak dicek', 'badge' => 'neutral'];
    }
    if ($mgDl >= 200) {
        return ['label' => 'Tinggi (Perlu Evaluasi)', 'badge' => 'error'];
    }
    if ($mgDl >= 140) {
        return ['label' => 'Perlu Dipantau', 'badge' => 'warning'];
    }
    if ($mgDl < 70) {
        return ['label' => 'Rendah', 'badge' => 'warning'];
    }
    return ['label' => 'Normal', 'badge' => 'success'];
}

/**
 * Proteksi UU PDP: mendeteksi dan menyensor deretan angka sensitif seperti NIK/KK (11-16 digit) atau nomor HP.
 *
 * @return array{cleaned: string, has_sensitive: bool}
 */
function sanitize_sensitive_input(string $text): array
{
    $hasSensitive = false;
    $cleaned = $text;

    if (preg_match('/\b\d{11,16}\b/', $cleaned)) {
        $hasSensitive = true;
        $cleaned = preg_replace('/\b\d{11,16}\b/', '[DATA-PRIBADI-DISENSOR]', $cleaned) ?? $cleaned;
    }

    if (preg_match('/(?:\+62|62|0)8[\d\-\s]{7,13}/', $cleaned)) {
        $hasSensitive = true;
        $cleaned = preg_replace('/(?:\+62|62|0)8[\d\-\s]{7,13}/', '[NOMOR-KONTAK-DISENSOR]', $cleaned) ?? $cleaned;
    }

    return [
        'cleaned'       => trim($cleaned),
        'has_sensitive' => $hasSensitive,
    ];
}

/**
 * Normalisasi nomor WhatsApp ke format 628xxx untuk tautan wa.me.
 */
function format_wa_number(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8')) {
        return '62' . $digits;
    }
    return $digits;
}

/**
 * Hitung parameter pagination aman.
 */
function paginate_params(int $totalItems, int $perPage = 10, int $requestedPage = 1): array
{
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int) ceil($totalItems / $perPage));
    $currentPage = max(1, min($requestedPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total_items'  => $totalItems,
        'per_page'     => $perPage,
        'total_pages'  => $totalPages,
        'current_page' => $currentPage,
        'offset'       => $offset,
    ];
}

/**
 * Render HTML navigasi pagination.
 */
function render_pagination(array $pager, string $basePath, array $extraQuery = []): string
{
    if ($pager['total_pages'] <= 1) {
        return '';
    }

    $buildUrl = static function (int $page) use ($basePath, $extraQuery): string {
        $params = array_merge($extraQuery, ['page' => $page]);
        return app_url($basePath) . '?' . http_build_query($params);
    };

    $html = '<nav aria-label="Navigasi Halaman" class="lc-pagination">';
    $html .= '<span class="lc-label-sm">Halaman <strong>' . $pager['current_page'] . '</strong> dari <strong>' . $pager['total_pages'] . '</strong> (' . $pager['total_items'] . ' data)</span>';
    $html .= '<div class="lc-page-list">';

    if ($pager['current_page'] > 1) {
        $html .= '<a href="' . e($buildUrl($pager['current_page'] - 1)) . '" class="lc-page-btn">Sebelumnya</a>';
    }

    $start = max(1, $pager['current_page'] - 2);
    $end = min($pager['total_pages'], $pager['current_page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $activeClass = $i === $pager['current_page'] ? ' is-active' : '';
        $html .= '<a href="' . e($buildUrl($i)) . '" class="lc-page-btn' . $activeClass . '"' . ($i === $pager['current_page'] ? ' aria-current="page"' : '') . '>' . $i . '</a>';
    }

    if ($pager['current_page'] < $pager['total_pages']) {
        $html .= '<a href="' . e($buildUrl($pager['current_page'] + 1)) . '" class="lc-page-btn">Berikutnya</a>';
    }

    $html .= '</div></nav>';
    return $html;
}
