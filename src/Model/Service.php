<?php
class Service
{
    public static function all(): array
    {
        return Database::pdo()
            ->query("SELECT * FROM services WHERE is_active = 1 ORDER BY id")
            ->fetchAll();
    }
}