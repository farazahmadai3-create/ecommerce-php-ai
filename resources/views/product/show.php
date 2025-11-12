 <?php 

$this->layout('layouts/master', [
    'title' => $product['name'],
    'meta'  => [
        'title' => $product['name'],
        'desc'  => substr(strip_tags($product['description']), 0, 160),
        'img'   => $_ENV['APP_URL'].'/uploads/'.$product['thumbnail'],
        'canonical' => $_ENV['APP_URL'].'/product/'.$product['slug']
    ]
]);
 ?>
<form action="/wishlist/add" method="post" style="display:inline;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
  <button style="padding:8px 14px; border:1px solid #000; background:#fff; border-radius:6px;">
    ❤️ Add to Wishlist
  </button>
</form>

<div style="display:flex; gap:24px;">

    <!-- Product Image -->
    <div style="flex:1;">
        <img src="/uploads/<?= $this->e($product['thumbnail']) ?>"
             style="width:100%; border-radius:12px; border:1px solid #ddd;" />
    </div>

    <!-- Product Info -->
    <div style="flex:1;">
        <h1><?= $this->e($product['name']) ?></h1>

        <p>₹<?= number_format($product['price']) ?></p>
        <hr style="margin:16px 0;">
<h3>Price drop alert</h3>

<?php if (!empty($_GET['ok'])): ?>
  <p style="color:#090;">Alert set! We’ll email you when the price drops.</p>
<?php elseif (!empty($_GET['err']) && $_GET['err']==='email'): ?>
  <p style="color:#b00;">Please enter a valid email.</p>
<?php endif; ?>

<form action="/alerts/subscribe" method="post" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px; align-items:end; max-width:640px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

  <div>
    <label>Alert me at price (<?= $this->e($priceService->code()) ?>)</label>

    <input type="number" step="0.01" name="target_price" placeholder="e.g. 999.00" style="width:100%; padding:8px;">
    <small style="color:#666;">(Optional) Enter your desired price.</small>
  </div>

  <div>
    <label>Or when price drops by (%)</label>
    <input type="number" step="0.01" name="percent_drop" placeholder="e.g. 10" style="width:100%; padding:8px;">
    <small style="color:#666;">(Optional) Leave both blank for any drop.</small>
  </div>

  <?php if (empty($_SESSION['auth'])): ?>
  <div>
    <label>Email</label>
    <input type="email" name="email" required placeholder="you@example.com" style="width:100%; padding:8px;">
  </div>
  <?php endif; ?>

  <div>
    <label>&nbsp;</label>
    <button style="width:100%; padding:10px 12px; background:#000; color:#fff; border:none; border-radius:6px;">
      Set Alert
    </button>
  </div>
</form>


        <form action="/cart/add" method="post" style="margin-top:16px;">
            <?= \App\Middlewares\CsrfGuard::field() ?>
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <button style="padding:12px 26px; background:#000; color:#fff; border:0; border-radius:6px;">
                Add to Cart
            </button>
        </form>

        <h3 style="margin-top:32px;">Description</h3>
        <p><?= nl2br($this->e($product['description'])) ?></p>
    </div>

</div>
<hr style="margin:20px 0;">

<h3>Rating: <?= number_format((float)($product['avg_rating'] ?? 0), 1) ?> / 5 (<?= (int)($product['reviews_count'] ?? 0) ?> reviews)</h3>
<!-- List reviews -->
<?php if (empty($reviews)): ?>
  <p>No reviews yet.</p>
<?php else: ?>
  <?php foreach ($reviews as $rv): ?>
    <div style="border-top:1px solid #eee; padding:10px 0;">
      <strong><?= $this->e($rv['reviewer'] ?? 'Anonymous') ?></strong>
      <span style="margin-left:8px;">★ <?= (int)$rv['rating'] ?>/5</span><br>
      <small><?= $this->e($rv['created_at']) ?></small>
      <?php if (!empty($rv['body'])): ?>
        <p style="margin:6px 0;"><?= nl2br($this->e($rv['body'])) ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if ($rpages > 1): ?>
    <nav style="margin-top:10px;">
      <?php for ($rp=1; $rp <= $rpages; $rp++): 
        $q = $_GET; $q['rpage']=$rp; $qs=http_build_query($q); ?>
        <a href="?<?= $qs ?>"
           style="display:inline-block; padding:6px 10px; border:1px solid #ccc; border-radius:4px; margin-right:6px; <?= $rp==$page?'background:#000;color:#fff;':'' ?>">
          <?= $rp ?>
        </a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<!-- Review form -->
<h3 style="margin-top:18px;">Write a review</h3>
<?php if (!empty($_GET['ok'])): ?>
  <p style="color:#090;">Thanks! Your review will be visible after approval.</p>
<?php elseif (!empty($_GET['err']) && $_GET['err']==='dup'): ?>
  <p style="color:#b00;">You have already reviewed this product.</p>
<?php endif; ?>

