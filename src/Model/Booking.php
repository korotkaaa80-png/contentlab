<?php
class Booking
{
    public static function overlaps(int $hallId, string $dateStart, int $duration): bool
    {
        $st = Database::pdo()->prepare(
            "SELECT 1 FROM bookings
             WHERE hall_id = ? AND status <> 'cancelled'
               AND DATE_SUB(date_start, INTERVAL ? HOUR) < ?
               AND DATE_ADD(date_start, INTERVAL duration HOUR) > ?
             LIMIT 1"
        );
        $st->execute([$hallId, $duration, $dateStart, $dateStart]);
        return (bool)$st->fetch();
    }
}