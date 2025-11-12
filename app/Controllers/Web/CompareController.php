<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CompareController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
        $this->views = $app['views'];
        $this->compare = new \App\Services\CompareService($this->db);
        $this->price = new \App\Services\PriceService($this->db);
    }

    public function index(Request $req): Response
    {
        $items = $this->compare->list();
        $ids = array_column($items, 'id');

        $matrix = $this->compare->specMatrix($ids);

        $html = $this->views->render('compare/index', [
            'items'  => $items,
            'matrix' => $matrix,
            'price'  => $this->price
        ]);
        return new Response($html, 200);
    }

    public function add(Request $req): Response
    {
        $pid = (int)$req->request->get('product_id');
        if ($pid > 0) $this->compare->add($pid);
        return new Response('', 302, ['Location' => $req->headers->get('referer','/compare')]);
    }

    public function remove(Request $req): Response
    {
        $pid = (int)$req->request->get('product_id');
        $this->compare->remove($pid);
        return new Response('', 302, ['Location' => '/compare']);
    }

    public function clear(Request $req): Response
    {
        $_SESSION['compare'] = [];
        return new Response('', 302, ['Location' => '/compare']);
    }
}
