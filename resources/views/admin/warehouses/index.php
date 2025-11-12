<?php $this->layout('layouts/admin',['title'=>'Warehouses']) ?>
<h1>Warehouses</h1>
<a href="/admin/warehouses/create">+ New</a>
<table style="width:100%;border-collapse:collapse;margin-top:10px;">
<tr style="background:#eee;"><th>Code</th><th>Name</th><th>Country</th><th>State</th><th>Active</th><th></th></tr>
<?php foreach($rows as $r): ?>
<tr style="border-bottom:1px solid #ddd;">
  <td><?= $this->e($r['code']) ?></td>
  <td><?= $this->e($r['name']) ?></td>
  <td><?= $this->e($r['country']) ?></td>
  <td><?= $this->e($r['state']) ?></td>
  <td><?= $r['is_active']?'Yes':'No' ?></td>
  <td><a href="/admin/warehouses/<?= (int)$r['id'] ?>/edit">Edit</a></td>
</tr>
<?php endforeach; ?>
</table>
