<?php

namespace App\Services;

final class WishlistService
{
    public function __construct(private \PDO $db) {}

    public function items(int $userId): array
    {
        $st = $this->db->prepare("
            SELECT w.product_id, p.name, p.slug, p.price, p.thumbnail, p.stock
            FROM wishlists w
            JOIN products p ON p.id = w.product_id
            WHERE w.user_id = :u
            ORDER BY w.id DESC
        ");
        $st->execute(['u'=>$userId]);
        return $st->fetchAll();
    }

    public function add(int $userId, int $productId): void
    {
        $st = $this->db->prepare("
            INSERT IGNORE INTO wishlists (user_id, product_id)
            VALUES (:u, :p)
        ");
        $st->execute(['u'=>$userId,'p'=>$productId]);
    }

    public function remove(int $userId, int $productId): void
    {
        $st = $this->db->prepare("
            DELETE FROM wishlists WHERE user_id=:u AND product_id=:p
        ");
        $st->execute(['u'=>$userId,'p'=>$productId]);
    }

    public function count(int $userId): int
    {
        $st = $this->db->prepare("SELECT COUNT(*) c FROM wishlists WHERE user_id=:u");
        $st->execute(['u'=>$userId]);
        return (int)$st->fetch()['c'];
    }
}
