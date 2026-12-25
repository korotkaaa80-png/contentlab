<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(Review::approvedLatest(6), JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'auth']);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$bookingId = (int)($in['booking_id'] ?? 0);
$rating    = (int)($in['rating'] ?? 0);
$comment   = trim((string)($in['comment'] ?? ''));

if ($bookingId <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['ok' => false, 'error' => 'Некорректные данные'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = Database::pdo();
$st = $pdo->prepare("SELECT user_id, status FROM bookings WHERE id = ?");
$st->execute([$bookingId]);
$b = $st->fetch();
if (!$b || (int)$b['user_id'] !== (int)$_SESSION['user_id'] || $b['status'] !== 'done') {
    echo json_encode(['ok' => false, 'error' => 'Отзыв можно оставить только к завершённой заявке'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo->prepare(
    "INSERT INTO reviews (booking_id, user_id, rating, comment, status)
     VALUES (?, ?, ?, ?, 'pending')"
)->execute([$bookingId, (int)$_SESSION['user_id'], $rating, $comment]);

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);