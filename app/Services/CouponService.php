<?php

namespace App\Services;

final class CouponService
{
    public function __construct(private \PDO $db) {}

    public function findActiveByCode(string $code): ?array
    {
        $st = $this->db->prepare("SELECT * FROM coupons WHERE code = :c AND active = 1 LIMIT 1");
        $st->execute(['c' => strtoupper($code)]);
        $c = $st->fetch();
        return $c ?: null;
    }

    public function canUse(array $coupon, ?int $userId, float $subtotal): array
    {
        $now = time();
        if ($coupon['starts_at'] && strtotime($coupon['starts_at']) > $now) {
            return [false, 'Coupon not started yet'];
        }
        if ($coupon['ends_at'] && strtotime($coupon['ends_at']) < $now) {
            return [false, 'Coupon expired'];
        }
        if ($subtotal < (float)$coupon['min_subtotal']) {
            return [false, 'Cart subtotal too low'];
        }

        // usage_limit (global)
        if (!empty($coupon['usage_limit'])) {
            $cnt = $this->countUsages((int)$coupon['id'], null);
            if ($cnt >= (int)$coupon['usage_limit']) return [false, 'Coupon usage limit reached'];
        }

        // per_user_limit
        if ($userId && !empty($coupon['per_user_limit'])) {
            $uc = $this->countUsages((int)$coupon['id'], $userId);
            if ($uc >= (int)$coupon['per_user_limit']) return [false, 'You have already used this coupon'];
        }

        return [true, null];
    }

    public function discountAmount(array $coupon, float $subtotal): float
    {
        $disc = 0.0;
        if ($coupon['type'] === 'percent') {
            $disc = $subtotal * ((float)$coupon['value'] / 100.0);
            if (!empty($coupon['max_discount'])) {
                $disc = min($disc, (float)$coupon['max_discount']);
            }
        } else { // fixed
            $disc = (float)$coupon['value'];
        }
        // never exceed subtotal
        return max(0.0, min($disc, $subtotal));
    }

    public function recordUsage(int $couponId, ?int $userId, int $orderId): void
    {
        $ins = $this->db->prepare("INSERT INTO coupon_usages (coupon_id, user_id, order_id) VALUES (:c,:u,:o)");
        $ins->execute(['c' => $couponId, 'u' => $userId, 'o' => $orderId]);
    }

    private function countUsages(int $couponId, ?int $userId): int
    {
        if ($userId) {
            $st = $this->db->prepare("SELECT COUNT(*) c FROM coupon_usages WHERE coupon_id=:c AND user_id=:u");
            $st->execute(['c'=>$couponId,'u'=>$userId]);
        } else {
            $st = $this->db->prepare("SELECT COUNT(*) c FROM coupon_usages WHERE coupon_id=:c");
            $st->execute(['c'=>$couponId]);
        }
        return (int)$st->fetch()['c'];
    }
}
