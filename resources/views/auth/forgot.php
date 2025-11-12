<?php $this->layout('layouts/master', ['title'=>'Forgot Password']) ?>

<h2>Forgot Password</h2>

<form method="post" style="max-width:360px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>

    <label>Email</label>
    <input type="email" name="email" required style="width:100%; padding:8px; margin:8px 0;">

    <button style="padding:10px 16px; background:#000; color:#fff;">Send Reset Link</button>
</form>
