<?php $this->layout('layouts/admin', ['title'=>'Specs — '.$product['name']]) ?>

<h1>Specs — <?= $this->e($product['name']) ?></h1>

<form method="post" action="/admin/products/<?= (int)$product['id'] ?>/specs/save">
  <?= \App\Middlewares\CsrfGuard::field() ?>

  <table style="width:100%; border-collapse:collapse;">
    <tr style="background:#eee;">
      <th style="padding:8px;">Group</th>
      <th style="padding:8px;">Key</th>
      <th style="padding:8px;">Value</th>
      <th style="padding:8px; width:90px;">Sort</th>
      <th style="padding:8px; width:60px;">Del</th>
    </tr>

    <?php foreach ($rows as $r): ?>
      <tr style="border-bottom:1px solid #ddd;">
        <td><input name="group_name[]" value="<?= $this->e($r['group_name']) ?>" style="width:100%; padding:6px;"></td>
        <td><input name="spec_key[]" value="<?= $this->e($r['spec_key']) ?>" style="width:100%; padding:6px;"></td>
        <td><input name="spec_value[]" value="<?= $this->e($r['spec_value']) ?>" style="width:100%; padding:6px;"></td>
        <td><input name="sort_order[]" type="number" value="<?= (int)$r['sort_order'] ?>" style="width:100%; padding:6px;"></td>
        <td style="text-align:center;">
          <input type="checkbox" name="delete[]" value="<?= (int)$r['id'] ?>">
        </td>
        <input type="hidden" name="row_id[]" value="<?= (int)$r['id'] ?>">
      </tr>
    <?php endforeach; ?>

    <!-- 5 new blank rows -->
    <?php for ($i=0;$i<5;$i++): ?>
      <tr style="border-bottom:1px solid #f0f0f0;">
        <td><input name="group_name[]" placeholder="Group" style="width:100%; padding:6px;"></td>
        <td><input name="spec_key[]" placeholder="Spec key" style="width:100%; padding:6px;"></td>
        <td><input name="spec_value[]" placeholder="Spec value" style="width:100%; padding:6px;"></td>
        <td><input name="sort_order[]" type="number" value="0" style="width:100%; padding:6px;"></td>
        <td style="text-align:center;">—</td>
        <input type="hidden" name="row_id[]" value="">
      </tr>
    <?php endfor; ?>
  </table>

  <div style="margin-top:12px;">
    <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">Save Specs</button>
    <a href="/admin/products/<?= (int)$product['id'] ?>/edit" style="margin-left:8px;">Back</a>
  </div>
</form>
