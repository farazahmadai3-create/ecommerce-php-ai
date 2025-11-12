<?php

namespace App\Services;

final class ShippingService
{
    public function __construct(private \PDO $db) {}

    public function cost(float $subtotal, string $country, ?string $state = null): float
    {
        // find best matching rule: specific state first
        if ($state) {
            $st = $this->db->prepare("
              SELECT shipping_cost, min_cart 
              FROM shipping_zones 
              WHERE country=:c AND state=:s AND active=1
              ORDER BY min_cart DESC
            ");
            $st->execute(['c'=>$country,'s'=>$state]);
            foreach ($st->fetchAll() as $r) {
                if ($subtotal >= (float)$r['min_cart'])
                    return (float)$r['shipping_cost'];
            }
        }

        // fallback to country-only rules
        $st = $this->db->prepare("
          SELECT shipping_cost, min_cart 
          FROM shipping_zones 
          WHERE country=:c AND state IS NULL AND active=1
          ORDER BY min_cart DESC
        ");
        $st->execute(['c'=>$country]);
        foreach ($st->fetchAll() as $r) {
            if ($subtotal >= (float)$r['min_cart'])
                return (float)$r['shipping_cost'];
        }

        return 0.00;
    }
}
