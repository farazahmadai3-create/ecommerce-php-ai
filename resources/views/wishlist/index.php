<?php $this->layout('layouts/main', ['title'=>'My Wishlist']) ?>

<h1>My Wishlist (<?= $count ?>)</h1>

<?php if ($count === 0): ?>
  <p>Your wishlist is empty.</p>
<?php else: ?>
  <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px,1fr)); gap:16px;">
    <?php foreach ($items as $p): ?>
      <div style="border:1px solid #eee; border-radius:8px; padding:10px;">

        <a href="/product/<?= $this->e($p['slug']) ?>">
          <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" 
               style="width:100%; border-radius:6px;">
        </a>

        <h3 style="margin:8px 0 4px; font-size:16px;">
          <a href="/product/<?= $this->e($p['slug']) ?>" style="color:#000;">
            <?= $this->e($p['name']) ?>
          </a>
        </h3>

        <p style="margin:4px 0; font-weight:bold;">₹<?= number_format($p['price'],2) ?></p>

        <form action="/wishlist/remove" method="post" style="display:inline;">
          <?= \App\Middlewares\CsrfGuard::field() ?>
          <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
          <button style="background:none; border:none; color:#c00; text-decoration:underline;">
            Remove
          </button>
        </form>

        <?php if ($p['stock'] > 0): ?>
          <form action="/wishlist/move-to-cart" method="post" style="margin-top:6px;">
            <?= \App\Middlewares\CsrfGuard::field() ?>
            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
            <button style="padding:8px 12px; background:#000; color:#fff; border:none; border-radius:6px;">
              Add to Cart
            </button>
          </form>
        <?php else: ?>
          <p style="color:#c00;">Out of stock</p>
        <?php endif; ?>

      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
