<?php
class PromoCode
{
    public static function findActive(string $code): ?array
    {
        $st = Database::pdo()->prepare(
            "SELECT * FROM promo_codes
             WHERE code = ? AND is_active = 1
               AND (valid_until IS NULL OR valid_until >= CURDATE())
               AND (usage_limit IS NULL OR used_count < usage_limit)
             LIMIT 1"
        );
        $st->execute([strtoupper($code)]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function bumpUsage(int $id): void
    {
        Database::pdo()
            ->prepare("UPDATE promo_codes SET used_count = used_count + 1 WHERE id = ?")
            ->execute([$id]);
    }
}