<?php

namespace App\Services;

final class AnalyticsService
{
    public function __construct(private \PDO $db) {}

    public function recordProductView(int $productId, ?int $userId, string $sessionId): void
    {
        // Avoid flooding: ignore duplicate view of same product within 30 minutes for same session
        $check = $this->db->prepare("
          SELECT id FROM product_views
          WHERE product_id = :p
            AND session_id = :s
            AND viewed_at >= (NOW() - INTERVAL 30 MINUTE)
          LIMIT 1
        ");
        $check->execute(['p' => $productId, 's' => $sessionId]);

        if ($check->fetch()) {
            return; // already counted
        }

        $ins = $this->db->prepare("
          INSERT INTO product_views (product_id, user_id, session_id, viewed_at)
          VALUES (:p, :u, :s, NOW())
        ");
        $ins->execute([
            'p' => $productId,
            'u' => $userId,
            's' => $sessionId
        ]);
    }

    public function topViewed(int $days = 7, int $limit = 10): array
    {
        $st = $this->db->prepare("
          SELECT 
              p.id, 
              p.name, 
              p.slug, 
              p.thumbnail, 
              p.price, 
              COUNT(v.id) AS views
          FROM product_views v
          JOIN products p ON p.id = v.product_id
          WHERE v.viewed_at >= (NOW() - INTERVAL :d DAY)
          GROUP BY p.id
          ORDER BY views DESC
          LIMIT :lim
        ");

        $st->bindValue(':d', $days, \PDO::PARAM_INT);
        $st->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $st->execute();

        return $st->fetchAll();
    }
}