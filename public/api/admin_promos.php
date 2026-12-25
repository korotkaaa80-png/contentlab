<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(
        $pdo->query("SELECT * FROM promo_codes ORDER BY id DESC")->fetchAll(),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$code  = strtoupper(trim((string)($in['code'] ?? '')));
$type  = ($in['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
$value = (int)($in['discount_value'] ?? 0);
$valid = !empty($in['valid_until']) ? (string)$in['valid_until'] : null;
$limit = !empty($in['usage_limit']) ? (int)$in['usage_limit'] : null;

if ($code === '' || $value <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Проверьте поля'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $st = $pdo->prepare(
        "INSERT INTO promo_codes (code, discount_type, discount_value, valid_until, usage_limit)
         VALUES (?, ?, ?, ?, ?)"
    );
    $st->execute([$code, $type, $value, $valid, $limit]);
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => 'Код уже существует'], JSON_UNESCAPED_UNICODE);
}