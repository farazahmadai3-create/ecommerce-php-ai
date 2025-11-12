<?php $this->layout('layouts/master',['title'=> $q ? "Search: ".$q : "Search"]) ?>

<h1>Search</h1>

<form action="/search" method="get" id="searchForm" style="display:grid; grid-template-columns:1fr 200px 140px 140px 160px; gap:8px; align-items:end;">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <div style="position:relative;">
    <label>Query</label>
    <input type="text" id="q" name="q" value="<?= $this->e($q) ?>" autocomplete="off"
           style="width:100%; padding:10px;">
    <div id="sug" style="position:absolute; left:0; right:0; top:62px; background:#fff; border:1px solid #ddd; border-radius:6px; display:none; z-index:10;"></div>
  </div>

  <div>
    <label>Category</label>
    <select name="cat" style="width:100%; padding:10px;">
      <option value="0">All</option>
      <?php foreach (($categories ?? []) as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= ($opt['cat']??0)==$c['id']?'selected':'' ?>><?= $this->e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label>Min Price</label>
    <input type="number" name="min" value="<?= $this->e($opt['min'] ?? '') ?>" style="width:100%; padding:10px;">
  </div>

  <div>
    <label>Max Price</label>
    <input type="number" name="max" value="<?= $this->e($opt['max'] ?? '') ?>" style="width:100%; padding:10px;">
  </div>

  <div>
    <label>Sort</label>
    <select name="sort" style="width:100%; padding:10px;">
      <?php foreach (['best'=>'Best match','new'=>'Newest','price_asc'=>'Price ↑','price_desc'=>'Price ↓','rating'=>'Rating'] as $k=>$v): ?>
        <option value="<?= $k ?>" <?= ($opt['sort']??'best')===$k?'selected':'' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <label style="margin-top:6px;">
    <input type="checkbox" name="in_stock" value="1" <?= !empty($opt['in_stock'])?'checked':'' ?>> In stock only
  </label>

  <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">Search</button>
</form>

<p style="margin-top:10px; color:#666;"><?= (int)$total ?> results</p>

<div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:14px;">
  <?php foreach ($rows as $p): ?>
    <a href="/product/<?= $this->e($p['slug']) ?>" style="text-decoration:none;color:#000;border:1px solid #eee;border-radius:8px;padding:10px;display:block;">
      <img src="/uploads/<?= $this->e($p['thumbnail']) ?>" style="width:100%;height:160px;object-fit:cover;border-radius:6px;">
      <div style="margin-top:8px;"><?= $this->e($p['name']) ?></div>
      <strong><?= $price->display($p['price']) ?></strong>
      <?php if (!empty($p['avg_rating'])): ?>
        <div style="font-size:12px;color:#666;">★ <?= number_format($p['avg_rating'],1) ?> (<?= (int)$p['reviews_count'] ?>)</div>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($pages>1): ?>
<nav style="margin:16px 0;">
  <?php for ($i=1; $i<=$pages; $i++): $qParams=$_GET; $qParams['page']=$i; ?>
    <a href="/search?<?= http_build_query($qParams) ?>"
       style="display:inline-block;padding:6px 10px;border:1px solid #ccc;border-radius:6px;margin-right:6px;<?= $i==$page?'background:#000;color:#fff;':'' ?>">
       <?= $i ?>
    </a>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<script>
// naive debounce
let t; const qEl=document.getElementById('q'), sug=document.getElementById('sug');
qEl.addEventListener('input', () => {
  clearTimeout(t);
  const v=qEl.value.trim();
  if (!v) { sug.style.display='none'; sug.innerHTML=''; return; }
  t=setTimeout(async ()=>{
    const r=await fetch('/search/suggest?q='+encodeURIComponent(v));
    const data=await r.json();
    if (!data.suggestions || data.suggestions.length===0) {sug.style.display='none'; sug.innerHTML=''; return;}
    sug.innerHTML = data.suggestions.map(s=>`<div class="sitem" style="padding:8px 10px; cursor:pointer;">${s}</div>`).join('');
    sug.style.display='block';
    [...sug.querySelectorAll('.sitem')].forEach(el=>{
      el.onclick = ()=>{ qEl.value = el.textContent; document.getElementById('searchForm').submit(); }
    });
  }, 150);
});
document.addEventListener('click', (e)=>{ if (!sug.contains(e.target) && e.target!==qEl){ sug.style.display='none'; }});
</script>
