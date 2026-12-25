<?php
class BookingService
{
    public static function create(int $userId, array $input): array
    {
        $hall = Hall::find((int)$input['hall_id']);
        if (!$hall) throw new InvalidArgumentException('Зал не найден');

        $dateStart = $input['date_start'];
        $duration  = (int)$input['duration'];
        $startHour = (int)substr($dateStart, 11, 2);
        if ($startHour + $duration > 22)
            throw new InvalidArgumentException('Съёмка должна заканчиваться не позднее 22:00');

        $services = array_map('intval', (array)($input['services'] ?? []));
        $promo    = $input['promo'] ?? null;

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                "SELECT 1 FROM bookings
                 WHERE hall_id = ? AND status <> 'cancelled'
                   AND DATE_SUB(date_start, INTERVAL ? HOUR) < ?
                   AND DATE_ADD(date_start, INTERVAL duration HOUR) > ?
                 LIMIT 1 FOR UPDATE"
            );
            $st->execute([(int)$hall['id'], $duration, $dateStart, $dateStart]);
            if ($st->fetch()) {
                $pdo->rollBack();
                throw new DomainException('Слот уже занят');
            }

            $price = PricingService::calc($hall, $dateStart, $duration, $services, $promo);

            $ins = $pdo->prepare(
                "INSERT INTO bookings (user_id, hall_id, date_start, duration, status, payment, promo_id, total_price)
                 VALUES (?, ?, ?, ?, 'new', ?, ?, ?)"
            );
            $promoId = null;
            if (!empty($price['breakdown']['promo'])) {
                $stP = $pdo->prepare("SELECT id FROM promo_codes WHERE code = ?");
                $stP->execute([$price['breakdown']['promo']]);
                $promoId = $stP->fetchColumn() ?: null;
            }
            $ins->execute([
                $userId, (int)$hall['id'], $dateStart, $duration,
                $input['payment'] === 'sbp' ? 'sbp' : 'onsite',
                $promoId, $price['total']
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            if ($services) {
                $stS = $pdo->prepare("SELECT price FROM services WHERE id = ?");
                $inS = $pdo->prepare("INSERT INTO booking_services (booking_id, service_id, price_at_moment) VALUES (?,?,?)");
                foreach ($services as $sid) {
                    $stS->execute([$sid]);
                    $p = $stS->fetchColumn();
                    if ($p !== false) $inS->execute([$bookingId, $sid, $p]);
                }
            }
            if ($promoId) PromoCode::bumpUsage((int)$promoId);

            $pdo->prepare("INSERT INTO notifications (user_id, text) VALUES (?, ?)")
                ->execute([$userId, 'Заявка на «' . $hall['name'] . '» создана.']);

            $pdo->commit();
            return ['id' => $bookingId, 'price' => $price];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}