<?php

namespace App\Services\Payment;

use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Webhook;

class StripeGateway implements PaymentService
{
    private string $secret;
    private ?string $whSecret;

    public function __construct(string $secret, ?string $webhookSecret = null)
    {
        $this->secret   = $secret;
        $this->whSecret = $webhookSecret;
        Stripe::setApiKey($this->secret);
    }

    public function createIntent(int $amountCents, string $currency, array $meta = []): array
    {
        // Metadata me order_id zaroor bhejo taaki webhook se map ho sake
        $pi = PaymentIntent::create([
            'amount'               => $amountCents,
            'currency'             => $currency,
            'metadata'             => $meta,
            'automatic_payment_methods' => ['enabled' => true],
        ]);

        return [
            'provider_id' => $pi->id,
            'ui' => [
                'client_secret' => $pi->client_secret,
            ]
        ];
    }

    public function verifyWebhook(string $payload, ?string $signature): array
    {
        try {
            if (!$this->whSecret) {
                throw new \RuntimeException('Stripe webhook secret not set');
            }
            $event = Webhook::constructEvent($payload, $signature ?? '', $this->whSecret);

            // Normalize few important event types
            $type = $event->type;
            $object = $event->data->object ?? null;

            $orderId = null;
            $providerId = null;

            if ($type === 'payment_intent.succeeded' && $object) {
                $providerId = $object->id ?? null;
                $meta = (array)($object->metadata ?? []);
                $orderId = isset($meta['order_id']) ? (int)$meta['order_id'] : null;
                return ['ok'=>true, 'type'=>$type, 'order_id'=>$orderId, 'provider_id'=>$providerId];
            }

            return ['ok'=>true, 'type'=>$type, 'order_id'=>$orderId, 'provider_id'=>$providerId];
        } catch (\Throwable $e) {
            return ['ok'=>false, 'type'=>'error'];
        }
    }
}

