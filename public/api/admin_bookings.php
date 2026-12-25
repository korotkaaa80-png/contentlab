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
    $rows = $pdo->query(
        "SELECT b.*, u.full_name, h.name AS hall_name
         FROM bookings b
         JOIN users u ON u.id = b.user_id
         JOIN halls h ON h.id = b.hall_id
         ORDER BY b.created_at DESC"
    )->fetchAll();
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if (($in['action'] ?? '') === 'status') {
    $id = (int)($in['id'] ?? 0);
    $st = (string)($in['status'] ?? '');
    if (!in_array($st, ['new','scheduled','done','cancelled'], true)) {
        echo json_encode(['ok' => false, 'error' => 'bad status']);
        exit;
    }
    $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?")->execute([$st, $id]);
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'unknown']);