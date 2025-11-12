<?php

namespace App\Controllers\Web;

use App\Services\CartService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CartController
{
    protected $app;
    protected $db;
    protected $views;
    protected $cart;

    public function __construct(array $app)
    {
        $this->app   = $app;
        $this->db    = $app['db'];
        $this->views = $app['views'];
        $this->cart  = new CartService($this->db);
    }

   public function index(Request $req): Response
{
    $items  = $this->cart->items();
    $totals = $this->cart->totals(); // ✅ Get all totals (subtotal, tax, shipping, total)

    $html = $this->views->render('cart/index', [
        'items'  => $items,
        'total'  => $totals['total'] ?? 0,
        'totals' => $totals            // ✅ Pass the whole totals array to the view
    ]);

    return new Response($html, 200);
}


    public function add(Request $req): Response
    {
        $productId = (int)$req->request->get('product_id');
        $qty       = (int)$req->request->get('qty', 1);

        $this->cart->add($productId, $qty);

        return new Response("added", 302, ["Location" => "/cart"]);
    }

    public function remove(Request $req): Response
    {
        $productId = (int)$req->request->get('product_id');

        $this->cart->remove($productId);

        return new Response("removed", 302, ["Location" => "/cart"]);
    }

    public function update(Request $req): Response
    {
        $productId = (int)$req->request->get('product_id');
        $qty       = (int)$req->request->get('qty');

        $this->cart->update($productId, $qty);

        return new Response("updated", 302, ["Location" => "/cart"]);
    }
}

