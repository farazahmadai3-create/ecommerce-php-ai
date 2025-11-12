<?php
namespace App\Controllers\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\Json;

class SearchApiController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
        $this->search = new \App\Services\SearchService($this->db);
    }

    public function index(Request $req): Response
    {
        $q = (string)$req->query->get('q','');
        $opt = [
            'page' => (int)$req->query->get('page',1),
            'limit'=> (int)$req->query->get('limit',12),
            'sort' => (string)$req->query->get('sort','best'),
            'cat'  => (int)$req->query->get('cat',0),
            'min'  => $req->query->get('min',''),
            'max'  => $req->query->get('max',''),
            'in_stock' => (int)$req->query->get('in_stock',0)===1
        ];
        [$rows,$total,$pages] = $this->search->products($q, $opt);
        return Json::ok(['data'=>$rows,'meta'=>['total'=>$total,'pages'=>$pages]]);
    }

    public function suggest(Request $req): Response
    {
        $pfx = (string)$req->query->get('q','');
        $list = $this->search->suggest($pfx, 8);
        return Json::ok(['suggestions'=>$list]);
    }
}
