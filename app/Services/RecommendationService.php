<?php

namespace App\Services;

final class RecommendationService
{
    public function __construct(private \PDO $db) {}

    public function alsoViewed(int $productId, int $categoryId, int $limit = 8): array
    {
        // 1) Precomputed co-views
        $st = $this->db->prepare("
          SELECT p.id, p.name, p.slug, p.thumbnail, p.price
          FROM product_co_views cv
          JOIN products p ON p.id = cv.other_product_id
          WHERE cv.product_id = :pid
          ORDER BY cv.score DESC
          LIMIT :lim
        ");
        $st->bindValue(':pid', $productId, \PDO::PARAM_INT);
        $st->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();
        if ($rows) return $rows;

        // 2) On-the-fly co-view (last 30 days)
        $sql = "
          SELECT p.id, p.name, p.slug, p.thumbnail, p.price, COUNT(*) AS score
          FROM product_views v1
          JOIN product_views v2
            ON v1.session_id = v2.session_id
           AND v1.product_id <> v2.product_id
          JOIN products p ON p.id = v2.product_id
          WHERE v1.product_id = :pid
            AND v1.viewed_at >= (NOW() - INTERVAL 30 DAY)
            AND v2.viewed_at >= (NOW() - INTERVAL 30 DAY)
          GROUP BY p.id
          ORDER BY score DESC
          LIMIT :lim
        ";

        $co = $this->db->prepare($sql);
        $co->bindValue(':pid', $productId, \PDO::PARAM_INT);
        $co->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $co->execute();
        $rows = $co->fetchAll();
        if ($rows) return $rows;

        // 3) Fallback: top viewed products in same category (7 days)
        $fv = $this->db->prepare("
          SELECT p.id, p.name, p.slug, p.thumbnail, p.price, COUNT(v.id) AS views
          FROM products p
          LEFT JOIN product_views v ON v.product_id = p.id
            AND v.viewed_at >= (NOW() - INTERVAL 7 DAY)
          WHERE p.category_id = :cid AND p.id <> :pid
          GROUP BY p.id
          ORDER BY views DESC, p.id DESC
          LIMIT :lim
        ");
        $fv->bindValue(':cid', $categoryId, \PDO::PARAM_INT);
        $fv->bindValue(':pid', $productId, \PDO::PARAM_INT);
        $fv->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $fv->execute();

        return $fv->fetchAll();
    }

    public function rebuildCoViews(int $days = 30, int $minScore = 2): void
    {
        $this->db->beginTransaction();

        try {
            $this->db->prepare("DELETE FROM product_co_views")->execute();

            $sql = "
              INSERT INTO product_co_views (product_id, other_product_id, score)
              SELECT v1.product_id, v2.product_id, COUNT(*) AS score
              FROM product_views v1
              JOIN product_views v2
                ON v1.session_id = v2.session_id
               AND v1.product_id <> v2.product_id
              WHERE v1.viewed_at >= (NOW() - INTERVAL :d DAY)
                AND v2.viewed_at >= (NOW() - INTERVAL :d DAY)
              GROUP BY v1.product_id, v2.product_id
              HAVING score >= :minsc
            ";

            $ins = $this->db->prepare($sql);
            $ins->bindValue(':d', $days, \PDO::PARAM_INT);
            $ins->bindValue(':minsc', $minScore, \PDO::PARAM_INT);
            $ins->execute();

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
