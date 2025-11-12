<?php $this->layout('layouts/admin', ['title'=>'Orders']) ?>
<?php $pages = $pages ?? 1; $page = $page ?? 1; ?>

<h1>Orders</h1>

<form method="get" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; margin-bottom:12px;">
  <div>
    <label style="font-size:12px; color:#666;">Status</label>
    <select name="status" style="padding:6px 8px;">
      <option value="">All</option>
      <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
        <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label style="font-size:12px; color:#666;">Email</label>
    <input type="text" name="email" value="<?= $this->e($email) ?>" style="padding:6px 8px;">
  </div>
  <div>
    <label style="font-size:12px; color:#666;">From</label>
    <input type="date" name="from" value="<?= $this->e($from) ?>" style="padding:6px 8px;">
  </div>
  <div>
    <label style="font-size:12px; color:#666;">To</label>
    <input type="date" name="to" value="<?= $this->e($to) ?>" style="padding:6px 8px;">
  </div>
  <div>
    <button style="padding:8px 12px; background:#000; color:#fff; border:none; border-radius:6px;">Apply</button>
  </div>
</form>

<form action="/admin/orders/export" method="post" style="margin-bottom:12px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <input type="hidden" name="status" value="<?= $this->e($status) ?>">
  <input type="hidden" name="from" value="<?= $this->e($from) ?>">
  <input type="hidden" name="to" value="<?= $this->e($to) ?>">
  <button style="padding:6px 10px; background:#444; color:#fff; border:none; border-radius:6px;">Export CSV</button>
</form>

<table style="width:100%; border-collapse:collapse;">
  <tr style="background:#eee;">
    <th style="padding:10px;">ID</th>
    <th style="padding:10px;">Customer</th>
    <th style="padding:10px;">Email</th>
    <th style="padding:10px;">Total</th>
    <th style="padding:10px;">Payment</th>
    <th style="padding:10px;">Status</th>
    <th style="padding:10px;">Date</th>
    <th style="padding:10px;">Action</th>
  </tr>
  <?php foreach ($orders as $o): ?>
    <tr style="border-bottom:1px solid #ddd;">
      <td style="padding:10px;"><?= (int)$o['id'] ?></td>
      <td style="padding:10px;"><?= $this->e($o['name'] ?? '-') ?></td>
      <td style="padding:10px;"><?= $this->e($o['email'] ?? '-') ?></td>
      <td style="padding:10px;">₹<?= number_format($o['total_amount'], 2) ?></td>
      <td style="padding:10px;"><?= $this->e($o['payment_status']) ?></td>
      <td style="padding:10px;"><?= ucfirst($o['order_status']) ?></td>
      <td style="padding:10px;"><?= $this->e($o['created_at']) ?></td>
      <td style="padding:10px;"><a href="/admin/orders/<?= (int)$o['id'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
</table>

<?php if ($pages > 1): ?>
<nav style="margin-top:16px;">
  <?php for ($p=1;$p<=$pages;$p++): 
    $q = http_build_query(['page'=>$p,'status'=>$status,'email'=>$email,'from'=>$from,'to'=>$to]);
  ?>
    <a href="/admin/orders?<?= $q ?>"
       style="display:inline-block; padding:6px 10px; margin-right:6px; border:1px solid #ccc; border-radius:4px; <?= $p==$page?'background:#000;color:#fff;':'' ?>">
       <?= $p ?>
    </a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
