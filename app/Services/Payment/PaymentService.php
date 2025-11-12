<?php

namespace App\Services\Payment;

interface PaymentService
{
    /**
     * Creates a payment "intent" or order with provider and returns
     * provider reference + anything UI needs (client_secret/approve_url).
     *
     * @param int   $amountCents amount in smallest currency unit (INR paise)
     * @param string $currency   ISO currency like 'inr'
     * @param array $meta        e.g. ['order_id'=>123, ...]
     * @return array{provider_id:string, ui?:array}
     */
    public function createIntent(int $amountCents, string $currency, array $meta = []): array;

    /**
     * Verify webhook payload and return normalized event.
     * @return array{ok:bool, type:string, order_id?:int, provider_id?:string}
     */
    public function verifyWebhook(string $payload, ?string $signature): array;
}

