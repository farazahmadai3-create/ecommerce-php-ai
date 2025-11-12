<?php
namespace App\Services;

final class RefundService
{
    public function __construct(private \PDO $db) {}

    /** Stub: integrate with your payment gateway refunds API */
    public function refundToOriginal(int $orderId, float $amountInINR, string $reason): string
    {
        // call gateway → return reference / txn id
        $ref = 'RF-'.time().'-'.random_int(100,999);
        // store in order_payments/refunds table if you have one
        return $ref;
    }

    public function issueStoreCredit(int $userId, float $amountInINR, string $note): string
    {
        // add to wallet/store_credits table (create if needed)
        $ref = 'CR-'.time().'-'.random_int(100,999);
        return $ref;
    }
}
