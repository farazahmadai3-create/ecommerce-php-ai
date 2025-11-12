<?php $this->layout('layouts/account',['title'=>'My Returns']) ?>
<h1>My Returns</h1>
<table style="width:100%;border-collapse:collapse;">
<tr style="background:#eee;"><th>RMA</th><th>Order</th><th>Status</th><th>Reason</th><th>Resolution</th><th>Created</th><th></th></tr>
<?php foreach($rows as $r): ?>
<tr style="border-bottom:1px solid #ddd;">
  <td><?= $this->e($r['rma_no']) ?></td>
  <td>#<?= (int)$r['order_id'] ?></td>
  <td><?= ucfirst($r['status']) ?></td>
  <td><?= $this->e($r['reason']) ?></td>
  <td><?= ucfirst($r['resolution']) ?></td>
  <td><?= $r['created_at'] ?></td>
  <td><a href="/account/rma/<?= (int)$r['id'] ?>">View</a></td>
</tr>
<?php endforeach; ?>
</table>
<?php $this->layout('layouts/admin',['title'=>'RMAs']) ?>
<h1>Returns (RMA)</h1>
<table style="width:100%;border-collapse:collapse;">
<tr style="background:#eee;"><th>RMA</th><th>Order</th><th>User</th><th>Status</th><th>Reason</th><th>Resolution</th><th>Created</th><th></th></tr>
<?php foreach($rows as $r): ?>
<tr style="border-bottom:1px solid #ddd;">
  <td><?= $this->e($r['rma_no']) ?></td>
  <td><?= $this->e($r['order_no']) ?> (#<?= (int)$r['order_id'] ?>)</td>
  <td><?= $this->e($r['email']) ?></td>
  <td><?= ucfirst($r['status']) ?></td>
  <td><?= $this->e($r['reason']) ?></td>
  <td><?= ucfirst($r['resolution']) ?></td>
  <td><?= $r['created_at'] ?></td>
  <td><a href="/admin/rmas/<?= (int)$r['id'] ?>">View</a></td>
</tr>
<?php endforeach; ?>
</table>

