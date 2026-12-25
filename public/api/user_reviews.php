<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode([]); exit; }
$uid = (int)$_SESSION['user_id'];

$st = Database::pdo()->prepare(
    "SELECT r.*, h.name AS hall_name
     FROM reviews r
     JOIN bookings b ON b.id = r.booking_id
     JOIN halls h ON h.id = b.hall_id
     WHERE r.user_id = ? ORDER BY r.created_at DESC"
);
$st->execute([$uid]);
echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);