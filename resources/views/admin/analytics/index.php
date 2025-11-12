<?php $this->layout('layouts/admin', ['title'=>'Analytics']) ?>

<h1>Analytics (last <?= (int)$days ?> days)</h1>

<h3>Top Viewed Products</h3>
<table style="width:100%;border-collapse:collapse;">
  <tr style="background:#eee;">
    <th>Product</th><th>Views</th><th></th>
  </tr>
  <?php foreach ($top as $p): ?>
  <tr style="border-bottom:1px solid #ddd;">
    <td>
      <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:4px;vertical-align:middle;">
      <a href="/product/<?= $this->e($p['slug']) ?>" target="_blank" style="margin-left:8px;"><?= $this->e($p['name']) ?></a>
    </td>
    <td><?= (int)$p['views'] ?></td>
    <td><a href="/admin/products/<?= (int)$p['id'] ?>/edit">Edit</a></td>
  </tr>
  <?php endforeach; ?>
</table>

<h3 style="margin-top:18px;">Views per day</h3>
<ul>
  <?php foreach ($chart as $row): ?>
    <li><?= $this->e($row['d']) ?> — <?= (int)$row['c'] ?></li>
  <?php endforeach; ?>
</ul>
