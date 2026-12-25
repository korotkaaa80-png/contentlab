<?php
class Hall
{
    public static function all(): array
    {
        return Database::pdo()
            ->query("SELECT * FROM halls WHERE is_active = 1 ORDER BY id")
            ->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare("SELECT * FROM halls WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }
}