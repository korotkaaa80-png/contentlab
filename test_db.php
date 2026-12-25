<?php
require __DIR__ . '/src/Database.php';
try {
    $pdo = Database::pdo();
    $count = $pdo->query("SELECT COUNT(*) FROM halls")->fetchColumn();
    echo "OK, залов в БД: $count";
} catch (Throwable $e) {
    echo "Ошибка: " . $e->getMessage();
}