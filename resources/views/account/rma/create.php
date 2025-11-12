<?php $this->layout('layouts/account',['title'=>'Request Return']) ?>
<h1>Request Return — Order #<?= (int)$order['id'] ?></h1>
<form action="/account/rma/store" method="post">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
  <h3>Items</h3>
  <table style="width:100%;border-collapse:collapse;">
    <tr style="background:#eee;"><th>Product</th><th>Ordered</th><th>Return Qty</th><th>Condition</th></tr>
    <?php foreach($items as $it): ?>
      <tr style="border-bottom:1px solid #ddd;">
        <td><?= $this->e($it['name']) ?></td>
        <td><?= (int)$it['qty'] ?></td>
        <td>
          <input type="hidden" name="order_item_id[]" value="<?= (int)$it['id'] ?>">
          <input type="hidden" name="product_id[]" value="<?= (int)$it['product_id'] ?>">
          <input name="qty[]" type="number" min="0" max="<?= (int)$it['qty'] ?>" value="0" style="width:80px;">
        </td>
        <td>
          <select name="condition[]">
            <option value="sealed">Sealed</option>
            <option value="opened" selected>Opened</option>
            <option value="damaged">Damaged</option>
            <option value="missing_parts">Missing parts</option>
          </select>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h3 style="margin-top:16px;">Reason & Resolution</h3>
  <label>Reason</label>
  <input name="reason" required placeholder="e.g., Received damaged">
  <label>Resolution</label>
  <select name="resolution">
    <option value="refund">Refund</option>
    <option value="store_credit">Store Credit</option>
    <option value="exchange">Exchange</option>
  </select>
  <label>Note (optional)</label>
  <textarea name="note" rows="3"></textarea>

  <h3 style="margin-top:16px;">Pickup Address</h3>
  <input name="name" placeholder="Name" required>
  <input name="phone" placeholder="Phone" required>
  <input name="address" placeholder="Address" required>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
    <input name="city" placeholder="City" required>
    <input name="state" placeholder="State" required>
  </div>
  <input name="pincode" placeholder="PIN Code" required>

  <button style="margin-top:12px;padding:10px 14px;background:#000;color:#fff;border:none;border-radius:6px;">Submit Request</button>
</form>
