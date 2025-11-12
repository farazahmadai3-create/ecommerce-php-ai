<?php

namespace App\Services;

final class PriceService
{
    private string $currency;
    private float $rate;
    private string $symbol;

    public function __construct(private \PDO $db)
    {
        $this->currency = $_SESSION['currency'] ?? 'INR';

        $st = $this->db->prepare("SELECT code, symbol, exchange_rate FROM currencies WHERE code=:c");
        $st->execute(['c'=>$this->currency]);
        $cur = $st->fetch();

        $this->rate = (float)($cur['exchange_rate'] ?? 1.0);
        $this->symbol = $cur['symbol'] ?? '₹';
    }

    public function convert(float $inInr): float
    {
        return round($inInr * $this->rate, 2);
    }

    public function display(float $inInr): string
    {
        return $this->symbol . number_format($this->convert($inInr), 2);
    }

    public function code(): string { return $this->currency; }
    public function symbol(): string { return $this->symbol; }
}
