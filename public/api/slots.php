<?php
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$hallId = (int)($_GET['hall_id'] ?? 0);
$date   = $_GET['date'] ?? date('Y-m-d');

$st = Database::pdo()->prepare(
    "SELECT date_start, duration FROM bookings
     WHERE hall_id = ? AND status <> 'cancelled' AND DATE(date_start) = ?"
);
$st->execute([$hallId, $date]);
echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);