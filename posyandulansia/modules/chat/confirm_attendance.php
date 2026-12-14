<?php
/**
 * Endpoint untuk mencatat konfirmasi minat hadir cek tensi (tanpa NIK / data medis sensitif).
 */

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

verify_csrf_or_abort(null, true);

$jadwalId = (int) ($_POST['jadwal_id'] ?? 0);
$nama = trim((string) ($_POST['nama_panggilan'] ?? ''));
$rw = trim((string) ($_POST['wilayah_rw'] ?? ''));
$catatan = trim((string) ($_POST['catatan_non_medis'] ?? ''));

if ($jadwalId <= 0 || $nama === '' || $rw === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Nama panggilan, wilayah RW, dan jadwal Posyandu wajib diisi.']);
    exit;
}

// Proteksi UU PDP: cegah input NIK/nomor HP di catatan
$namaCheck = sanitize_sensitive_input($nama);
$catatanCheck = sanitize_sensitive_input($catatan);
if ($namaCheck['has_sensitive'] || $catatanCheck['has_sensitive']) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Demi privasi (UU PDP), mohon tidak menuliskan NIK, nomor KK, atau nomor HP pada form ini.']);
    exit;
}

$pdo = get_db();
$stmtJadwal = $pdo->prepare("SELECT id, tanggal_kegiatan, nama_lokasi FROM jadwal_posyandu WHERE id = :id AND status = 'Akan Datang' LIMIT 1");
$stmtJadwal->execute([':id' => $jadwalId]);
$jadwal = $stmtJadwal->fetch();

if (!$jadwal) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Jadwal Posyandu aktif tidak ditemukan.']);
    exit;
}

$user = current_user();
$stmtInsert = $pdo->prepare(
    'INSERT INTO konfirmasi_kehadiran (jadwal_id, user_id, nama_panggilan, wilayah_rw, catatan_non_medis, status_hadir)
     VALUES (:jid, :uid, :nama, :rw, :catatan, :status)'
);
$stmtInsert->execute([
    ':jid'     => $jadwalId,
    ':uid'     => $user ? (int) $user['id'] : null,
    ':nama'    => mb_substr($nama, 0, 80, 'UTF-8'),
    ':rw'      => mb_substr($rw, 0, 30, 'UTF-8'),
    ':catatan' => $catatan !== '' ? mb_substr($catatan, 0, 200, 'UTF-8') : null,
    ':status'  => 'Terdaftar',
]);

echo json_encode([
    'ok'      => true,
    'message' => 'Matur nuwun! Kehadiran awal ' . $nama . ' pada ' . format_tanggal_id($jadwal['tanggal_kegiatan']) . ' di ' . $jadwal['nama_lokasi'] . ' sudah tercatat.',
], JSON_UNESCAPED_UNICODE);
