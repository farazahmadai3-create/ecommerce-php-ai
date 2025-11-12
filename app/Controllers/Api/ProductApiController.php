<?php
namespace App\Controllers\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\Json;

class ProductApiController
{
    public function __construct(private array $app) {}

    public function index(Request $req): Response
    {
        $db = $this->app['db'];

        $page = max(1, (int)$req->query->get('page',1));
        $limit = min(50, max(1, (int)$req->query->get('limit',12)));
        $offset = ($page-1)*$limit;

        $search = trim((string)$req->query->get('search',''));
        $cat    = (int)$req->query->get('cat',0);
        $min    = $req->query->get('min','');
        $max    = $req->query->get('max','');
        $sort   = (string)$req->query->get('sort','new');

        $sortMap = [
            'new' => 'p.created_at DESC, p.id DESC',
            'price_asc'=>'p.price ASC, p.id DESC',
            'price_desc'=>'p.price DESC, p.id DESC'
        ];
        if (!isset($sortMap[$sort])) $sort = 'new';

        $where=['1=1']; $bind=[];
        if ($cat>0) { $where[]='p.category_id=:c'; $bind[':c']=$cat; }
        if ($min!=='' && is_numeric($min)) { $where[]='p.price>=:minp'; $bind[':minp']=(float)$min; }
        if ($max!=='' && is_numeric($max)) { $where[]='p.price<=:maxp'; $bind[':maxp']=(float)$max; }

        $useSearch = ($search!=='');
        if ($useSearch) {
            $where[]='(p.name LIKE :q OR p.description LIKE :q)';
            $bind[':q'] = '%'.$search.'%';
        }

        $cnt = $db->prepare("SELECT COUNT(*) c FROM products p WHERE ".implode(' AND ',$where));
        foreach ($bind as $k=>$v) $cnt->bindValue($k,$v);
        $cnt->execute();
        $total = (int)$cnt->fetch()['c'];

        $sql = "SELECT p.id,p.name,p.slug,p.price,p.thumbnail,p.stock
                FROM products p
                WHERE ".implode(' AND ',$where)."
                ORDER BY {$sortMap[$sort]}
                LIMIT :limit OFFSET :offset";
        $st = $db->prepare($sql);
        foreach ($bind as $k=>$v) $st->bindValue($k,$v);
        $st->bindValue(':limit',$limit,\PDO::PARAM_INT);
        $st->bindValue(':offset',$offset,\PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();

        return Json::ok([
            'data'=>$rows,
            'meta'=>[
                'page'=>$page,
                'limit'=>$limit,
                'total'=>$total,
                'pages'=>max(1,(int)ceil($total/$limit))
            ]
        ]);
    }

    public function show(Request $req, array $vars): Response
    {
        $slug = $vars['slug'];
        $db = $this->app['db'];

        $st = $db->prepare("SELECT id,name,slug,price,description,thumbnail,stock FROM products WHERE slug=:s LIMIT 1");
        $st->execute(['s'=>$slug]);
        $p = $st->fetch();
        if (!$p) return Json::err('Not found', 404);

        return Json::ok(['data'=>$p]);
    }
}
