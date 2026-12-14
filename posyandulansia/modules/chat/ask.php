<?php
/**
 * Endpoint AJAX Chatbot AI (POST).
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/chatbot_engine.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

verify_csrf_or_abort(null, true);

$pdo = get_db();
$question = (string) ($_POST['question'] ?? '');
$inputMode = (string) ($_POST['input_mode'] ?? 'text');
$result = process_chatbot_question($pdo, $question, $inputMode);

echo json_encode($result, JSON_UNESCAPED_UNICODE);
