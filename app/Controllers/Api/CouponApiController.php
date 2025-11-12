<?php
namespace App\Controllers\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\Json;

class CouponApiController
{
    public function __construct(private array $app) {
        $this->db = $app['db'];
        $this->coupons = new \App\Services\CouponService($this->db);
        $this->checkout = new \App\Services\CheckoutService($this->db);
        $this->auth = new \App\Services\AuthService($this->db);
        $this->cart = new \App\Services\CartService($this->db);
    }

    public function apply(Request $req): Response
    {
        $code = strtoupper(trim((string)$req->request->get('code','')));
        if ($code==='' || !$this->cart->items()) return Json::err('Invalid',422);

        $c = $this->coupons->findActiveByCode($code);
        if (!$c) return Json::err('Not found',404);

        $totals = $this->checkout->totals();
        [$ok,$msg] = $this->coupons->canUse($c, $this->auth->id(), (float)$totals['subtotal']);
        if (!$ok) return Json::err($msg, 422);

        $amount = $this->coupons->discountAmount($c, (float)$totals['subtotal']);
        $_SESSION['coupon'] = ['id'=>(int)$c['id'], 'code'=>$c['code'], 'amount'=>$amount];

        $newTotals = $this->checkout->totals();
        return Json::ok(['coupon'=>$_SESSION['coupon'], 'totals'=>$newTotals]);
    }

    public function remove(Request $req): Response
    {
        unset($_SESSION['coupon']);
        $newTotals = $this->checkout->totals();
        return Json::ok(['totals'=>$newTotals]);
    }
}
