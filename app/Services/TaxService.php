<?php

namespace App\Services;

final class TaxService
{
    public function __construct(private \PDO $db) {}

    public function getRate(string $country, ?string $state = null): float
    {
        // State-specific rule first
        if ($state) {
            $st = $this->db->prepare("
              SELECT rate FROM tax_rules 
              WHERE country=:c AND state=:s AND active=1 LIMIT 1
            ");
            $st->execute(['c'=>$country,'s'=>$state]);
            $r = $st->fetch();
            if ($r) return (float)$r['rate'];
        }

        // fallback: country-wide rule
        $st = $this->db->prepare("
          SELECT rate FROM tax_rules 
          WHERE country=:c AND state IS NULL AND active=1 LIMIT 1
        ");
        $st->execute(['c'=>$country]);
        $r = $st->fetch();
        return $r ? (float)$r['rate'] : 0.0;
    }

    public function calc(float $subtotal, string $country, ?string $state = null): float
    {
        $rate = $this->getRate($country, $state);
        return round(($subtotal * $rate) / 100, 2);
    }
}
