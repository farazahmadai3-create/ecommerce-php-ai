<?php 
$pgTitle = $search ? "Search: $search" : "Products";
$this->layout('layouts/master', [
    'title' => $pgTitle,
    'meta'  => [
        'title' => $pgTitle,
        'desc'  => 'Browse products across categories.',
        'canonical' => $_ENV['APP_URL'] . $_SERVER['REQUEST_URI']
    ]
]);
?>

<h2 style="margin-bottom:16px;">All Products</h2>

<!-- Filters -->
<form method="get" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  
  <input type="text" name="search" placeholder="Search products…" 
         value="<?= $this->e($search) ?>"
         style="padding:8px 14px; width:220px; border:1px solid #ccc; border-radius:6px;">

  <select name="cat" style="padding:8px 10px; border:1px solid #ccc; border-radius:6px;">
      <option value="0">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= ((int)$cat === (int)$c['id'])?'selected':'' ?>>
          <?= $this->e($c['name']) ?>
        </option>
      <?php endforeach; ?>
  </select>

  <input type="number" name="min" step="0.01" value="<?= $this->e($min) ?>" placeholder="Min"
         style="padding:8px 14px; width:120px; border:1px solid #ccc; border-radius:6px;">

  <input type="number" name="max" step="0.01" value="<?= $this->e($max) ?>" placeholder="Max"
         style="padding:8px 14px; width:120px; border:1px solid #ccc; border-radius:6px;">

  <select name="sort" style="padding:8px 10px; border:1px solid #ccc; border-radius:6px;">
      <option value="new"        <?= $sort==='new'?'selected':'' ?>>Newest</option>
      <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price: Low → High</option>
      <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High → Low</option>
      <?php if (!empty($search)): ?>
        <option value="relevance" <?= $sort==='relevance'?'selected':'' ?>>Relevance</option>
      <?php endif; ?>
  </select>

  <button style="padding:10px 16px; border-radius:6px; background:#000; color:#fff; border:none;">
    Apply
  </button>

</form>

<!-- Product Grid -->
<div style="
  display:grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap:16px;
">
  <?php foreach ($products as $p): ?>
  
  <div style="background:#fff; padding:12px; border-radius:8px; border:1px solid #ddd;">

    <a href="/product/<?= $this->e($p['slug']) ?>" style="text-decoration:none; color:#000;">
        <img src="/uploads/<?= $this->e($p['thumbnail']) ?>"
             style="width:100%; height:220px; object-fit:cover; border-radius:6px;">
    </a>

    <h3 style="font-size:18px; margin:8px 0;"><?= $this->e($p['name']) ?></h3>
    <strong style="color:#333;">₹<?= number_format($p['price']) ?></strong>

    <!-- ✅ Safe Stock Check -->
    <?php if (isset($p['stock'])): ?>
        <?php if ((int)$p['stock'] <= 0): ?>
            <div style="color:#b00; font-weight:600;">Out of stock</div>
        <?php elseif ((int)$p['stock'] <= 3): ?>
            <div style="color:#a60; font-weight:600;">Only <?= (int)$p['stock'] ?> left</div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Relevance shown only in search -->
    <?php if (isset($p['relevance'])): ?>
        <div style="font-size:12px; color:#777; margin-top:6px;">
           Relevance: <?= number_format((float)$p['relevance'], 2) ?>
        </div>
    <?php endif; ?>

  </div>

  <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav style="margin-top:20px;">
    <?php for ($i=1; $i <= $pages; $i++): ?>
      <?php 
        $q = http_build_query([
            'page'=>$i, 'search'=>$search, 'cat'=>$cat, 'min'=>$min, 'max'=>$max, 'sort'=>$sort
        ]);
      ?>
      <a href="/products?<?= $q ?>"
         style="padding:6px 10px; border-radius:4px; border:1px solid #ccc; margin-right:6px; <?= $i==$page?'background:#000;color:#fff;':'' ?>">
         <?= $i ?>
      </a>
    <?php endfor; ?>
</nav>
<?php endif; ?>
