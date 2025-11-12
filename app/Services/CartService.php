<?php

namespace App\Services;

class CartService
{
    protected \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /**
     * Add product to cart with stock check
     */
    public function add(int $productId, int $qty = 1)
    {
        // Fetch product with stock
        $stmt = $this->db->prepare("
            SELECT id, name, price, thumbnail, stock
            FROM products 
            WHERE id = :id LIMIT 1
        ");
        $stmt->execute(['id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) return false;

        $existingQty = $_SESSION['cart'][$productId]['qty'] ?? 0;
        $desired = $existingQty + $qty;

        // Cap to available stock
        $stock = (int)$product['stock'];
        if ($stock <= 0) {
            return false;
        }
        if ($desired > $stock) {
            $desired = $stock;
        }

        $_SESSION['cart'][$productId] = [
            'id'        => $product['id'],
            'name'      => $product['name'],
            'price'     => $product['price'],
            'thumbnail' => $product['thumbnail'],
            'qty'       => $desired
        ];

        return true;
    }

    /**
     * Remove item
     */
    public function remove(int $productId)
    {
        unset($_SESSION['cart'][$productId]);
    }

    /**
     * Update quantity with stock cap
     */
    public function update(int $productId, int $qty)
    {
        if (!isset($_SESSION['cart'][$productId])) return;

        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }

        // fetch stock
        $st = $this->db->prepare("SELECT stock FROM products WHERE id = :id");
        $st->execute(['id' => $productId]);
        $stock = (int)($st->fetch()['stock'] ?? 0);

        if ($stock <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }

        $_SESSION['cart'][$productId]['qty'] = min($qty, $stock);
    }

    /**
     * Cart items
     */
    public function totals(): array
{
    $items = $this->items();
    $subtotal = 0;

    // 1️⃣ Subtotal
    foreach ($items as $it) {
        $subtotal += $it['price'] * $it['qty'];
    }

    // 2️⃣ Coupon discount (if session me set hai)
    $couponAmount = 0;
    if (!empty($_SESSION['coupon'])) {
        $couponAmount = (float)($_SESSION['coupon']['amount'] ?? 0);
        $couponAmount = min($couponAmount, $subtotal);
    }

    // 3️⃣ Tax aur shipping (placeholder — static 0)
    $tax = 0.00;
    $shipping = 0.00;

    // 4️⃣ Final total
    $total = max(0, $subtotal - $couponAmount + $tax + $shipping);

    // ✅ Return all values safely (no undefined key warning)
    return [
        'subtotal' => round($subtotal, 2),
        'coupon'   => round($couponAmount, 2),
        'tax'      => round($tax, 2),
        'shipping' => round($shipping, 2),
        'total'    => round($total, 2)
    ];
}


    public function items(): array
    {
        return $_SESSION['cart'];
    }

    /**
     * Total price
     */
    public function total(): float
    {
        $sum = 0;

        foreach ($_SESSION['cart'] as $item) {
            $sum += $item['price'] * $item['qty'];
        }

        return $sum;
    }

    /**
     * Clear cart
     */
    public function clear()
    {
        $_SESSION['cart'] = [];
    }
}
