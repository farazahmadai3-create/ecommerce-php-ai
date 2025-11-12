 <?php $this->layout('layouts/master', ['title' => 'Checkout - Address']) ?>

<h2>Checkout — Address</h2>

<?php if (!empty($_GET['error'])): ?>
<p style="color:#d00;">Please fill all required fields correctly.</p>
<?php endif; ?>

<div style="display:flex; gap:24px;">
  <form action="/checkout/address" method="post" style="flex:1; max-width:560px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
      <label>Name *</label>
      <input name="name" required style="width:100%; padding:8px; margin:6px 0;">

      <label>Email *</label>
      <input type="email" name="email" required style="width:100%; padding:8px; margin:6px 0;">

      <label>Phone *</label>
      <input name="phone" required style="width:100%; padding:8px; margin:6px 0;">

      <label>Address Line 1 *</label>
      <input name="address1" required style="width:100%; padding:8px; margin:6px 0;">

      <label>Address Line 2</label>
      <input name="address2" style="width:100%; padding:8px; margin:6px 0;">

      <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
        <div>
          <label>City *</label>
          <input name="city" required style="width:100%; padding:8px; margin:6px 0;">
        </div>
        <div>
          <label>State *</label>
          <input name="state" required style="width:100%; padding:8px; margin:6px 0;">
        </div>
      </div>

      <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
        <div>
          <label>Postal Code *</label>
          <input name="postal" required style="width:100%; padding:8px; margin:6px 0;">
        </div>
        <div>
          <label>Country *</label>
          <input name="country" value="India" required style="width:100%; padding:8px; margin:6px 0;">
        </div>
      </div>

      <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px; margin-top:10px;">
        Continue to Payment
      </button>
  </form>

  <aside style="flex:1; background:#fff; border:1px solid #ddd; border-radius:8px; padding:16px;">
    <h3>Order Summary</h3>
    <p>Subtotal: ₹<?= number_format($totals['subtotal']) ?></p>
    <p>Shipping: ₹<?= number_format($totals['shipping']) ?></p>
    <p>Tax: ₹<?= number_format($totals['tax']) ?></p>
    <hr>
    <strong>Total: ₹<?= number_format($totals['total']) ?></strong>
  </aside>
</div>

