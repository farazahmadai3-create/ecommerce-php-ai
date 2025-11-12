<?php

namespace App\Controllers\Web;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\CouponService;
use App\Services\AuthService;
use App\Middlewares\RateLimiter;

class CouponController
{
    public function __construct(private array $app)
    {
        $this->db = $app['db'];
        $this->views = $app['views'];
        $this->auth = new AuthService($this->db);
        $this->coupons = new CouponService($this->db);
        $this->cart = new \App\Services\CartService($this->db);
        $this->checkout = new \App\Services\CheckoutService($this->db);
    }

    public function apply(Request $req): Response
    {
        if (RateLimiter::tooManyRequests('coupon-apply', 10, 60)) {
            return new Response('', 302, ['Location'=>'/cart?error=rate']);
        }

        $code = strtoupper(trim((string)$req->request->get('code','')));
        if ($code === '' || !$this->cart->items()) {
            return new Response('', 302, ['Location'=>'/cart?error=invalid']);
        }

        $coupon = $this->coupons->findActiveByCode($code);
        if (!$coupon) return new Response('', 302, ['Location'=>'/cart?error=notfound']);

        $totals = $this->checkout->totals(); // current totals BEFORE coupon
        $uid = $this->auth->id();

        [$ok, $msg] = $this->coupons->canUse($coupon, $uid, (float)$totals['subtotal']);
        if (!$ok) return new Response('', 302, ['Location'=>'/cart?error='.urlencode($msg)]);

        $amount = $this->coupons->discountAmount($coupon, (float)$totals['subtotal']);
        $_SESSION['coupon'] = [
            'id' => (int)$coupon['id'],
            'code' => $coupon['code'],
            'amount' => $amount,
        ];

        return new Response('', 302, ['Location'=>'/cart?applied=1']);
    }

    public function remove(Request $req): Response
    {
        unset($_SESSION['coupon']);
        return new Response('', 302, ['Location'=>'/cart?removed=1']);
    }
}