<form action="/product/<?= $this->e($product['slug']) ?>/reviews" method="post" style="max-width:520px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <label>Rating *</label>
  <select name="rating" required style="display:block; padding:8px; margin:6px 0 12px;">
    <option value="">Select…</option>
    <?php for ($i=5;$i>=1;$i--): ?>
      <option value="<?= $i ?>"><?= $i ?> ★</option>
    <?php endfor; ?>
  </select>

  <label>Review</label>
  <textarea name="body" placeholder="Share your experience…" style="width:100%; height:120px; padding:8px; margin-bottom:12px;"></textarea>

  <?php if (empty($_SESSION['auth'])): ?>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
      <div>
        <label>Your Name (optional)</label>
        <input name="name" style="width:100%; padding:8px;">
      </div>
      <div>
        <label>Email (optional)</label>
        <input type="email" name="email" style="width:100%; padding:8px;">
      </div>
    </div>
  <?php endif; ?>

  <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">Submit Review</button>
</form>

<?php
$stock = (int)$product['stock']; // ensure controller SELECT me stock aa raha ho
?>
<?php if ($stock <= 0): ?>
  <div style="color:#b00; font-weight:600; margin:8px 0;">Out of stock</div>
<?php elseif ($stock <= 3): ?>
  <div style="color:#a60; font-weight:600; margin:8px 0;">Only <?= $stock ?> left</div>
<?php endif; ?>

<form action="/cart/add" method="post" style="margin-top:16px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
    <input type="number" name="qty" value="1" min="1" max="<?= max(1,$stock) ?>"
           style="width:80px; padding:6px; margin-right:10px;">
    <button <?= $stock<=0?'disabled':'' ?>
      style="padding:12px 26px; background:#000; color:#fff; border:0; border-radius:6px; <?= $stock<=0?'opacity:.5; cursor:not-allowed;':'' ?>">
        Add to Cart
    </button>
</form>

<?php if (!empty($alsoViewed)): ?>
<hr style="margin:24px 0;">
<h3>People also viewed</h3>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;">
  <?php foreach ($alsoViewed as $p): ?>
    <a href="/product/<?= $this->e($p['slug']) ?>" style="text-decoration:none;color:#000;border:1px solid #eee;border-radius:8px;padding:10px;display:block;">
      <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" style="width:100%;height:160px;object-fit:cover;border-radius:6px;">
      <div style="margin-top:8px;"><?= $this->e($p['name']) ?></div>
      <strong>₹<?= number_format($p['price']) ?></strong>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($recently)): ?>
<hr style="margin:24px 0;">
<h3>Recently viewed</h3>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;">
  <?php foreach ($recently as $p): ?>
    <a href="/product/<?= $this->e($p['slug']) ?>" style="text-decoration:none;color:#000;border:1px solid #eee;border-radius:8px;padding:10px;display:block;">
      <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" style="width:100%;height:160px;object-fit:cover;border-radius:6px;">
      <div style="margin-top:8px;"><?= $this->e($p['name']) ?></div>
      <strong>₹<?= number_format($p['price']) ?></strong>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php $qa = $qa ?? []; ?>

<h2 id="qa" style="margin-top:40px;">Questions & Answers</h2>

<!-- Ask a question -->
<form action="/product/questions/add" method="post" style="margin-bottom:20px;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
  <?php if(empty($_SESSION['auth'])): ?>
    <input type="text" name="guest_name" placeholder="Your name" required style="padding:8px;">
  <?php endif; ?>
  <textarea name="question" placeholder="Ask a question..." required style="padding:8px;width:100%;height:80px;"></textarea>
  <button style="padding:8px 14px;">Submit Question</button>
</form>

<?php foreach($qa as $q): ?>
  <div style="border:1px solid #eee;padding:12px;border-radius:8px;margin-bottom:12px;">
    <strong>Q:</strong> <?= nl2br($this->e($q['question'])) ?><br>
    <small>Helpful: <?= (int)$q['helpful'] ?></small>
    <button onclick="voteQA('q',<?= $q['id'] ?>)">Helpful</button>

    <?php foreach($q['answers'] as $a): ?>
      <div style="margin-left:20px;margin-top:6px;">
        <strong>A:</strong> <?= nl2br($this->e($a['answer'])) ?><br>
        <small>Helpful: <?= (int)$a['helpful'] ?></small>
        <button onclick="voteQA('a',<?= $a['id'] ?>)">Helpful</button>
      </div>
    <?php endforeach; ?>

    <!-- Add answer -->
    <form action="/product/answers/add" method="post" style="margin-top:10px;">
      <?= \App\Middlewares\CsrfGuard::field() ?>
      <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
      <?php if(empty($_SESSION['auth'])): ?>
        <input type="text" name="guest_name" placeholder="Your name" required style="padding:8px;">
      <?php endif; ?>
      <textarea name="answer" placeholder="Write an answer..." required style="padding:6px;width:100%;height:60px;"></textarea>
      <button>Submit Answer</button>
    </form>

  </div>
<?php endforeach; ?>

<script>
async function voteQA(type,id){
  let f=new FormData();
  f.append('type',type);
  f.append('id',id);
  let r=await fetch('/product/qna/vote',{method:'POST',body:f});
  let j=await r.json();
  if(j.success){ location.reload(); } else { alert("Already voted"); }
}
</script>

