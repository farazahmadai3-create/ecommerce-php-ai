 <?php $this->layout('layouts/master', ['title' => 'Home']) ?>

<h2 style="margin-bottom:16px;">Latest Products</h2>

<div style="
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap:16px;
">
    <?php foreach ($products as $p): ?>
    <div style="background:#fff; padding:12px; border-radius:8px; border:1px solid #ddd;">
        
        <a href="/product/<?= $this->e($p['slug']) ?>" style="text-decoration:none; color:#000;">
            <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" 
                 style="width:100%; height:220px; object-fit:cover; border-radius:6px;" />

            <h3 style="font-size:18px; margin:8px 0;">
                <?= $this->e($p['name']) ?>
            </h3>

            <strong style="color:#333;">₹<?= number_format($p['price']) ?></strong>
        </a>
    </div>
    <?php endforeach; ?>
</div>

