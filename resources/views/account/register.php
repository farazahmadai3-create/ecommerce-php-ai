 <?php $this->layout('layouts/master', ['title' => 'Register']) ?>

<h2>Create Account</h2>

<?php if (!empty($error)): ?>
<p style="color:#d00;">There was a problem (<?= htmlspecialchars($error) ?>). Please check and try again.</p>
<?php endif; ?>

<form action="/register" method="post" style="max-width:420px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <label>Name</label><br>
    <input type="text" name="name" required style="width:100%; padding:8px; margin:6px 0 12px;">

    <label>Email</label><br>
    <input type="email" name="email" required style="width:100%; padding:8px; margin:6px 0 12px;">

    <label>Password (min 6)</label><br>
    <input type="password" name="password" minlength="6" required style="width:100%; padding:8px; margin:6px 0 12px;">

    <button style="padding:10px 16px; background:#000; color:#fff; border:none; border-radius:6px;">
        Create Account
    </button>
</form>

