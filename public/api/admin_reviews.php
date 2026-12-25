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
        "SELECT r.*, u.full_name, h.name AS hall_name
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         JOIN bookings b ON b.id = r.booking_id
         JOIN halls h ON h.id = b.hall_id
         ORDER BY r.created_at DESC"
    )->fetchAll();
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $in['action'] ?? '';
$id = (int)($in['id'] ?? 0);

if ($action === 'approve') {
    $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?")->execute([$id]);
} elseif ($action === 'hide') {
    $pdo->prepare("UPDATE reviews SET status = 'hidden' WHERE id = ?")->execute([$id]);
}

echo json_encode(['ok' => true]);