<?php $this->layout('layouts/master', ['title'=>'Reset Password']) ?>

<h2>Reset Password</h2>

<?php if (!empty($error)): ?>
  <p style="color:#b00;"><?= $this->e($error) ?></p>
<?php endif; ?>

<form method="post" style="max-width:360px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <input type="hidden" name="token" value="<?= $this->e($token) ?>">

    <label>New Password</label>
    <input type="password" name="password" required style="width:100%; padding:8px; margin:8px 0;">

    <button style="padding:10px 16px; background:#000; color:#fff;">Update Password</button>
</form>
