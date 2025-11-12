<?php $this->layout('layouts/admin', ['title' => 'Add Category']) ?>

<h1>Add Category</h1>

<form action="/admin/categories" method="post" style="max-width:400px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <label>Name</label>
    <input type="text" name="name" required style="width:100%; padding:8px; margin:8px 0;">

    <button style="padding:10px 16px; background:#000; color:#fff;">Create</button>
</form>
