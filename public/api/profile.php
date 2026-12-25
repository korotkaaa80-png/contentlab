<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'auth']); exit; }
$uid = (int)$_SESSION['user_id'];
$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$phone = trim((string)($in['phone'] ?? ''));
$email = trim((string)($in['email'] ?? ''));
$newPass = (string)($in['newPassword'] ?? '');
$confirm = (string)($in['confirmPassword'] ?? '');

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Некорректный email'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($phone !== '' && !preg_match('/^\+?[0-9\-\s\(\)]{10,20}$/', $phone)) {
    echo json_encode(['ok' => false, 'error' => 'Некорректный телефон'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($newPass !== '' && strlen($newPass) < 8) {
    echo json_encode(['ok' => false, 'error' => 'Пароль ≥ 8 символов'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($newPass !== '' && $newPass !== $confirm) {
    echo json_encode(['ok' => false, 'error' => 'Пароли не совпадают'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = Database::pdo();
if ($newPass !== '') {
    $st = $pdo->prepare("UPDATE users SET phone=?, email=?, password_hash=? WHERE id=?");
    $st->execute([$phone, $email, password_hash($newPass, PASSWORD_DEFAULT), $uid]);
} else {
    $st = $pdo->prepare("UPDATE users SET phone=?, email=? WHERE id=?");
    $st->execute([$phone, $email, $uid]);
}
echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);