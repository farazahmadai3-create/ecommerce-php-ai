<?php $this->layout('layouts/admin',['title'=>'Edit Role']) ?>

<h1>Edit Role: <?= $this->e($role['name']) ?></h1>

<form method="post">
  <?= \App\Middlewares\CsrfGuard::field() ?>

  <h3>Permissions</h3>

  <?php foreach ($perms as $p): ?>
    <label style="display:block; margin:4px 0;">
      <input type="checkbox" name="perms[]" value="<?= $p['id'] ?>"
        <?= in_array($p['id'], $existing)?'checked':'' ?>>
      <?= $this->e($p['name']) ?>
    </label>
  <?php endforeach; ?>

  <button style="margin-top:14px; padding:10px 16px; background:#000; color:#fff;">Save</button>
</form>
