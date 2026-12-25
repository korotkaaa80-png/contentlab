<?php
session_start();
require __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;

try {
    if ($action === 'register') {
        $login = trim((string)($input['login'] ?? ''));
        $pass  = (string)($input['password'] ?? '');
        $name  = trim((string)($input['fullName'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $consent = !empty($input['consentPD']);

        if (mb_strlen($login) < 6) throw new InvalidArgumentException('Логин должен быть не менее 6 символов');
        if (strlen($pass) < 8)     throw new InvalidArgumentException('Пароль должен быть не менее 8 символов');
        if ($name === '')          throw new InvalidArgumentException('Введите ФИО');
        if (!$consent)             throw new InvalidArgumentException('Нужно согласие на обработку ПДн');

        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT id FROM users WHERE LOWER(login) = LOWER(?)");
        $st->execute([$login]);
        if ($st->fetch()) throw new DomainException('Логин уже занят');

        $ins = $pdo->prepare(
            "INSERT INTO users (login, password_hash, full_name, phone, email, role, consent_pd)
             VALUES (?, ?, ?, ?, ?, 'user', 1)"
        );
        $ins->execute([$login, password_hash($pass, PASSWORD_DEFAULT), $name, $phone, $email]);

        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'login') {
        $login = trim((string)($input['login'] ?? ''));
        $pass  = (string)($input['password'] ?? '');

        $st = Database::pdo()->prepare("SELECT * FROM users WHERE LOWER(login) = LOWER(?)");
        $st->execute([$login]);
        $u = $st->fetch();
        if (!$u || !password_verify($pass, $u['password_hash'])) {
            throw new DomainException('Неверный логин или пароль');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['role']    = $u['role'];

        echo json_encode([
            'ok'       => true,
            'role'     => $u['role'],
            'redirect' => $u['role'] === 'admin' ? 'admin.php' : 'cabinet.php',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'logout') {
        session_destroy();
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'me') {
        echo json_encode([
            'ok'   => !empty($_SESSION['user_id']),
            'role' => $_SESSION['role'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'unknown action']);
} catch (DomainException | InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'internal'], JSON_UNESCAPED_UNICODE);
}