<?php
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$hall = Hall::find((int)($input['hall_id'] ?? 0));
if (!$hall) { http_response_code(404); echo json_encode(['error' => 'hall not found']); exit; }

$dateStart = (string)($input['date_start'] ?? '');
$duration  = max(1, (int)($input['duration'] ?? 1));
$services  = array_map('intval', (array)($input['services'] ?? []));
$promo     = $input['promo'] ?? null;

echo json_encode(
    PricingService::calc($hall, $dateStart, $duration, $services, $promo),
    JSON_UNESCAPED_UNICODE
);