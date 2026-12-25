<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode([]); exit; }
$uid = (int)$_SESSION['user_id'];
$pdo = Database::pdo();

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $st = $pdo->prepare(
        "SELECT b.*, h.name AS hall_name
         FROM bookings b JOIN halls h ON h.id = b.hall_id
         WHERE b.user_id = ? ORDER BY b.created_at DESC"
    );
    $st->execute([$uid]);
    echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if (($in['action'] ?? '') === 'cancel') {
    $id = (int)($in['id'] ?? 0);
    $st = $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status='new'");
    $st->execute([$id, $uid]);
    echo json_encode(['ok' => $st->rowCount() > 0], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode(['ok' => false, 'error' => 'unknown']);