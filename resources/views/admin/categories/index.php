<?php $this->layout('layouts/admin', ['title' => 'Categories']) ?>

<h1>Categories</h1>

<a href="/admin/categories/create" style="padding:8px 14px; background:#000; color:#fff;">Add Category</a>

<table style="width:100%; margin-top:20px; border-collapse:collapse;">
<tr style="background:#eee;">
    <th style="padding:10px;">ID</th>
    <th style="padding:10px;">Name</th>
    <th style="padding:10px;">Slug</th>
    <th style="padding:10px;">Action</th>
</tr>

<?php foreach ($categories as $c): ?>
<tr style="border-bottom:1px solid #ccc;">
    <td style="padding:10px;"><?= $c['id'] ?></td>
    <td style="padding:10px;"><?= $c['name'] ?></td>
    <td style="padding:10px;"><?= $c['slug'] ?></td>
    <td style="padding:10px;">
        <form method="post" action="/admin/categories/delete" onsubmit="return confirm('Delete?')">
            <?= \App\Middlewares\CsrfGuard::field() ?>
            <input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button style="background:#d00; color:#fff;">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>
