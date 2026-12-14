<?php
/**
 * Menghasilkan file kalender .ics untuk tombol "Simpan Jadwal ke Kalender HP".
 */

require_once __DIR__ . '/../../config/database.php';

$id = (int) ($_GET['id'] ?? 0);
$pdo = get_db();

$stmt = $pdo->prepare('SELECT * FROM jadwal_posyandu WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$jadwal = $stmt->fetch();

if (!$jadwal) {
    http_response_code(404);
    exit('Jadwal tidak ditemukan.');
}

$dateCompact = str_replace('-', '', $jadwal['tanggal_kegiatan']);
$startCompact = str_replace(':', '', substr($jadwal['jam_mulai'], 0, 8));
$endCompact = str_replace(':', '', substr($jadwal['jam_selesai'], 0, 8));
$uid = 'posyandu-' . $jadwal['id'] . '@bausasran.id';

$cleanText = static fn(string $s): string => str_replace(["\r", "\n", ',', ';'], [' ', ' ', '\,', '\;'], $s);

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="jadwal-posyandu-bausasran-' . $jadwal['id'] . '.ics"');

echo "BEGIN:VCALENDAR\r\n";
echo "VERSION:2.0\r\n";
echo "PRODID:-//Lansia Care//Posyandu Bausasran//ID\r\n";
echo "BEGIN:VEVENT\r\n";
echo "UID:{$uid}\r\n";
echo "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
echo "DTSTART;TZID=Asia/Jakarta:{$dateCompact}T{$startCompact}\r\n";
echo "DTEND;TZID=Asia/Jakarta:{$dateCompact}T{$endCompact}\r\n";
echo "SUMMARY:" . $cleanText($jadwal['judul_kegiatan'] . ' (' . $jadwal['wilayah_rw'] . ')') . "\r\n";
echo "LOCATION:" . $cleanText($jadwal['nama_lokasi'] . ', ' . $jadwal['alamat_detail']) . "\r\n";
echo "DESCRIPTION:" . $cleanText('Harap membawa Buku KMS Lansia, fotokopi KTP Bausasran, dan botol air minum pribadi.') . "\r\n";
echo "END:VEVENT\r\n";
echo "END:VCALENDAR\r\n";
