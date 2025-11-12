<?php
namespace App\Controllers\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\Json;
use App\Middlewares\ApiAuth;

class ReviewApiController
{
    public function __construct(private array $app) {}

    public function index(Request $req, array $vars): Response
    {
        $db = $this->app['db']; $slug=$vars['slug'];
        $page=max(1,(int)$req->query->get('page',1)); $limit=20; $off=($page-1)*$limit;

        $p=$db->prepare("SELECT id FROM products WHERE slug=:s"); $p->execute(['s'=>$slug]); $pr=$p->fetch();
        if(!$pr) return Json::err('Not found',404);

        $st=$db->prepare("SELECT rating, body, created_at FROM reviews
                          WHERE product_id=:pid AND status='approved'
                          ORDER BY id DESC LIMIT :l OFFSET :o");
        $st->bindValue(':pid',$pr['id'],\PDO::PARAM_INT);
        $st->bindValue(':l',$limit,\PDO::PARAM_INT);
        $st->bindValue(':o',$off,\PDO::PARAM_INT);
        $st->execute();
        $rows=$st->fetchAll();

        return Json::ok(['data'=>$rows]);
    }

    public function store(Request $req, array $vars): Response
    {
        $db=$this->app['db']; $uid=\App\Middlewares\ApiAuth::require($req);
        $slug=$vars['slug']; $rating=(int)($req->request->get('rating',0)); $body=trim((string)$req->request->get('body',''));

        $p=$db->prepare("SELECT id FROM products WHERE slug=:s"); $p->execute(['s'=>$slug]); $pr=$p->fetch();
        if(!$pr) return Json::err('Not found',404);
        if($rating<1||$rating>5) return Json::err('Invalid rating',422);

        // prevent duplicate
        $chk=$db->prepare("SELECT id FROM reviews WHERE product_id=:p AND user_id=:u LIMIT 1");
        $chk->execute(['p'=>$pr['id'],'u'=>$uid]);
        if($chk->fetch()) return Json::err('Already reviewed',409);

        $ins=$db->prepare("INSERT INTO reviews (product_id,user_id,rating,body,status,created_at,updated_at)
                           VALUES (:p,:u,:r,:b,'pending',NOW(),NOW())");
        $ins->execute(['p'=>$pr['id'],'u'=>$uid,'r'=>$rating,'b'=>$body ?: null]);

        $this->app['cache']->flush();
        return Json::ok([],201);
    }
}
