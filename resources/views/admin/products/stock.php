<?php $this->layout('layouts/admin',['title'=>'Stock — '.$product['name']]) ?>
<h1>Stock — <?= $this->e($product['name']) ?></h1>

<table style="width:100%;border-collapse:collapse;">
<tr style="background:#eee;"><th>Warehouse</th><th>On-hand</th><th>Reserved</th><th>Available</th></tr>
<?php foreach($stocks as $s): ?>
<tr style="border-bottom:1px solid #ddd;">
  <td><?= $this->e($s['code']) ?> — <?= $this->e($s['name']) ?></td>
  <td><?= (int)$s['qty'] ?></td>
  <td><?= (int)$s['reserved'] ?></td>
  <td><?= (int)$s['qty'] - (int)$s['reserved'] ?></td>
</tr>
<?php endforeach; ?>
</table>

<h3 style="margin-top:16px;">Adjust / Transfer</h3>

<form method="post" action="/admin/products/<?= (int)$product['id'] ?>/stock/add" style="display:inline-block;margin-right:10px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <select name="warehouse_id"><?php foreach($warehouses as $w): ?><option value="<?= (int)$w['id'] ?>"><?= $this->e($w['code']) ?></option><?php endforeach; ?></select>
  <input type="number" name="qty" placeholder="+Qty" required>
  <button>Add</button>
</form>

<form method="post" action="/admin/products/<?= (int)$product['id'] ?>/stock/out" style="display:inline-block;margin-right:10px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <select name="warehouse_id"><?php foreach($warehouses as $w): ?><option value="<?= (int)$w['id'] ?>"><?= $this->e($w['code']) ?></option><?php endforeach; ?></select>
  <input type="number" name="qty" placeholder="-Qty" required>
  <button>Deduct</button>
</form>

<form method="post" action="/admin/products/<?= (int)$product['id'] ?>/stock/transfer" style="display:inline-block;">
  <?= \App\Helpers\ResponseHelpers::csrf() ?>
  <select name="from_warehouse"><?php foreach($warehouses as $w): ?><option value="<?= (int)$w['id'] ?>"><?= $this->e($w['code']) ?></option><?php endforeach; ?></select>
  →
  <select name="to_warehouse"><?php foreach($warehouses as $w): ?><option value="<?= (int)$w['id'] ?>"><?= $this->e($w['code']) ?></option><?php endforeach; ?></select>
  <input type="number" name="qty" placeholder="Qty" required>
  <button>Transfer</button>
</form>
