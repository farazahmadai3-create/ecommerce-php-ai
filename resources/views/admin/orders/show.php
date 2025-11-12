<?php $this->layout('layouts/admin', ['title'=>'Order #'.$order['id']]) ?>

<h1>Order #<?= (int)$order['id'] ?></h1>

<section style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
  <div style="background:#fff; border:1px solid #ddd; border-radius:8px; padding:12px;">
    <h3>Customer</h3>
    <p><strong><?= $this->e($order['name']) ?></strong><br>
    <?= $this->e($order['email']) ?> — <?= $this->e($order['phone']) ?></p>
    <h4>Shipping</h4>
    <p>
      <?= $this->e($order['ship_address1']) ?> <?= $this->e($order['ship_address2']) ?><br>
      <?= $this->e($order['ship_city']) ?>, <?= $this->e($order['ship_state']) ?> <?= $this->e($order['ship_postal']) ?><br>
      <?= $this->e($order['ship_country']) ?>
    </p>
  </div>

  <div style="background:#fff; border:1px solid #ddd; border-radius:8px; padding:12px;">
    <h3>Summary</h3>
    <p>Subtotal: ₹<?= number_format($order['subtotal'],2) ?></p>
    <p>Shipping: ₹<?= number_format($order['shipping'],2) ?></p>
    <p>Tax: ₹<?= number_format($order['tax'],2) ?></p>
    <hr>
    <p><strong>Total: ₹<?= number_format($order['total_amount'],2) ?></strong></p>
    <p>Payment: <strong><?= ucfirst($order['payment_status']) ?></strong> via <?= strtoupper($order['payment_method']) ?></p>
    <p>Status: <strong><?= ucfirst($order['status']) ?></strong></p>
    <?php if (!empty($order['tracking_number'])): ?>
      <p>Tracking: <?= $this->e($order['tracking_number']) ?></p>
    <?php endif; ?>
  </div>
</section>

<section style="background:#fff; border:1px solid #ddd; border-radius:8px; padding:12px;">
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
      <td style="padding:8px; text-align:center;">₹<?= number_format($it['price'],2) ?></td>
      <td style="padding:8px; text-align:center;"><?= (int)$it['qty'] ?></td>
      <td style="padding:8px; text-align:center;">₹<?= number_format($it['qty']*$it['price'],2) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</section>

<section style="margin-top:16px; background:#fff; border:1px solid #ddd; border-radius:8px; padding:12px;">
  <h3>Update Status</h3>
  <form action="/admin/orders/<?= (int)$order['id'] ?>/status" method="post" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <div>
      <label style="font-size:12px; color:#666;">New Status</label>
      <select name="status" style="padding:6px 8px;">
        <?php
          $current = $order['status'];
          $map = [
            'pending'    => ['processing','cancelled'],
            'processing' => ['shipped','cancelled'],
            'shipped'    => ['delivered'],
            'delivered'  => [],
            'cancelled'  => [],
          ];
          $options = $map[$current] ?? [];
        ?>
        <?php foreach ($options as $st): ?>
          <option value="<?= $st ?>"><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="font-size:12px; color:#666;">Tracking # (optional)</label>
      <input type="text" name="tracking_number" value="<?= $this->e($order['tracking_number'] ?? '') ?>" style="padding:6px 8px;">
    </div>
    <div>
      <button style="padding:8px 12px; background:#111; color:#fff; border:none; border-radius:6px;">Update</button>
    </div>
  </form>
</section>
