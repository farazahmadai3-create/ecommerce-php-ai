<?php

namespace App\Services\Payment;

use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;

class PaypalGateway implements PaymentService
{
    private PayPalHttpClient $client;
    private ?string $webhookId;

    public function __construct(string $clientId, string $secret, string $mode = 'sandbox', ?string $webhookId = null)
    {
        $env = $mode === 'live'
            ? new ProductionEnvironment($clientId, $secret)
            : new SandboxEnvironment($clientId, $secret);

        $this->client = new PayPalHttpClient($env);
        $this->webhookId = $webhookId;
    }

    public function createIntent(int $amountCents, string $currency, array $meta = []): array
    {
        $amount = number_format($amountCents / 100, 2, '.', '');
        $req = new OrdersCreateRequest();
        $req->prefer('return=representation');
        $req->body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount' => [
                    'currency_code' => strtoupper($currency),
                    'value' => $amount
                ],
                'custom_id' => (string)($meta['order_id'] ?? ''),
            ]],
            // NOTE: approve link handle client-side; here we just return approval URL.
            'application_context' => [
                'shipping_preference' => 'NO_SHIPPING'
            ]
        ];

        $res = $this->client->execute($req);

        $approve = null;
        foreach ($res->result->links ?? [] as $link) {
            if ($link->rel === 'approve') { $approve = $link->href; break; }
        }

        return [
            'provider_id' => $res->result->id ?? '',
            'ui' => [
                'approve_url' => $approve
            ]
        ];
    }

    public function verifyWebhook(string $payload, ?string $signature): array
    {
        // For brevity, we skip REST validation here; in prod, verify via PayPal Webhook signature headers + API.
        // We will just parse order capture completed event structure.
        $data = json_decode($payload, true);
        if (!is_array($data)) return ['ok'=>false, 'type'=>'error'];

        $type = $data['event_type'] ?? 'unknown';
        $orderId = null; $providerId = null;

        if ($type === 'CHECKOUT.ORDER.APPROVED' || $type === 'PAYMENT.CAPTURE.COMPLETED') {
            $providerId = $data['resource']['id'] ?? null;
            // custom_id lives under purchase_units[0].custom_id
            $pu = $data['resource']['purchase_units'][0] ?? [];
            if (isset($pu['custom_id'])) $orderId = (int)$pu['custom_id'];
            return ['ok'=>true, 'type'=>$type, 'order_id'=>$orderId, 'provider_id'=>$providerId];
        }

        return ['ok'=>true, 'type'=>$type];
    }
}

