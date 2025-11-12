 <?php $this->layout('layouts/master', ['title' => 'Checkout - Review']) ?>

<h2>Review & Place Order</h2>

<div style="display:flex; gap:24px;">
  <section style="flex:1;">
    <h3>Shipping</h3>
    <p>
      <?= $this->e($address['name']) ?><br>
      <?= $this->e($address['address1']) ?> <?= $this->e($address['address2'] ?? '') ?><br>
      <?= $this->e($address['city']) ?>, <?= $this->e($address['state']) ?> <?= $this->e($address['postal']) ?><br>
      <?= $this->e($address['country']) ?><br>
      <?= $this->e($address['email']) ?> | <?= $this->e($address['phone']) ?>
    </p>

    <h3>Payment</h3>
    <p>Method: <strong><?= strtoupper($payment['method']) ?></strong></p>

    <h3>Items</h3>
    <table style="width:100%; border-collapse:collapse;">
      <tr style="background:#eee;">
        <th style="padding:8px; text-align:left;">Product</th>
        <th style="padding:8px;">Price</th>
        <th style="padding:8px;">Qty</th>
        <th style="padding:8px;">Total</th>
      </tr>
      <?php foreach ($items as $it): ?>
      <tr style="border-bottom:1px solid #ddd;">
        <td style="padding:8px;"><?= $this->e($it['name']) ?></td>
        <td style="padding:8px; text-align:center;">₹<?= number_format($it['price']) ?></td>
        <td style="padding:8px; text-align:center;"><?= (int)$it['qty'] ?></td>
        <td style="padding:8px; text-align:center;">₹<?= number_format($it['qty'] * $it['price']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>

    <form action="/checkout/place" method="post" style="margin-top:16px;">
      <?= \App\Middlewares\CsrfGuard::field() ?>
      <button style="padding:12px 20px; background:#000; color:#fff; border:none; border-radius:6px;">
        Place Order
      </button>
    </form>
  </section>

  <aside style="flex:1; background:#fff; border:1px solid #ddd; border-radius:8px; padding:16px;">
    <h3>Order Summary</h3>
    <p>Subtotal: ₹<?= number_format($totals['subtotal']) ?></p>
    <p>Shipping: ₹<?= number_format($totals['shipping']) ?></p>
    <p>Tax: ₹<?= number_format($totals['tax']) ?></p>
    <hr>
    <strong>Total: ₹<?= number_format($totals['total']) ?></strong>
  </aside>
</div>
<?php if (($payment['method'] ?? 'cod') === 'stripe'): ?>
  <p>Stripe payment pending. Client Secret available — front-end card UI integrate karke confirm karein.</p>
  <?php if (!empty($payment['ui']['client_secret'])): ?>
    <code>client_secret: <?= $this->e($payment['ui']['client_secret']) ?></code>
  <?php endif; ?>
  <p>Payment complete hote hi webhook se order "paid" mark ho jayega.</p>
<?php elseif (($payment['method'] ?? 'cod') === 'paypal'): ?>
  <p>PayPal approval URL generate ho chuki hai. Client-side me button ke saath redirect karein.</p>
  <?php if (!empty($payment['ui']['approve_url'])): ?>
    <a href="<?= $this->e($payment['ui']['approve_url']) ?>" target="_blank">Open PayPal</a>
  <?php endif; ?>
  <p>Capture ke baad webhook "paid" mark kar dega.</p>
<?php else: ?>
  <p>COD selected — deliver par cash.</p>
<?php endif; ?>
<?php if (($payment['method'] ?? 'cod') === 'stripe'): ?>

<h3>Enter Card Details</h3>

<form id="stripe-form">
    <div id="card-element" style="padding:12px; border:1px solid #ccc; border-radius:6px; margin-bottom:12px;"></div>

    <button id="pay-btn"
        style="padding:12px 20px; background:#000; color:#fff; border:none; border-radius:6px;">
        Pay Now
    </button>
</form>

<script>
    initStripePayment("<?= $this->e($payment['ui']['client_secret'] ?? '') ?>");
</script>

<?php endif; ?>
<?php if (($payment['method'] ?? 'cod') === 'paypal'): ?>

<h3>Pay with PayPal</h3>

<button id="paypal-btn"
        style="padding:12px 20px; background:#003087; color:#fff; border:none; border-radius:6px;">
    Pay with PayPal
</button>

<script>
    initPayPalButton("<?= $this->e($payment['ui']['approve_url'] ?? '') ?>");
</script>

<?php endif; ?>


