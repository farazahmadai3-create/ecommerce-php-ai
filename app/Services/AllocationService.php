<?php
namespace App\Services;

final class AllocationService
{
    public function __construct(private \PDO $db) {}

    /**
     * Strategy: nearest shipping country/state match, else max-available FIFO by warehouse code.
     * Returns array: [ [product_id, warehouse_id, qty], ... ]
     */
    public function plan(array $cartItems, string $country='IN', ?string $state=null): array
    {
        $plan = [];
        foreach ($cartItems as $it) {
            $pid=(int)$it['product_id']; $need=(int)$it['qty'];

            // prefer warehouses in same country/state if present
            $st=$this->db->prepare("
                SELECT ps.warehouse_id, (ps.qty-ps.reserved) AS avail, w.country, w.state, w.code
                FROM product_stocks ps
                JOIN warehouses w ON w.id=ps.warehouse_id
                WHERE ps.product_id=:p AND w.is_active=1
                ORDER BY (w.country=:c) DESC, (w.state<=>:s) DESC, avail DESC, w.code ASC
            ");
            $st->execute(['p'=>$pid,'c'=>$country,'s'=>$state]);
            $rows=$st->fetchAll();

            foreach ($rows as $r) {
                if ($need <= 0) break;
                $take = max(0, min($need, (int)$r['avail']));
                if ($take > 0) {
                    $plan[] = ['product_id'=>$pid,'warehouse_id'=>(int)$r['warehouse_id'],'qty'=>$take];
                    $need -= $take;
                }
            }
            if ($need > 0) {
                throw new \RuntimeException("Insufficient stock for product #$pid");
            }
        }
        return $plan;
    }
}
