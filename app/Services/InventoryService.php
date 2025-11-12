<?php

namespace App\Services;

final class InventoryService
{
    public function __construct(private \PDO $db) {}

    public function getStock(int $productId): int
    {
        $stmt = $this->db->prepare("SELECT stock FROM products WHERE id = :id");
        $stmt->execute(['id' => $productId]);
        $row = $stmt->fetch();
        return $row ? (int)$row['stock'] : 0;
    }

    public function inStock(int $productId, int $qty = 1): bool
    {
        return $this->getStock($productId) >= $qty;
    }

    /**
     * Safe decrement during checkout.
     * SELECT ... FOR UPDATE prevents race conditions.
     */
    public function reserveOrFail(int $productId, int $qty): void
    {
        $stmt = $this->db->prepare("SELECT stock FROM products WHERE id = :id FOR UPDATE");
        $stmt->execute(['id' => $productId]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new \RuntimeException("Product not found");
        }

        $stock = (int)$row['stock'];
        if ($stock < $qty) {
            throw new \RuntimeException("Insufficient stock");
        }

        $upd = $this->db->prepare("UPDATE products SET stock = stock - :q WHERE id = :id");
        $upd->execute(['q' => $qty, 'id' => $productId]);
    }

    /**
     * Low stock alert + logger + email
     */
    public function alertIfLow(int $productId): void
    {
        $stmt = $this->db->prepare("SELECT name, stock FROM products WHERE id = :id");
        $stmt->execute(['id' => $productId]);
        $p = $stmt->fetch();
        if (!$p) return;

        $th = (int)($_ENV['LOW_STOCK_THRESHOLD'] ?? 3);

        if ((int)$p['stock'] <= $th) {
            // log warning
            $logger = $GLOBALS['app']['logger'] ?? null;
            if ($logger) {
                $logger->warning('Low stock', [
                    'product_id' => $productId,
                    'name'       => $p['name'],
                    'stock'      => $p['stock']
                ]);
            }

            // email alert (optional)
            if (!empty($_ENV['LOW_STOCK_ALERT_EMAIL'])) {
                (new \App\Services\Mailer())->send(
                    $_ENV['LOW_STOCK_ALERT_EMAIL'],
                    'Low stock alert: '.$p['name'],
                    '<p>Product <strong>'.htmlspecialchars($p['name']).'</strong> is low on stock: <strong>'.(int)$p['stock'].'</strong></p>'
                );
            }
        }
    }
}
