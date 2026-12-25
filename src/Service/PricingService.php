<?php
class PricingService
{
    public const TIME_COEFS = [
        'morning' => 0.90,  // 09:00–12:00
        'day'     => 1.00,  // 12:00–17:00
        'evening' => 1.20,  // 17:00–22:00
    ];
    public const WEEKEND_COEF = 1.20;

    public static function calc(array $hall, string $dateStart, int $duration,
                                array $serviceIds, ?string $promoCode): array
    {
        $startHour = (int)substr($dateStart, 11, 2);
        if ($startHour >= 9 && $startHour < 12)      $hourCoef = self::TIME_COEFS['morning'];
        elseif ($startHour >= 12 && $startHour < 17) $hourCoef = self::TIME_COEFS['day'];
        else                                          $hourCoef = self::TIME_COEFS['evening'];

        $dow = (int)(new DateTime($dateStart))->format('N');
        $weekend = in_array($dow, [6, 7], true);
        $weekendCoef = $weekend ? self::WEEKEND_COEF : 1.0;

        $base = (int)round($hall['base_price'] * $duration * $hourCoef * $weekendCoef);

        $options = 0;
        if ($serviceIds) {
            $in = implode(',', array_fill(0, count($serviceIds), '?'));
            $st = Database::pdo()->prepare("SELECT price FROM services WHERE id IN ($in)");
            $st->execute(array_values($serviceIds));
            foreach ($st->fetchAll() as $row) $options += (int)$row['price'];
        }

        $subtotal = $base + $options;
        $discount = 0;
        $promo = null;
        if ($promoCode !== null && $promoCode !== '') {
            $promo = PromoCode::findActive($promoCode);
            if ($promo) {
                $discount = $promo['discount_type'] === 'percent'
                    ? (int)round($subtotal * $promo['discount_value'] / 100)
                    : (int)$promo['discount_value'];
            }
        }
        $total = max(0, $subtotal - $discount);

        return [
            'base'         => $base,
            'hour_coef'    => $hourCoef,
            'weekend_coef' => $weekendCoef,
            'options'      => $options,
            'discount'     => $discount,
            'total'        => $total,
            'breakdown'    => [
                'hall_price'   => (int)$hall['base_price'],
                'duration'     => $duration,
                'hour_coef'    => $hourCoef,
                'weekend_coef' => $weekendCoef,
                'options'      => $options,
                'discount'     => $discount,
                'promo'        => $promo ? $promo['code'] : null,
            ],
        ];
    }
}