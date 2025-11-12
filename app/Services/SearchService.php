<?php
namespace App\Services;

final class SearchService
{
    public function __construct(private \PDO $db) {}

    /**
     * Perform product search with relevance ranking.
     * @return array [rows, total, pages]
     */
    public function products(string $q, array $opts = []): array
    {
        $q = trim($q);
        $page  = max(1, (int)($opts['page']  ?? 1));
        $limit = min(50, max(1, (int)($opts['limit'] ?? 12)));
        $off   = ($page - 1) * $limit;

        $filters = [];
        $bind = [];

        // filters
        if (!empty($opts['cat'])) { $filters[]='p.category_id = :cat'; $bind[':cat']=(int)$opts['cat']; }
        if (isset($opts['min']) && is_numeric($opts['min'])) { $filters[]='p.price >= :minp'; $bind[':minp']=(float)$opts['min']; }
        if (isset($opts['max']) && is_numeric($opts['max'])) { $filters[]='p.price <= :maxp'; $bind[':maxp']=(float)$opts['max']; }
        if (!empty($opts['in_stock'])) { $filters[]='p.stock > 0'; }

        $where = $filters ? ('WHERE '.implode(' AND ', $filters)) : '';

        // sort
        $sortMap = [
            'best'       => 'score DESC, p.avg_rating DESC, p.reviews_count DESC',
            'new'        => 'p.created_at DESC',
            'price_asc'  => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'rating'     => 'p.avg_rating DESC, p.reviews_count DESC'
        ];
        $sort = $sortMap[$opts['sort'] ?? 'best'] ?? $sortMap['best'];

        // search expression
        $hasQuery = $q !== '';
        $scoreExpr = '0';
        $matchWhere = '';
        if ($hasQuery) {
            // FULLTEXT boolean mode (supports phrase + operators)
            // Score blend: name FT * 3 + text FT * 1 + LIKE boosts
            $scoreExpr = "( (MATCH(p.name) AGAINST (:q IN BOOLEAN MODE)) * 3
                          + (MATCH(p.name, p.description) AGAINST (:q IN BOOLEAN MODE)) * 1
                          + (CASE WHEN p.name LIKE :qlike THEN 1 ELSE 0 END) * 0.5
                          )";
            $bind[':q'] = $this->toBooleanQuery($q);
            $bind[':qlike'] = '%'.$q.'%';
            $matchWhere = ($where ? $where.' AND ' : 'WHERE ')
                       . " ( MATCH(p.name, p.description) AGAINST (:q IN BOOLEAN MODE)
                           OR p.name LIKE :qlike )";
        }

        // count
        $sqlCount = "SELECT COUNT(*) c FROM products p
                     ".($hasQuery ? $matchWhere : $where);
        $cnt = $this->db->prepare($sqlCount);
        foreach ($bind as $k=>$v) $cnt->bindValue($k,$v);
        $cnt->execute();
        $total = (int)$cnt->fetch()['c'];
        $pages = max(1, (int)ceil($total / $limit));

        // fetch
        $sql = "SELECT p.id, p.name, p.slug, p.price, p.thumbnail, p.stock, p.avg_rating, p.reviews_count"
             . ($hasQuery ? ", {$scoreExpr} AS score" : ", 0 AS score")
             . " FROM products p "
             . ($hasQuery ? $matchWhere : $where)
             . " ORDER BY {$sort} LIMIT :lim OFFSET :off";

        $st = $this->db->prepare($sql);
        foreach ($bind as $k=>$v) $st->bindValue($k,$v);
        $st->bindValue(':lim',$limit,\PDO::PARAM_INT);
        $st->bindValue(':off',$off,\PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();

        return [$rows, $total, $pages];
    }

    /** Convert user query to boolean-mode FT query (+token* for prefix) */
    private function toBooleanQuery(string $q): string
    {
        // split by spaces, keep 2+ char tokens, add wildcard
        $tokens = preg_split('/\s+/', mb_strtolower(trim($q)));
        $parts = [];
        foreach ($tokens as $t) {
            $t = preg_replace('/[^\p{L}\p{N}\-_.]/u','', $t); // keep letters/numbers/-
            if (mb_strlen($t) < 2) continue;
            $parts[] = '+' . $t . '*';
        }
        return $parts ? implode(' ', $parts) : $q;
    }

    /** Suggest terms by prefix & popularity */
    public function suggest(string $prefix, int $limit=8): array
    {
        $prefix = trim($prefix);
        if ($prefix === '') return [];

        // 1) popular search_terms starting with prefix
        $st = $this->db->prepare("
          SELECT term FROM search_terms
          WHERE term LIKE :pfx
          ORDER BY hits DESC, last_searched DESC
          LIMIT :lim
        ");
        $st->bindValue(':pfx', $prefix.'%');
        $st->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $st->execute();
        $terms = array_column($st->fetchAll(), 'term');

        // 2) fallback: product names starting with prefix
        if (count($terms) < $limit) {
            $left = $limit - count($terms);
            $p = $this->db->prepare("
              SELECT DISTINCT name FROM products
              WHERE name LIKE :pfx
              ORDER BY id DESC
              LIMIT :lim
            ");
            $p->bindValue(':pfx', $prefix.'%');
            $p->bindValue(':lim', $left, \PDO::PARAM_INT);
            $p->execute();
            foreach ($p->fetchAll() as $r) {
                $n = (string)$r['name'];
                if (!in_array($n, $terms, true)) $terms[] = $n;
            }
        }

        // 3) simple typo-fix: nearest product name token (Damerau-Levenshtein) within distance 2
        if (!$terms) {
            $fix = $this->nearestNameToken($prefix, 2);
            if ($fix) $terms[] = $fix;
        }

        return array_slice($terms, 0, $limit);
    }

    /** Track the search term (for popularity & analytics) */
    public function trackTerm(string $term): void
    {
        $term = mb_strtolower(trim($term));
        if ($term === '') return;
        $st = $this->db->prepare("
          INSERT INTO search_terms (term, hits, last_searched)
          VALUES (:t, 1, NOW())
          ON DUPLICATE KEY UPDATE hits = hits + 1, last_searched = NOW()
        ");
        $st->execute(['t'=>$term]);
    }

    /** Very small in-DB dictionary approach: scan top 2000 names tokens and find nearest */
    private function nearestNameToken(string $q, int $maxDist=2): ?string
    {
        $q = mb_strtolower($q);
        $d = $this->db->query("
          SELECT name FROM products ORDER BY reviews_count DESC, avg_rating DESC LIMIT 2000
        ")->fetchAll();

        $best = null; $bestDist = PHP_INT_MAX;
        foreach ($d as $row) {
            $tokens = preg_split('/\s+/', mb_strtolower($row['name']));
            foreach ($tokens as $t) {
                if (mb_strlen($t) < 3) continue;
                $dist = $this->damerauLevenshtein($q, $t);
                if ($dist < $bestDist) { $bestDist = $dist; $best = $t; }
                if ($bestDist === 0) return $best;
            }
        }
        return ($bestDist <= $maxDist) ? $best : null;
    }

    private function damerauLevenshtein(string $a, string $b): int
    {
        $lenA = mb_strlen($a); $lenB = mb_strlen($b);
        if ($lenA === 0) return $lenB; if ($lenB === 0) return $lenA;
        $dp = array_fill(0, $lenA+1, array_fill(0, $lenB+1, 0));
        for ($i=0;$i<=$lenA;$i++) $dp[$i][0]=$i;
        for ($j=0;$j<=$lenB;$j++) $dp[0][$j]=$j;
        for ($i=1;$i<=$lenA;$i++) {
            for ($j=1;$j<=$lenB;$j++) {
                $ca = mb_substr($a,$i-1,1);
                $cb = mb_substr($b,$j-1,1);
                $cost = ($ca === $cb) ? 0 : 1;
                $dp[$i][$j] = min(
                    $dp[$i-1][$j] + 1,
                    $dp[$i][$j-1] + 1,
                    $dp[$i-1][$j-1] + $cost
                );
                if ($i>1 && $j>1 && $ca === mb_substr($b,$j-2,1) && mb_substr($a,$i-2,1) === $cb) {
                    $dp[$i][$j] = min($dp[$i][$j], $dp[$i-2][$j-2] + 1);
                }
            }
        }
        return $dp[$lenA][$lenB];
    }
}
