<?php $this->layout('layouts/admin',['title'=>$row?'Edit Coupon':'Create Coupon']) ?>
<h1><?= $row?'Edit':'Create' ?> Coupon</h1>

<form method="post" style="max-width:720px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <label>Code *</label>
  <input name="code" required value="<?= $this->e($row['code'] ?? '') ?>" style="width:100%;padding:8px;margin:6px 0; text-transform:uppercase;">

  <label>Type *</label>
  <select name="type" style="width:100%;padding:8px;margin:6px 0;">
    <option value="percent" <?= ($row['type']??'')==='percent'?'selected':'' ?>>Percent</option>
    <option value="fixed"   <?= ($row['type']??'')==='fixed'?'selected':'' ?>>Fixed</option>
  </select>

  <label>Value *</label>
  <input type="number" step="0.01" name="value" required value="<?= $this->e($row['value'] ?? '') ?>" style="width:100%;padding:8px;margin:6px 0;">

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
    <div>
      <label>Min Subtotal</label>
      <input type="number" step="0.01" name="min_subtotal" value="<?= $this->e($row['min_subtotal'] ?? '0') ?>" style="width:100%;padding:8px;margin:6px 0;">
    </div>
    <div>
      <label>Max Discount (cap, for percent)</label>
      <input type="number" step="0.01" name="max_discount" value="<?= $this->e($row['max_discount'] ?? '') ?>" style="width:100%;padding:8px;margin:6px 0;">
    </div>
  </div>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
    <div>
      <label>Usage Limit (global)</label>
      <input type="number" name="usage_limit" value="<?= $this->e($row['usage_limit'] ?? '') ?>" style="width:100%;padding:8px;margin:6px 0;">
    </div>
    <div>
      <label>Per User Limit</label>
      <input type="number" name="per_user_limit" value="<?= $this->e($row['per_user_limit'] ?? '') ?>" style="width:100%;padding:8px;margin:6px 0;">
    </div>
  </div>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
    <div>
      <label>Starts At</label>
      <input type="datetime-local" name="starts_at" value="<?= $row && $row['starts_at'] ? date('Y-m-d\TH:i', strtotime($row['starts_at'])) : '' ?>" style="width:100%;padding:8px;margin:6px 0;">
    </div>
    <div>
      <label>Ends At</label>
      <input type="datetime-local" name="ends_at" value="<?= $row && $row['ends_at'] ? date('Y-m-d\TH:i', strtotime($row['ends_at'])) : '' ?>" style="width:100%;padding:8px;margin:6px 0;">
    </div>
  </div>

  <label>
    <input type="checkbox" name="active" value="1" <?= !isset($row['active']) || $row['active'] ? 'checked':'' ?>> Active
  </label>

  <div style="margin-top:12px;">
    <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">
      <?= $row?'Update':'Create' ?>
    </button>
    <a href="/admin/coupons" style="margin-left:8px;">Cancel</a>
  </div>
</form>
