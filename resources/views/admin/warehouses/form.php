<?php $this->layout('layouts/admin',['title'=>$row?'Edit Warehouse':'New Warehouse']) ?>
<h1><?= $row?'Edit':'New' ?> Warehouse</h1>
<form method="post">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <label>Code *</label><input name="code" required value="<?= $this->e($row['code'] ?? '') ?>">
  <label>Name *</label><input name="name" required value="<?= $this->e($row['name'] ?? '') ?>">
  <label>Country</label><input name="country" value="<?= $this->e($row['country'] ?? 'IN') ?>">
  <label>State</label><input name="state" value="<?= $this->e($row['state'] ?? '') ?>">
  <label>City</label><input name="city" value="<?= $this->e($row['city'] ?? '') ?>">
  <label>Address</label><input name="address" value="<?= $this->e($row['address'] ?? '') ?>">
  <label><input type="checkbox" name="is_active" value="1" <?= !isset($row['is_active']) || $row['is_active']?'checked':'' ?>> Active</label>
  <button>Save</button>
</form>
