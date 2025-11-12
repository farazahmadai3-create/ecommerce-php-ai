<?php $this->layout('layouts/admin',['title'=>'Roles']) ?>

<h1>Roles</h1>

<table style="width:100%;border-collapse:collapse;">
  <tr><th>ID</th><th>Name</th><th>Action</th></tr>
  <?php foreach ($roles as $r): ?>
    <tr>
      <td><?= $r['id'] ?></td>
      <td><?= $this->e($r['name']) ?></td>
      <td><a href="/admin/roles/<?= $r['id'] ?>">Edit Permissions</a></td>
    </tr>
  <?php endforeach; ?>
</table>
