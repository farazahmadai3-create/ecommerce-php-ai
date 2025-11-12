<?php $this->layout('layouts/admin',['title'=>'Support Inbox']) ?>

<h1>Support Tickets</h1>

<table style="width:100%; border-collapse:collapse;">
  <tr style="background:#eee;">
    <th>ID</th>
    <th>Email</th>
    <th>Subject</th>
    <th>Status</th>
    <th>Created</th>
    <th></th>
  </tr>

  <?php foreach($tickets as $t): ?>
    <tr style="border-bottom:1px solid #ddd;">
      <td><?= $t['id'] ?></td>
      <td><?= $this->e($t['email']) ?></td>
      <td><?= $this->e($t['subject']) ?></td>
      <td><?= ucfirst($t['status']) ?></td>
      <td><?= $t['created_at'] ?></td>
      <td><a href="/admin/support/<?= $t['id'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
</table>
