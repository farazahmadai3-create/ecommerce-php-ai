<?php
namespace App\Services;

final class StockService
{
    public function __construct(private \PDO $db) {}

    /** Get total on-hand minus reserved across all warehouses */
    public function available(int $productId): int
    {
        $st=$this->db->prepare("SELECT SUM(qty - reserved) a FROM product_stocks WHERE product_id=:p");
        $st->execute(['p'=>$productId]);
        return (int)($st->fetch()['a'] ?? 0);
    }

    /** Per-warehouse rows */
    public function byWarehouse(int $productId): array
    {
        $st=$this->db->prepare("
          SELECT ps.*, w.code, w.name
          FROM product_stocks ps
          JOIN warehouses w ON w.id=ps.warehouse_id
          WHERE ps.product_id=:p
          ORDER BY w.code
        ");
        $st->execute(['p'=>$productId]);
        return $st->fetchAll();
    }

    /** Increase on-hand (purchase/adjust) */
    public function add(int $productId, int $warehouseId, int $qty, string $refType='manual', ?int $refId=null, ?string $note=null): void
    {
        $this->db->beginTransaction();
        $this->ensureRow($productId, $warehouseId);
        $up=$this->db->prepare("UPDATE product_stocks SET qty=qty+:q WHERE product_id=:p AND warehouse_id=:w");
        $up->execute(['q'=>$qty,'p'=>$productId,'w'=>$warehouseId]);
        $this->movement($productId,$warehouseId,'in',$qty,$refType,$refId,$note);
        $this->db->commit();
    }

    /** Decrease on-hand (adjust/shrink) */
    public function deduct(int $productId, int $warehouseId, int $qty, string $refType='manual', ?int $refId=null, ?string $note=null): void
    {
        $this->db->beginTransaction();
        $this->ensureRow($productId, $warehouseId);
        $chk=$this->db->prepare("SELECT qty,reserved FROM product_stocks WHERE product_id=:p AND warehouse_id=:w FOR UPDATE");
        $chk->execute(['p'=>$productId,'w'=>$warehouseId]);
        $row=$chk->fetch();
        if (!$row || ($row['qty'] - $row['reserved']) < $qty) { $this->db->rollBack(); throw new \RuntimeException('Insufficient stock'); }
        $up=$this->db->prepare("UPDATE product_stocks SET qty=qty-:q WHERE product_id=:p AND warehouse_id=:w");
        $up->execute(['q'=>$qty,'p'=>$productId,'w'=>$warehouseId]);
        $this->movement($productId,$warehouseId,'out',$qty,$refType,$refId,$note);
        $this->db->commit();
    }

    /** Reserve for an order before payment capture */
    public function reserve(int $productId, int $warehouseId, int $qty, int $orderId): void
    {
        $this->db->beginTransaction();
        $this->ensureRow($productId,$warehouseId);
        $st=$this->db->prepare("SELECT qty,reserved FROM product_stocks WHERE product_id=:p AND warehouse_id=:w FOR UPDATE");
        $st->execute(['p'=>$productId,'w'=>$warehouseId]);
        $r=$st->fetch();
        if (($r['qty'] - $r['reserved']) < $qty) { $this->db->rollBack(); throw new \RuntimeException('Insufficient stock'); }
        $up=$this->db->prepare("UPDATE product_stocks SET reserved=reserved+:q WHERE product_id=:p AND warehouse_id=:w");
        $up->execute(['q'=>$qty,'p'=>$productId,'w'=>$warehouseId]);
        $this->movement($productId,$warehouseId,'reserve',$qty,'order',$orderId,'reserve');
        $this->db->commit();
    }

    /** On order cancel/expire */
    public function release(int $productId, int $warehouseId, int $qty, int $orderId): void
    {
        $this->db->beginTransaction();
        $this->ensureRow($productId,$warehouseId);
        $up=$this->db->prepare("UPDATE product_stocks SET reserved=GREATEST(reserved-:q,0) WHERE product_id=:p AND warehouse_id=:w");
        $up->execute(['q'=>$qty,'p'=>$productId,'w'=>$warehouseId]);
        $this->movement($productId,$warehouseId,'release',$qty,'order',$orderId,'release');
        $this->db->commit();
    }

    /** On order fulfillment (ship) — consume reserved + on-hand */
    public function consume(int $productId, int $warehouseId, int $qty, int $orderId): void
    {
        $this->db->beginTransaction();
        $st=$this->db->prepare("SELECT qty,reserved FROM product_stocks WHERE product_id=:p AND warehouse_id=:w FOR UPDATE");
        $st->execute(['p'=>$productId,'w'=>$warehouseId]);
        $r=$st->fetch();
        if (!$r || $r['reserved'] < $qty) { $this->db->rollBack(); throw new \RuntimeException('Not reserved'); }
        $up=$this->db->prepare("UPDATE product_stocks SET reserved=reserved-:q, qty=qty-:q WHERE product_id=:p AND warehouse_id=:w");
        $up->execute(['q'=>$qty,'p'=>$productId,'w'=>$warehouseId]);
        $this->movement($productId,$warehouseId,'out',$qty,'order',$orderId,'ship');
        $this->db->commit();
    }

    /** Transfer stock between warehouses */
    public function transfer(int $productId, int $fromWh, int $toWh, int $qty, string $note='transfer'): void
    {
        if ($fromWh === $toWh) return;
        $this->db->beginTransaction();
        // lock from
        $s=$this->db->prepare("SELECT qty,reserved FROM product_stocks WHERE product_id=:p AND warehouse_id=:w FOR UPDATE");
        $s->execute(['p'=>$productId,'w'=>$fromWh]);
        $r=$s->fetch();
        if (!$r || ($r['qty'] - $r['reserved']) < $qty) { $this->db->rollBack(); throw new \RuntimeException('Insufficient stock'); }

        $this->ensureRow($productId,$toWh);
        $this->db->prepare("UPDATE product_stocks SET qty=qty-:q WHERE product_id=:p AND warehouse_id=:w")->execute(['q'=>$qty,'p'=>$productId,'w'=>$fromWh]);
        $this->db->prepare("UPDATE product_stocks SET qty=qty+:q WHERE product_id=:p AND warehouse_id=:w")->execute(['q'=>$qty,'p'=>$productId,'w'=>$toWh]);

        $this->movement($productId,$fromWh,'transfer_out',$qty,'manual',null,$note);
        $this->movement($productId,$toWh,'transfer_in',$qty,'manual',null,$note);
        $this->db->commit();
    }

    private function ensureRow(int $productId, int $warehouseId): void
    {
        $ins=$this->db->prepare("
          INSERT IGNORE INTO product_stocks (product_id, warehouse_id, qty, reserved)
          VALUES (:p,:w,0,0)
        ");
        $ins->execute(['p'=>$productId,'w'=>$warehouseId]);
    }

    private function movement(int $productId, int $warehouseId, string $type, int $qty, ?string $refType, ?int $refId, ?string $note): void
    {
        $st=$this->db->prepare("
          INSERT INTO stock_movements (product_id,warehouse_id,type,qty,ref_type,ref_id,note)
          VALUES (:p,:w,:t,:q,:rt,:ri,:n)
        ");
        $st->execute(['p'=>$productId,'w'=>$warehouseId,'t'=>$type,'q'=>$qty,'rt'=>$refType,'ri'=>$refId,'n'=>$note]);
    }
}
