 <?php $this->layout('layouts/master', ['title' => 'My Orders']) ?>

<h2>My Orders</h2>

<?php if (empty($orders)): ?>
    <p>No orders yet.</p>
<?php else: ?>
<table style="width:100%; border-collapse:collapse; margin-top:16px;">
    <tr style="background:#eee;">
        <th style="padding:10px; text-align:left;">Order #</th>
        <th style="padding:10px;">Status</th>
        <th style="padding:10px;">Total</th>
        <th style="padding:10px;">Date</th>
    </tr>
    <?php foreach ($orders as $o): ?>
    <tr style="border-bottom:1px solid #ddd;">
        <td style="padding:10px;"><?= (int)$o['id'] ?></td>
        <td style="text-align:center;"><?= htmlspecialchars($o['status']) ?></td>
        <td style="text-align:center;">₹<?= number_format($o['total_amount']) ?></td>
        <td style="text-align:center;"><?= htmlspecialchars($o['created_at']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

