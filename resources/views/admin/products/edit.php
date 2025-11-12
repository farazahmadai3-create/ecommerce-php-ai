<?php $this->layout('layouts/admin', ['title'=>'Edit Product']) ?>

<h1>Edit Product</h1>

<form action="/admin/products/<?= (int)$product['id'] ?>/update" method="post" enctype="multipart/form-data" style="max-width:700px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>

    <label>Name</label>
    <input type="text" name="name" required value="<?= $this->e($product['name']) ?>" style="width:100%; padding:8px; margin:8px 0;">

    <label>Price</label>
    <input type="number" name="price" required step="0.01" value="<?= $this->e($product['price']) ?>" style="width:100%; padding:8px; margin:8px 0;">

    <label>Stock</label>
    <input type="number" name="stock" min="0" required value="<?= (int)$product['stock'] ?>" style="width:100%; padding:8px; margin:8px 0;">

    <label>Category</label>
    <select name="category_id" style="width:100%; padding:8px; margin:8px 0;">
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ((int)$product['category_id'] === (int)$c['id'])?'selected':'' ?>>
                <?= $this->e($c['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Description</label>
    <textarea name="description" style="width:100%; padding:8px; height:140px; margin:8px 0;"><?= $this->e($product['description']) ?></textarea>

    <div style="margin:8px 0;">
        <label>Current Thumbnail</label><br>
        <?php if ($product['thumbnail']): ?>
            <img src="/uploads/<?= $this->e($product['thumbnail']) ?>" style="width:120px; height:120px; object-fit:cover; border:1px solid #ddd; border-radius:6px;">
        <?php else: ?>
            <em>No thumbnail</em>
        <?php endif; ?>
    </div>

    <label>Replace Thumbnail (optional)</label>
    <input type="file" name="thumbnail" accept="image/*">

    <div style="margin-top:12px;">
        <button style="padding:10px 16px; background:#000; color:#fff;">Update</button>
        <a href="/admin/products" style="margin-left:8px;">Cancel</a>
    </div>
</form>
