<?php $this->layout('layouts/master', ['title'=>'Compare Products']) ?>

<h1>Compare Products</h1>

<?php if (empty($items)): ?>
  <p>No products in compare. Add from product card.</p>
<?php else: ?>
  <div style="margin-bottom:10px;">
    <form action="/compare/clear" method="post" style="display:inline;">
      <?= \App\Middlewares\CsrfGuard::field() ?>
      <button style="padding:6px 10px; border:1px solid #ccc; border-radius:6px;">Clear All</button>
    </form>
  </div>

  <!-- Header cards -->
  <div style="display:grid; grid-template-columns:240px repeat(<?= count($items) ?>, 1fr); gap:8px; align-items:stretch;">
    <div></div>
    <?php foreach ($items as $p): ?>
      <div style="border:1px solid #eee; border-radius:8px; padding:10px; text-align:center;">
        <a href="/product/<?= $this->e($p['slug']) ?>">
          <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" style="height:140px; object-fit:cover; border-radius:6px;">
        </a>
        <div style="margin-top:8px; font-weight:600;"><?= $this->e($p['name']) ?></div>
        <div style="margin-top:4px;"><?= $price->display($p['price']) ?></div>
        <form action="/compare/remove" method="post" style="margin-top:8px;">
          <?= \App\Middlewares\CsrfGuard::field() ?>
          <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <button style="background:none; border:none; color:#c00; text-decoration:underline;">Remove</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Specs matrix -->
  <?php foreach ($matrix as $section): ?>
    <h3 style="margin:18px 0 8px;"><?= $this->e($section['group']) ?></h3>
    <table style="width:100%; border-collapse:collapse; margin-bottom:14px;">
      <?php foreach ($section['rows'] as $row): ?>
        <tr style="border-top:1px solid #eee; <?= $row['diff'] ? 'background:#fffdf5;' : '' ?>">
          <th style="text-align:left; padding:10px; width:240px; background:#fafafa;"><?= $this->e($row['key']) ?></th>
          <?php foreach ($row['values'] as $val): ?>
            <td style="padding:10px;"><?= nl2br($this->e($val)) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endforeach; ?>
<?php endif; ?>
