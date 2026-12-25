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
        $pdo->query("SELECT * FROM halls ORDER BY id")->fetchAll(),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if (($in['action'] ?? '') === 'price') {
    $id = (int)($in['id'] ?? 0);
    $price = max(0, (int)($in['base_price'] ?? 0));
    $pdo->prepare("UPDATE halls SET base_price = ? WHERE id = ?")->execute([$price, $id]);
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'unknown']);