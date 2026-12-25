<?php
class Review
{
    public static function approvedLatest(int $limit = 6): array
    {
        $st = Database::pdo()->prepare(
            "SELECT r.*, h.name AS hall_name,
                    CONCAT(SUBSTRING_INDEX(u.full_name,' ',1),' ',
                           LEFT(SUBSTRING_INDEX(SUBSTRING_INDEX(u.full_name,' ',2),' ',-1),1),'.') AS author_name
             FROM reviews r
             JOIN bookings b ON b.id = r.booking_id
             JOIN halls h    ON h.id = b.hall_id
             JOIN users u    ON u.id = r.user_id
             WHERE r.status = 'approved'
             ORDER BY r.created_at DESC
             LIMIT ?"
        );
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }
}