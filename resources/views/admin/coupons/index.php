<?php $this->layout('layouts/admin',['title'=>'Coupons']) ?>

<h1>Coupons</h1>
<a href="/admin/coupons/create" style="padding:8px 12px; background:#000; color:#fff; border-radius:6px;">Create Coupon</a>

<table style="width:100%; margin-top:12px; border-collapse:collapse;">
  <tr style="background:#eee;">
    <th>Code</th><th>Type</th><th>Value</th><th>Min</th><th>Max Disc</th>
    <th>Usage Limit</th><th>Per User</th><th>Window</th><th>Active</th><th></th>
  </tr>
  <?php foreach ($rows as $r): ?>
  <tr style="border-bottom:1px solid #ddd;">
    <td><?= $this->e($r['code']) ?></td>
    <td><?= $this->e($r['type']) ?></td>
    <td><?= number_format($r['value'],2) ?></td>
    <td><?= number_format($r['min_subtotal'],2) ?></td>
    <td><?= $r['max_discount'] !== null ? number_format($r['max_discount'],2): '-' ?></td>
    <td><?= $r['usage_limit'] ?: '-' ?></td>
    <td><?= $r['per_user_limit'] ?: '-' ?></td>
    <td><?= ($r['starts_at'] ?: '-') . ' → ' . ($r['ends_at'] ?: '-') ?></td>
    <td><?= $r['active'] ? 'Yes' : 'No' ?></td>
    <td>
      <a href="/admin/coupons/<?= (int)$r['id'] ?>/edit">Edit</a>
      <form action="/admin/coupons/<?= (int)$r['id'] ?>/del" method="post" style="display:inline;" onsubmit="return confirm('Delete coupon?')">
        <?= \App\Middlewares\CsrfGuard::field() ?>
        <button style="background:#c00; color:#fff; border:none; padding:6px 8px;">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
