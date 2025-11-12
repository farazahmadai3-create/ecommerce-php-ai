<?php $this->layout('layouts/master', ['title' => 'Select Payment Method']) ?>

<h2>Select Payment Method</h2>

<form action="/checkout/payment" method="post" style="margin-top:20px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>

    <div style="margin-bottom:15px;">
        <label>
            <input type="radio" name="method" value="cod" checked>
            Cash on Delivery (COD)
        </label>
    </div>

    <div style="margin-bottom:15px;">
        <label>
            <input type="radio" name="method" value="online">
            Online Payment (Coming Soon)
        </label>
    </div>

    <button type="submit"
            style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">
        Continue to Review
    </button>
</form>

<a href="/checkout" style="display:block; margin-top:20px; color:#555;">
    ← Back to Address
</a>
