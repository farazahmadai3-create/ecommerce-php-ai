<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductController
{
    protected $app;
    protected \PDO $db;
    protected $views;

    public function __construct(array $app)
    {
        $this->app   = $app;
        $this->db    = $app['db'];
        $this->views = $app['views'];
    }
public function show(Request $req, array $vars): Response
{
    $slug = $vars['slugOrId'] ?? '';

    $stmt = $this->db->prepare("
        SELECT id, name, slug, price, description, images, thumbnail, category_id, stock
        FROM products
        WHERE slug = :slug
        LIMIT 1
    ");
    $stmt->execute(['slug' => $slug]);
    $product = $stmt->fetch();

    if (!$product) {
        return new Response("Product not found", 404);
    }

    // (rest of method logic)
}

    public function index(Request $req): Response
{
    $page   = max(1, (int)$req->query->get('page', 1));
    $limit  = 12;
    $offset = ($page - 1) * $limit;

    $search = trim((string)$req->query->get('search', ''));
    $cat    = (int)$req->query->get('cat', 0);
    $min    = $req->query->get('min', '');
    $max    = $req->query->get('max', '');
    $sort   = (string)$req->query->get('sort', $search !== '' ? 'relevance' : 'new');

    $sortMap = [
        'new' => 'p.created_at DESC, p.id DESC',
        'price_asc' => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'relevance' => 'relevance DESC, p.id DESC',
    ];
    if (!isset($sortMap[$sort])) $sort = 'new';

    $where = ['1=1'];
    $bind  = [];

    if ($cat > 0) {
        $where[] = 'p.category_id = :cat';
        $bind[':cat'] = $cat;
    }
    if ($min !== '' && is_numeric($min)) {
        $where[] = 'p.price >= :minp';
        $bind[':minp'] = (float)$min;
    }
    if ($max !== '' && is_numeric($max)) {
        $where[] = 'p.price <= :maxp';
        $bind[':maxp'] = (float)$max;
    }

    // --- Search handling ---
    $useFulltext = ($search !== '');
    $relevanceSelect = '0 AS relevance';
    $whereFulltext = '';

    if ($useFulltext) {
        $relevanceSelect = 'MATCH(p.name, p.description) AGAINST (:searchQ IN BOOLEAN MODE) AS relevance';
        $whereFulltext   = 'MATCH(p.name, p.description) AGAINST (:searchQ IN BOOLEAN MODE)';
        $bind[':searchQ'] = $this->toBooleanQuery($search);
    }

    // --- COUNT Query ---
    $countSql = "SELECT COUNT(*) AS c FROM products p WHERE " . implode(' AND ', $where);
    if ($useFulltext) $countSql .= " AND $whereFulltext";

    try {
        $countStmt = $this->db->prepare($countSql);
        foreach ($bind as $k => $v) {
            if (strpos($countSql, $k) !== false) {
                $countStmt->bindValue($k, $v);
            }
        }
        $countStmt->execute();
        $totalRows = (int)($countStmt->fetch()['c'] ?? 0);
        $fulltextOk = true;
    } catch (\PDOException $e) {
        // fallback to LIKE if MATCH() fails
        $fulltextOk = false;
        if ($useFulltext) {
            $where[] = "(p.name LIKE :like OR p.description LIKE :like)";
            $relevanceSelect = '0 AS relevance';
            $bind = [':like' => "%$search%"];
            $countSql = "SELECT COUNT(*) AS c FROM products p WHERE " . implode(' AND ', $where);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->bindValue(':like', "%$search%");
            $countStmt->execute();
            $totalRows = (int)($countStmt->fetch()['c'] ?? 0);
        } else {
            throw $e;
        }
    }

    // --- Pagination ---
    $totalPages = max(1, (int)ceil($totalRows / $limit));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    // ✅ Ensure orderBy always set
    $orderBy = $sortMap[$sort];
    if ($sort === 'relevance' && !$useFulltext) {
        $orderBy = $sortMap['new'];
    }

    // --- MAIN Query ---
    $sql = "SELECT p.id, p.name, p.slug, p.price, p.thumbnail, p.stock, $relevanceSelect
            FROM products p
            WHERE " . implode(' AND ', $where);

    if ($useFulltext && $fulltextOk) $sql .= " AND $whereFulltext";
    $sql .= " ORDER BY $orderBy LIMIT :limit OFFSET :offset";

    $stmt = $this->db->prepare($sql);

    // ✅ Bind only placeholders that exist in SQL
    foreach ($bind as $k => $v) {
        if (strpos($sql, $k) !== false) {
            $stmt->bindValue($k, $v);
        }
    }

    $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
    $stmt->execute();

    $products = $stmt->fetchAll();

    $cats = $this->db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

    $html = $this->views->render('product/listing', [
        'products' => $products,
        'page'     => $page,
        'pages'    => $totalPages,
        'search'   => $search,
        'cat'      => $cat,
        'min'      => $min,
        'max'      => $max,
        'sort'     => $sort,
        'categories' => $cats,
    ]);

    return new Response($html);
}

    private function toBooleanQuery(string $q): string
    {
        $parts = preg_split('/\s+/', trim($q));
        $tokens = [];
        foreach ($parts as $w) {
            $w = preg_replace('/[^\p{L}\p{N}]+/u', '', $w);
            if ($w === '') continue;
            $tokens[] = '+' . $w . '*';
        }
        return $tokens ? implode(' ', $tokens) : $q;
    }
}
