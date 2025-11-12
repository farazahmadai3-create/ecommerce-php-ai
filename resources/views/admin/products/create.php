<?php $this->layout('layouts/admin', ['title'=>'Add Product']) ?>

<h1>Add Product</h1>

<form action="/admin/products" method="post" enctype="multipart/form-data" style="max-width:600px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>

    <label>Name</label>
    <input type="text" name="name" required style="width:100%; padding:8px; margin:8px 0;">

    <label>Price</label>
    <input type="number" name="price" required step="0.01" style="width:100%; padding:8px; margin:8px 0;">
    <label>Stock</label>
    <input type="number" name="stock" min="0" value="0" required
       style="width:100%; padding:8px; margin:8px 0;">


    <label>Category</label>
    <select name="category_id" style="width:100%; padding:8px; margin:8px 0;">
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
        <?php endforeach; ?>
    </select>

    <label>Description</label>
    <textarea name="description" style="width:100%; padding:8px; height:120px; margin:8px 0;"></textarea>

    <label>Thumbnail</label>
    <input type="file" name="thumbnail" accept="image/*" required>

    <button style="padding:10px 16px; background:#000; color:#fff; margin-top:12px;">
        Create Product
    </button>
</form>
