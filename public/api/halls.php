<?php
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'halls'    => Hall::all(),
    'services' => Service::all(),
], JSON_UNESCAPED_UNICODE);