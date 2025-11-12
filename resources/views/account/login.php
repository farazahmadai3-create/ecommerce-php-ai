 <?php $this->layout('layouts/master', ['title' => 'Login']) ?>

<h2>Login</h2>

<?php if (!empty($error)): ?>
<p style="color:#d00;">Invalid credentials. Please try again.</p>
<?php endif; ?>

<form action="/login" method="post" style="max-width:360px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <label>Email</label><br>
    <input type="email" name="email" required style="width:100%; padding:8px; margin:6px 0 12px;">

    <label>Password</label><br>
    <input type="password" name="password" required style="width:100%; padding:8px; margin:6px 0 12px;">

    <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">
        Login
    </button>
</form>

