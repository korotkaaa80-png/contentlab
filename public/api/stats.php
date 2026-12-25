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

$total   = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$new     = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn();
$revenue = (int)$pdo->query("SELECT COALESCE(SUM(total_price),0) FROM bookings WHERE status<>'cancelled'")->fetchColumn();

$rows = $pdo->query(
    "SELECT YEARWEEK(created_at, 1) AS yw, SUM(total_price) AS sum
     FROM bookings WHERE status<>'cancelled'
     GROUP BY yw ORDER BY yw DESC LIMIT 8"
)->fetchAll();
$rows = array_reverse($rows);

$revenueByWeek = array_map(function($r) {
    $year = substr($r['yw'], 0, 4);
    $week = substr($r['yw'], 4);
    return ['label' => "Нд $week/$year", 'sum' => (int)$r['sum']];
}, $rows);

$byHall = $pdo->query(
    "SELECT h.name, COUNT(b.id) AS count
     FROM halls h
     LEFT JOIN bookings b ON b.hall_id = h.id
     GROUP BY h.id"
)->fetchAll();

$pop = $pdo->query(
    "SELECT s.name, COUNT(*) AS cnt
     FROM booking_services bs
     JOIN services s ON s.id = bs.service_id
     GROUP BY s.id
     ORDER BY cnt DESC
     LIMIT 1"
)->fetch();

echo json_encode([
    'total'         => $total,
    'new'           => $new,
    'revenue'       => $revenue,
    'popular'       => $pop['name'] ?? null,
    'revenueByWeek' => $revenueByWeek,
    'byHall'        => $byHall,
], JSON_UNESCAPED_UNICODE);