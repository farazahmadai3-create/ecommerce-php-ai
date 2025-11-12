<?php
namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SearchController
{
    public function __construct(private array $app)
    {
        $this->db     = $app['db'];
        $this->views  = $app['views'];
        $this->search = new \App\Services\SearchService($this->db);
        $this->price  = new \App\Services\PriceService($this->db);
    }

    public function index(Request $req): Response
    {
        $q = trim((string)$req->query->get('q',''));
        $opt = [
            'page' => (int)$req->query->get('page',1),
            'limit'=> (int)$req->query->get('limit',12),
            'sort' => (string)$req->query->get('sort','best'),
            'cat'  => (int)$req->query->get('cat',0),
            'min'  => $req->query->get('min',''),
            'max'  => $req->query->get('max',''),
            'in_stock' => (int)$req->query->get('in_stock',0)===1
        ];

        if ($q !== '') $this->search->trackTerm($q);

        [$rows,$total,$pages] = $this->search->products($q, $opt);

        $html = $this->views->render('search/index', [
            'q'=>$q,'rows'=>$rows,'total'=>$total,'pages'=>$pages,'page'=>$opt['page'],
            'price'=>$this->price, 'opt'=>$opt
        ]);
        return new Response($html, 200);
    }

    public function suggest(Request $req): Response
    {
        $pfx = (string)$req->query->get('q','');
        $list = $this->search->suggest($pfx, 8);
        header('Content-Type: application/json');
        return new Response(json_encode(['suggestions'=>$list]), 200);
    }
}

