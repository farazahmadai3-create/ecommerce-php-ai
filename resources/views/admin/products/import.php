<?php $this->layout('layouts/admin', ['title'=>'Import Products (CSV)']) ?>

<h1>Import Products (CSV)</h1>

<p style="max-width:720px;">
  Upload a CSV with header:
  <code>name,slug,price,stock,category_id,description</code><br>
  <strong>Required:</strong> name, price, stock, category_id. (slug optional; auto-generated if empty)
</p>

<form action="/admin/products/import" method="post" enctype="multipart/form-data" style="margin-top:12px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <input type="file" name="csv" accept=".csv" required>
    <button style="padding:8px 14px; background:#000; color:#fff; margin-left:8px;">Import</button>
</form>

<div style="margin-top:16px;">
  <details>
    <summary>Sample CSV</summary>
<pre style="background:#f8f8f8; padding:12px; border:1px solid #ddd; border-radius:6px;">
name,slug,price,stock,category_id,description
"iPhone 15 Pro","iphone-15-pro",129999,10,1,"Titanium, A17 Pro"
"Pixel 9",,89999,7,1,"Clean Android"
"AirPods Pro 2","airpods-pro-2",24999,25,2,"ANC earbuds"
</pre>
  </details>
</div>
