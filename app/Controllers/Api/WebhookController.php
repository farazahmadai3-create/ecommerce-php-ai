<?php

namespace App\Controllers\Api;

use App\Services\Payment\StripeGateway;
use App\Services\Payment\PaypalGateway;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class WebhookController
{
    protected array $app;
    protected \PDO $db;

    public function __construct(array $app)
    {
        $this->app = $app;
        $this->db  = $app['db'];
    }

    public function stripe(Request $req): Response
    {
        $payload = $req->getContent();
        $sig     = $req->headers->get('Stripe-Signature');

        $gw = new StripeGateway($_ENV['STRIPE_SECRET'] ?? '', $_ENV['STRIPE_WEBHOOK_SECRET'] ?? null);
        $evt = $gw->verifyWebhook($payload, $sig);

        if (!$evt['ok']) return new Response('bad', 400);

        if (($evt['type'] ?? '') === 'payment_intent.succeeded' && !empty($evt['order_id'])) {
            $this->markPaid((int)$evt['order_id'], 'stripe', $evt['provider_id'] ?? null);
        }

        return new Response('ok', 200);
    }

    public function paypal(Request $req): Response
    {
        $payload = $req->getContent();
        $gw = new PaypalGateway(
            $_ENV['PAYPAL_CLIENT_ID'] ?? '',
            $_ENV['PAYPAL_SECRET'] ?? '',
            $_ENV['PAYPAL_MODE'] ?? 'sandbox',
            $_ENV['PAYPAL_WEBHOOK_ID'] ?? null
        );

        $evt = $gw->verifyWebhook($payload, $req->headers->get('PayPal-Transmission-Sig'));

        if (!$evt['ok']) return new Response('bad', 400);

        $type = $evt['type'] ?? '';
        if (in_array($type, ['CHECKOUT.ORDER.APPROVED','PAYMENT.CAPTURE.COMPLETED'], true) && !empty($evt['order_id'])) {
            $this->markPaid((int)$evt['order_id'], 'paypal', $evt['provider_id'] ?? null);
        }

        return new Response('ok', 200);
    }

    private function markPaid(int $orderId, string $method, ?string $providerId): void
    {
        $stmt = $this->db->prepare("UPDATE orders SET payment_status='paid', updated_at=NOW() WHERE id=:id");
        $stmt->execute(['id' => $orderId]);

        // optional: add a payments table or log
        $this->app['logger']->info('Order paid', [
            'order_id' => $orderId,
            'method' => $method,
            'provider_id' => $providerId
        ]);
    }
}

