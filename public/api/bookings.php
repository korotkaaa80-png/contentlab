<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'auth']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

try {
    $res = BookingService::create((int)$_SESSION['user_id'], $input);
    echo json_encode(['ok' => true, 'id' => $res['id'], 'total' => $res['price']['total']], JSON_UNESCAPED_UNICODE);
} catch (DomainException $e) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'internal'], JSON_UNESCAPED_UNICODE);
}