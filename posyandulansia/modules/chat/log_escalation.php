<?php
/**
 * Endpoint AJAX pencatat eskalasi pertanyaan ke WhatsApp Kader.
 */

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

verify_csrf_or_abort(null, true);

$logId = (int) ($_POST['log_id'] ?? 0);
if ($logId > 0) {
    $pdo = get_db();
    $stmt = $pdo->prepare('UPDATE question_logs SET escalated_to_wa = 1 WHERE id = :id');
    $stmt->execute([':id' => $logId]);
}

echo json_encode(['ok' => true]);
