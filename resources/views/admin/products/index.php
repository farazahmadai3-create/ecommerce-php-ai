<?php $this->layout('layouts/admin', ['title'=>'Products']) ?>

<h1>Products</h1>

<a href="/admin/products/create" style="padding:8px 14px; background:#000; color:#fff;">Add Product</a>

<table style="width:100%; margin-top:20px; border-collapse:collapse;">
<tr style="background:#eee;">
    <th style="padding:10px;">ID</th>
    <th style="padding:10px;">Name</th>
    <th style="padding:10px;">Category</th>
    <th style="padding:10px;">Price</th>
    <th style="padding:10px;">Thumbnail</th>
</tr>

<?php foreach ($products as $p): ?>
<tr style="border-bottom:1px solid #ccc;">
    <td style="padding:10px;"><?= $p['id'] ?></td>
    <td style="padding:10px;"><?= $p['name'] ?></td>
    <td style="padding:10px;"><?= $p['category_name'] ?></td>
    <td style="padding:10px;">₹<?= number_format($p['price']) ?></td>
    <td style="padding:10px;">
        <?php if ($p['thumbnail']): ?>
        <img src="/uploads/<?= $p['thumbnail'] ?>" style="width:60px; height:60px; object-fit:cover;">
        <?php endif; ?>
    </td>
    <th style="padding:10px;">Stock</th>
...
<td style="padding:10px;"><?= (int)$p['stock'] ?></td>

</tr>
<?php endforeach; ?>
</table>
<?php $this->layout('layouts/admin', ['title'=>'Products']) ?>

<h1>Products</h1>

<div style="display:flex; gap:10px; margin-bottom:12px;">
  <a href="/admin/products/create" style="padding:8px 14px; background:#000; color:#fff;">Add Product</a>
  <a href="/admin/products/import" style="padding:8px 14px; background:#444; color:#fff;">Bulk Import (CSV)</a>
</div>

<table style="width:100%; margin-top:10px; border-collapse:collapse;">
<tr style="background:#eee;">
    <th style="padding:10px;">ID</th>
    <th style="padding:10px;">Name</th>
    <th style="padding:10px;">Category</th>
    <th style="padding:10px;">Price</th>
    <th style="padding:10px;">Stock</th>
    <th style="padding:10px;">Thumb</th>
    <th style="padding:10px;">Actions</th>
</tr>

<?php foreach ($products as $p): ?>
<tr style="border-bottom:1px solid #ccc;">
    <td style="padding:10px;"><?= $p['id'] ?></td>
    <td style="padding:10px;"><?= $p['name'] ?></td>
    <td style="padding:10px;"><?= $p['category_name'] ?></td>
    <td style="padding:10px;">₹<?= number_format($p['price']) ?></td>
    <td style="padding:10px;"><?= (int)$p['stock'] ?></td>
    <td style="padding:10px;">
        <?php if ($p['thumbnail']): ?>
        <img src="/uploads/<?= $p['thumbnail'] ?>" style="width:48px; height:48px; object-fit:cover;">
        <?php endif; ?>
    </td>
    <td style="padding:10px;">
        <a href="/admin/products/<?= (int)$p['id'] ?>/edit" style="margin-right:6px;">Edit</a>

        <form action="/admin/products/<?= (int)$p['id'] ?>/delete" method="post" style="display:inline;" onsubmit="return confirm('Delete product?')">
            <?= \App\Middlewares\CsrfGuard::field() ?>
            <button style="background:#c00; color:#fff; border:none; padding:6px 10px;">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>

