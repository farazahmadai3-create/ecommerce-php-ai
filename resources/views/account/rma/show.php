<?php $this->layout('layouts/account',['title'=>'RMA #'.$rma['rma_no']]) ?>
<h1>RMA <?= $this->e($rma['rma_no']) ?></h1>
<p>Status: <strong><?= ucfirst($rma['status']) ?></strong></p>
<?php if($rma['tracking_no']): ?>
  <p>Return Shipment: <?= $this->e($rma['courier']) ?> — <?= $this->e($rma['tracking_no']) ?></p>
<?php endif; ?>

<h3>Items</h3>
<ul>
  <?php foreach($rma['items'] as $it): ?>
    <li>#<?= (int)$it['product_id'] ?> × <?= (int)$it['qty'] ?> (<?= $this->e($it['condition']) ?>)</li>
  <?php endforeach; ?>
</ul>

<h3>Messages</h3>
<div style="border:1px solid #eee;padding:10px;border-radius:6px;">
  <?php foreach($msgs as $m): ?>
    <div style="margin-bottom:8px;">
      <strong><?= $m['sender']=='admin'?'Support':'You' ?>:</strong>
      <div><?= nl2br($this->e($m['message'])) ?></div>
      <small><?= $m['created_at'] ?></small>
    </div>
  <?php endforeach; ?>
</div>

<form method="post" action="/account/rma/<?= (int)$rma['id'] ?>/message" style="margin-top:10px;">
  <?= \App\Helpers\ResponseHelpers::csrf() ?>
  <textarea name="message" required style="width:100%;height:80px;"></textarea>
  <button style="margin-top:6px;">Send</button>
</form>
<?php $this->layout('layouts/admin',['title'=>'RMA '.$rma['rma_no']]) ?>
<h1>RMA <?= $this->e($rma['rma_no']) ?> — Order #<?= (int)$rma['order_id'] ?></h1>
<p>Status: <strong><?= ucfirst($rma['status']) ?></strong></p>

<h3>Items</h3>
<ul>
  <?php foreach($rma['items'] as $it): ?>
    <li>Product #<?= (int)$it['product_id'] ?> × <?= (int)$it['qty'] ?> (<?= $this->e($it['condition']) ?>)</li>
  <?php endforeach; ?>
</ul>

<form method="post" action="/admin/rmas/<?= (int)$rma['id'] ?>/approve" style="display:inline-block;">
  <?= \App\Helpers\ResponseHelpers::csrf() ?><button>Approve</button>
</form>
<form method="post" action="/admin/rmas/<?= (int)$rma['id'] ?>/reject" style="display:inline-block;">
  <?= \App\Helpers\ResponseHelpers::csrf() ?><button>Reject</button>
</form>

<h3 style="margin-top:16px;">Logistics</h3>
<form method="post" action="/admin/rmas/<?= (int)$rma['id'] ?>/logistics">
  <?= \App\Helpers\ResponseHelpers::csrf() ?>
  <select name="warehouse_id">
    <option value="">— Choose Warehouse —</option>
    <?php foreach($warehouses as $w): ?>
      <option value="<?= (int)$w['id'] ?>" <?= $rma['warehouse_id']==$w['id']?'selected':'' ?>><?= $this->e($w['code']) ?></option>
    <?php endforeach; ?>
  </select>
  <input name="courier" placeholder="Courier" value="<?= $this->e($rma['courier'] ?? '') ?>">
  <input name="tracking_no" placeholder="Tracking No" value="<?= $this->e($rma['tracking_no'] ?? '') ?>">
  <input name="label_url" placeholder="Label URL" value="<?= $this->e($rma['shipping_label_url'] ?? '') ?>">
  <button>Save & Mark In-Transit</button>
</form>

<h3 style="margin-top:16px;">Receive & Inspect</h3>
<form method="post" action="/admin/rmas/<?= (int)$rma['id'] ?>/receive">
  <?= \App\Helpers\ResponseHelpers::csrf() ?>
  <button>Mark Received & Compute Refund</button>
</form>

<?php if(!empty($rma['refund_amount'])): ?>
  <p>Refundable: <strong>₹<?= number_format($rma['refund_amount'],2) ?></strong>
    <?php if(!empty($rma['restock_fee'])): ?> (Restock fee: ₹<?= number_format($rma['restock_fee'],2) ?>)<?php endif; ?>
  </p>
  <form method="post" action="/admin/rmas/<?= (int)$rma['id'] ?>/refund" style="display:inline-block;">
    <?= \App\Helpers\ResponseHelpers::csrf() ?>
    <button>Process Refund / Credit</button>
  </form>
<?php endif; ?>

<h3 style="margin-top:16px;">Messages</h3>
<div style="border:1px solid #eee;padding:10px;border-radius:6px;max-width:800px;">
  <?php foreach($msgs as $m): ?>
    <div style="margin-bottom:8px;">
      <strong><?= $m['sender']=='admin'?'Admin':'Customer' ?>:</strong>
      <div><?= nl2br($this->e($m['message'])) ?></div>
      <small><?= $m['created_at'] ?></small>
    </div>
  <?php endforeach; ?>
</div>
<form method="post" action="/account/rma/<?= (int)$rma['id'] ?>/message">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <textarea name="message" placeholder="Reply to customer..." style="width:100%;height:80px;"></textarea>
  <button>Send</button>
</form>
