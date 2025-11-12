 <?php $this->layout('layouts/master', ['title' => 'Your Cart']) ?>

<h2>Your Cart</h2>

<?php if (!$items): ?>
    <p>Your cart is empty.</p>
<?php else: ?>

<table style="width:100%; border-collapse:collapse; margin-top:20px;">
    <tr style="background:#eee;">
        <th style="padding:10px; text-align:left;">Product</th>
        <th style="padding:10px;">Price</th>
        <th style="padding:10px;">Qty</th>
        <th style="padding:10px;">Total</th>
        <th style="padding:10px;">Action</th>
    </tr>

    <?php foreach ($items as $item): ?>
        <tr style="border-bottom:1px solid #ddd;">
            <td style="padding:10px;">
                <img src="/uploads/<?= $this->e($item['thumbnail']) ?>" 
                     style="height:50px; width:50px; object-fit:cover; margin-right:10px;">
                <?= $this->e($item['name']) ?>
            </td>

            <td style="text-align:center;">₹<?= number_format($item['price']) ?></td>

            <td style="text-align:center;">
                <form action="/cart/update" method="post">
                    <?= \App\Middlewares\CsrfGuard::field() ?>
                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                    <input type="number" name="qty" 
                           value="<?= $item['qty'] ?>" 
                           min="1"
                           style="width:60px; padding:4px;">
                    <button style="padding:6px 10px;">Update</button>
                </form>
            </td>

            <td style="text-align:center;">
                ₹<?= number_format($item['qty'] * $item['price']) ?>
            </td>

            <td style="text-align:center;">
                <form action="/cart/remove" method="post">
                    <?= \App\Middlewares\CsrfGuard::field() ?>
                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                    <button style="padding:6px 10px; background:#f33; color:#fff; border:none;">
                        Remove
                    </button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>

</table>

<h3 style="margin-top:30px;">Grand Total: ₹<?= number_format($total) ?></h3>
<h3>Have a coupon?</h3>

<?php if (!empty($_SESSION['coupon'])): ?>
  <div style="background:#f1f7ec; padding:10px; border:1px solid #bde5a8; border-radius:6px; margin-bottom:10px;">
    Applied: <strong><?= $this->e($_SESSION['coupon']['code']) ?></strong>
    — Discount: <strong>₹<?= number_format($_SESSION['coupon']['amount'], 2) ?></strong>
    <form action="/cart/coupon/remove" method="post" style="display:inline; margin-left:10px;">
      <?= \App\Middlewares\CsrfGuard::field() ?>
      <button style="background:none; border:none; color:#c00; text-decoration:underline;">Remove</button>
    </form>
  </div>
<?php else: ?>
  <form action="/cart/coupon/apply" method="post" style="display:flex; gap:8px; margin-bottom:10px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <input type="text" name="code" placeholder="ENTER CODE"
           style="padding:10px; border:1px solid #ccc; border-radius:6px; text-transform:uppercase;">
    <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">Apply</button>
  </form>
<?php endif; ?>

<!-- Totals breakdown -->
<div style="margin-top:10px;">
  <div>Subtotal: ₹<?= number_format($totals['subtotal'],2) ?></div>
  <?php if ($totals['coupon'] > 0): ?>
    <div>Coupon: − ₹<?= number_format($totals['coupon'],2) ?></div>
  <?php endif; ?>
  <div>Shipping: ₹<?= number_format($totals['shipping'],2) ?></div>
  <div>Tax: ₹<?= number_format($totals['tax'],2) ?></div>
  <hr>
  <div><strong>Total: ₹<?= number_format($totals['total'],2) ?></strong></div>
</div>


<a href="/checkout" 
   style="display:inline-block; margin-top:16px; padding:12px 20px; background:#000; color:#fff; border-radius:6px;">
   Proceed to Checkout
</a>

<?php endif; ?>
<?php
// cart items currently do not carry 'stock'; optional: fetch live stock per row in controller,
// but simpler: keep as-is; server-side update() already caps to stock.
?>
<input type="number" name="qty" value="<?= $item['qty'] ?>" min="1" style="width:60px; padding:4px;">


