<?php

namespace App\Services;

final class CompareService
{
    public function __construct(private \PDO $db) {}

    public function list(): array
    {
        $_SESSION['compare'] = $_SESSION['compare'] ?? [];
        // keep only valid ints, de-dup, cap 4
        $ids = array_values(array_unique(array_map('intval', $_SESSION['compare'])));
        $ids = array_slice($ids, 0, 4);
        $_SESSION['compare'] = $ids;

        if (!$ids) return [];
        $in = implode(',', $ids);
        $st = $this->db->query("
          SELECT id, name, slug, price, thumbnail, stock, category_id
          FROM products WHERE id IN ($in)
        ");
        $rows = $st->fetchAll();

        // preserve order like in $ids
        usort($rows, function($a,$b) use($ids){
            return array_search($a['id'], $ids) <=> array_search($b['id'], $ids);
        });
        return $rows;
    }

    public function add(int $productId): void
    {
        $_SESSION['compare'] = $_SESSION['compare'] ?? [];
        $ids = array_values(array_unique(array_map('intval', $_SESSION['compare'])));
        if (!in_array($productId, $ids, true)) {
            array_unshift($ids, $productId);
        }
        $_SESSION['compare'] = array_slice($ids, 0, 4); // cap 4
    }

    public function remove(int $productId): void
    {
        $_SESSION['compare'] = array_values(array_filter($_SESSION['compare'] ?? [], fn($x) => (int)$x !== $productId));
    }

    /**
     * Build spec matrix grouped by group_name:
     * return [
     *   ['group'=>'Display','rows'=>[
     *      ['key'=>'Screen Size', 'values'=>[p1Val,p2Val,p3Val,p4Val], 'diff'=>true],
     *      ...
     *   ]],
     *   ...
     * ]
     */
    public function specMatrix(array $productIds): array
    {
        if (!$productIds) return [];
        $in = implode(',', array_map('intval', $productIds));

        // fetch all specs for these products
        $st = $this->db->query("
          SELECT product_id, COALESCE(group_name,'General') AS g, spec_key, spec_value, sort_order
          FROM product_specs
          WHERE product_id IN ($in)
          ORDER BY g ASC, sort_order ASC, spec_key ASC
        ");
        $rows = $st->fetchAll();

        // index as [group][key][product_id] = value
        $map = [];
        foreach ($rows as $r) {
            $g = $r['g'];
            $k = $r['spec_key'];
            $map[$g][$k][$r['product_id']] = $r['spec_value'];
        }

        // produce matrix maintaining consistent product column order
        $matrix = [];
        foreach ($map as $group => $keys) {
            $section = ['group'=>$group, 'rows'=>[]];
            foreach ($keys as $k => $pv) {
                $vals = [];
                foreach ($productIds as $pid) {
                    $vals[] = $pv[$pid] ?? '—';
                }
                // diff flag if not all same (ignoring dashes)
                $clean = array_filter($vals, fn($v)=>$v !== '—');
                $diff = count(array_unique($clean)) > 1;
                $section['rows'][] = ['key'=>$k, 'values'=>$vals, 'diff'=>$diff];
            }
            $matrix[] = $section;
        }
        return $matrix;
    }
}
