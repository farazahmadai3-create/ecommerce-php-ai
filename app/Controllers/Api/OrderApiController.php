<?php
namespace App\Controllers\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\Json;
use App\Middlewares\ApiAuth;
use App\Services\CheckoutService;
use App\Services\CartService;

class OrderApiController
{
    public function __construct(private array $app) {}

    public function index(Request $req): Response
    {
        $db = $this->app['db'];
        $uid = ApiAuth::require($req);

        $st = $db->prepare("SELECT id,total_amount,status,payment_status,created_at FROM orders WHERE user_id=:u ORDER BY id DESC LIMIT 100");
        $st->execute(['u'=>$uid]);
        $rows = $st->fetchAll();
        return Json::ok(['data'=>$rows]);
    }

    /**
     * Create order (COD) directly from payload (mobile apps generally maintain own cart).
     * Payload:
     * {
     *   "items":[{"product_id":1,"qty":2}, ...],
     *   "customer":{"name":"","email":"","phone":"","address1":"","address2":"","city":"","state":"","postal":"","country":"India"}
     * }
     */
    public function create(Request $req): Response
    {
        $uid = ApiAuth::require($req);
        $db  = $this->app['db'];

        $body = json_decode($req->getContent(), true) ?: [];
        $items = $body['items'] ?? [];
        $cust  = $body['customer'] ?? [];

        // validate
        foreach (['name','email','phone','address1','city','state','postal'] as $f) {
            if (empty($cust[$f])) return Json::err("Missing field: $f", 422);
        }
        if (!filter_var($cust['email'], FILTER_VALIDATE_EMAIL)) return Json::err('Invalid email', 422);
        if (!is_array($items) || count($items)===0) return Json::err('No items', 422);

        // Build a temporary cart from payload (server-side verify price/stock)
        $cart = new CartService($db);
        $cart->clear();
        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $qty = max(1, (int)($it['qty'] ?? 1));
            if ($pid<=0) continue;
            $cart->add($pid, $qty); // our CartService caps to stock
        }
        if (!$cart->items()) return Json::err('Items invalid or out of stock', 422);

        $checkout = new CheckoutService($db);
        try {
            $orderId = $checkout->createOrder(
                ['user_id'=>$uid] + $cust + ['country'=>($cust['country'] ?? 'India')],
                'cod'
            );
        } catch (\Throwable $e) {
            $this->app['logger']->error('API order create failed', ['e'=>$e]);
            return Json::err('Order failed', 500);
        }

        return Json::ok(['order_id'=>$orderId], 201);
    }
}
