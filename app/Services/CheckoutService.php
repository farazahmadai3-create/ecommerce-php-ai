<?php

namespace App\Services;

class CheckoutService
{
    protected \PDO $db;
    protected CartService $cart;
    protected InventoryService $inv;

    public function __construct(\PDO $db)
    {
        $this->db   = $db;
        $this->cart = new CartService($db);
        $this->inv  = new InventoryService($db);
    }

    /**
     * Totals calculation (with coupon)
     */
    public function totals(): array
    {
        $items = $this->cart->items();

        // 1) subtotal
        $subtotal = 0;
        foreach ($items as $it) {
            $subtotal += $it['price'] * $it['qty'];
        }

        // 2) coupon
        $couponAmount = 0;
        if (!empty($_SESSION['coupon'])) {
            $couponAmount = (float)$_SESSION['coupon']['amount'];
            $couponAmount = min($couponAmount, $subtotal);
        }

        // 3) after coupon
        $afterCoupon = max(0, $subtotal - $couponAmount);

        // 4) tax (placeholder)
        $tax = 0.00;

        // 5) shipping (placeholder)
        $shipping = $afterCoupon > 0 ? 0.00 : 0.00;

        // 6) total
        $total = $afterCoupon + $tax + $shipping;

        return [
            'items'     => $items,
            'subtotal'  => round($subtotal, 2),
            'coupon'    => round($couponAmount, 2),
            'tax'       => round($tax, 2),
            'shipping'  => round($shipping, 2),
            'total'     => round($total, 2)
        ];
    }

    /**
     * Create order with stock reservation (transaction safe)
     */
    public function createOrder(array $customer, string $paymentMethod = 'cod'): int
    {
        $items = $this->cart->items();
        if (!$items) {
            throw new \RuntimeException('Cart is empty');
        }

        $totals = $this->totals();

        $this->db->beginTransaction();
        try {

            // ✅ 1) Stock reserve
            foreach ($items as $it) {
                $this->inv->reserveOrFail((int)$it['id'], (int)$it['qty']);
            }

            // ✅ 2) INSERT into orders table
            $stmt = $this->db->prepare("
                INSERT INTO orders
                (user_id, email, phone, name,
                 ship_address1, ship_address2, ship_city, ship_state, ship_postal, ship_country,
                 subtotal, shipping, tax, total_amount, payment_method, payment_status, status,
                 created_at, updated_at)
                VALUES
                (:user_id, :email, :phone, :name,
                 :a1, :a2, :city, :state, :postal, :country,
                 :subtotal, :shipping, :tax, :total, :pm, :pstatus, :status,
                 NOW(), NOW())
            ");

            $stmt->execute([
                'user_id' => $customer['user_id'] ?? null,
                'email'   => $customer['email'],
                'phone'   => $customer['phone'],
                'name'    => $customer['name'],

                'a1'      => $customer['address1'],
                'a2'      => $customer['address2'] ?? null,
                'city'    => $customer['city'],
                'state'   => $customer['state'],
                'postal'  => $customer['postal'],
                'country' => $customer['country'],

                'subtotal'=> $totals['subtotal'],
                'shipping'=> $totals['shipping'],
                'tax'     => $totals['tax'],
                'total'   => $totals['total'],

                'pm'      => $paymentMethod,
                'pstatus' => 'pending',
                'status'  => 'pending'
            ]);

            $orderId = (int)$this->db->lastInsertId();

            // ✅ 3) Insert order items
            $itemStmt = $this->db->prepare("
                INSERT INTO order_items (order_id, product_id, name, price, qty, created_at, updated_at)
                VALUES (:oid, :pid, :name, :price, :qty, NOW(), NOW())
            ");

            foreach ($items as $it) {
                $itemStmt->execute([
                    'oid'   => $orderId,
                    'pid'   => $it['id'],
                    'name'  => $it['name'],
                    'price' => $it['price'],
                    'qty'   => $it['qty'],
                ]);
            }

            // ✅ success
            $this->db->commit();
            $this->cart->clear();

            return $orderId;

        } catch (\Throwable $e) {
            // rollback stock + order
            $this->db->rollBack();
            throw $e;
        }
    }
}
