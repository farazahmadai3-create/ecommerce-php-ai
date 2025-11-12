<?php

namespace App\Controllers\Web;

use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\AuthService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckoutController
{
    protected array $app;
    protected \PDO $db;
    protected $views;
    protected CartService $cart;
    protected CheckoutService $checkout;
    protected AuthService $auth;

    public function __construct(array $app)
    {
        $this->app      = $app;
        $this->db       = $app['db'];
        $this->views    = $app['views'];
        $this->cart     = new CartService($this->db);
        $this->checkout = new CheckoutService($this->db);
        $this->auth     = new AuthService($this->db);
    }

    public function index(Request $req): Response
    {
        if (!$this->cart->items()) {
            return new Response('', 302, ['Location' => '/cart']);
        }

        $html = $this->views->render('checkout/address', [
            'auth'   => $this->auth->user(),
            'totals' => $this->checkout->totals(),
        ]);

        return new Response($html);
    }

    public function saveAddress(Request $req): Response
    {
        if (!$this->cart->items()) {
            return new Response('', 302, ['Location' => '/cart']);
        }

        $data = [
            'name'     => trim($req->request->get('name')),
            'email'    => trim($req->request->get('email')),
            'phone'    => trim($req->request->get('phone')),
            'address1' => trim($req->request->get('address1')),
            'address2' => trim($req->request->get('address2')),
            'city'     => trim($req->request->get('city')),
            'state'    => trim($req->request->get('state')),
            'postal'   => trim($req->request->get('postal')),
            'country'  => trim($req->request->get('country', 'India')),
        ];

        foreach (['name','email','phone','address1','city','state','postal','country'] as $f) {
    if (!isset($data[$f]) || trim($data[$f]) === '') {
        return new Response('', 302, ['Location' => '/checkout?error=invalid']);
    }
}

        $_SESSION['checkout_address'] = $data;

        return new Response('', 302, ['Location' => '/checkout/payment']);
    }

    public function pay(Request $req): Response
    {
        if (!$this->cart->items() || empty($_SESSION['checkout_address'])) {
            return new Response('', 302, ['Location' => '/checkout']);
        }

        $method = $req->request->get('method', 'cod');
        $_SESSION['checkout_payment'] = ['method' => $method];

        return new Response('', 302, ['Location' => '/checkout/review']);
    }
    public function paymentPage(Request $req): Response
{
    if (!$this->cart->items() || empty($_SESSION['checkout_address'])) {
        return new Response('', 302, ['Location' => '/checkout']);
    }

    // Render payment selection page
    $html = $this->views->render('checkout/payment', [
        'totals' => $this->checkout->totals(),
        'address' => $_SESSION['checkout_address']
    ]);

    return new Response($html);
}


    public function review(Request $req): Response
    {
        if (!$this->cart->items() || empty($_SESSION['checkout_address']) ||
            empty($_SESSION['checkout_payment'])) {
            return new Response('', 302, ['Location' => '/checkout']);
        }

        $html = $this->views->render('checkout/review', [
            'address' => $_SESSION['checkout_address'],
            'payment' => $_SESSION['checkout_payment'],
            'items'   => $this->cart->items(),
            'totals'  => $this->checkout->totals()
        ]);

        return new Response($html);
    }

    public function place(Request $req): Response
    {
        error_log("Place Debug: address=" . json_encode($_SESSION['checkout_address']));
        error_log("Place Debug: payment=" . json_encode($_SESSION['checkout_payment']));
        if (!$this->cart->items() ||
            empty($_SESSION['checkout_address']) ||
            empty($_SESSION['checkout_payment'])) {
            return new Response('', 302, ['Location' => '/checkout']);
        }

        $address = $_SESSION['checkout_address'];
        $payment = $_SESSION['checkout_payment'];

        $customer = $address + ['user_id' => $this->auth->id()];

        try {
            $orderId = $this->checkout->createOrder($customer, $payment['method']);

$wa = new \App\Services\WhatsAppService($this->db);

// Fetch order data to send
$order = $this->db->query("
    SELECT id, total, created_at 
    FROM orders 
    WHERE id = $orderId
")->fetch();

$items = $this->db->query("
    SELECT p.name, oi.qty, oi.price 
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = $orderId
")->fetchAll();

$msg = "New Order Received ✅\n\n"
     . "Order ID: {$order['id']}\n"
     . "Date: {$order['created_at']}\n"
     . "Total: ₹{$order['total']}\n\n"
     . "Items:\n";

foreach ($items as $i) {
    $msg .= "- {$i['name']} ({$i['qty']} × ₹{$i['price']})\n";
}

$msg .= "\nCustomer: {$customer['name']}\n"
      . "Phone: {$customer['phone']}\n"
      . "Address: {$customer['address1']}, {$customer['city']}\n";

// Send to admin WhatsApp number
$wa->sendMessage($_ENV['ADMIN_WA_NUMBER'], $msg);

            unset($_SESSION['checkout_address'], $_SESSION['checkout_payment']);
        } catch (\Throwable $e) {
            $this->app['logger']->error('Order create failed', ['e' => $e]);
            return new Response('', 302, ['Location' => '/checkout?error=failed']);
        }

        return new Response('', 302, ['Location' => '/orders#' . $orderId]);
    }
}
