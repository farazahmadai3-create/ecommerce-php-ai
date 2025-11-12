<?php

namespace App\Services;

final class ReviewService
{
    public function __construct(private \PDO $db) {}

    public function recalcProduct(int $productId): void
    {
        $stmt = $this->db->prepare("
          SELECT COUNT(*) c, COALESCE(AVG(rating),0) avg
          FROM reviews WHERE product_id=:pid AND status='approved'
        ");
        $stmt->execute(['pid'=>$productId]);
        $row = $stmt->fetch();

        $upd = $this->db->prepare("
          UPDATE products SET avg_rating=:avg, reviews_count=:c, updated_at=NOW()
          WHERE id=:id
        ");
        $upd->execute([
            'avg' => round((float)$row['avg'], 2),
            'c'   => (int)$row['c'],
            'id'  => $productId
        ]);
    }
}
