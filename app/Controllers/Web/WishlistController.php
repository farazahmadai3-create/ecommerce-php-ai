<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class WishlistController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
        $this->views = $app['views'];
        $this->auth = new \App\Services\AuthService($this->db);
        $this->wishlist = new \App\Services\WishlistService($this->db);
        $this->cart = new \App\Services\CartService($this->db);
    }

    private function requireLogin()
    {
        if (!$this->auth->id()) {
            header('Location: /login?redirect=/wishlist');
            exit;
        }
    }

    public function index(Request $req): Response
    {
        $this->requireLogin();

        $uid = $this->auth->id();
        $items = $this->wishlist->items($uid);

        $html = $this->views->render('wishlist/index', [
            'items'=>$items,
            'count'=>count($items)
        ]);
        return new Response($html,200);
    }

    public function add(Request $req): Response
    {
        $this->requireLogin();

        $pid = (int)$req->request->get('product_id');
        if ($pid > 0) {
            $this->wishlist->add($this->auth->id(), $pid);
        }

        return new Response('',302,['Location'=>$req->headers->get('referer','/wishlist')]);
    }

    public function remove(Request $req): Response
    {
        $this->requireLogin();

        $pid = (int)$req->request->get('product_id');
        $this->wishlist->remove($this->auth->id(), $pid);

        return new Response('',302,['Location'=>$req->headers->get('referer','/wishlist')]);
    }

    public function moveToCart(Request $req): Response
    {
        $this->requireLogin();

        $pid = (int)$req->request->get('product_id');
        $this->wishlist->remove($this->auth->id(), $pid);

        $this->cart->add($pid, 1); // default qty
        return new Response('',302,['Location'=>'/cart']);
    }
}
