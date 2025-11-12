<?php $this->layout('layouts/master',['title'=>'Notifications']) ?>

<h1>Notifications</h1>

<form action="/notifications/read" method="post">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <button style="margin-bottom:16px;">Mark all as read</button>
</form>

<div style="display:flex;flex-direction:column;gap:10px;">
<?php foreach($rows as $n): ?>
  <div style="border:1px solid #ddd;padding:12px;border-radius:6px;background:<?= $n['is_read']?'#fff':'#eef5ff' ?>;">
    <strong><?= $this->e($n['title']) ?></strong><br>
    <p><?= nl2br($this->e($n['message'])) ?></p>
    <?php if($n['url']): ?>
      <a href="<?= $this->e($n['url']) ?>">View</a>
    <?php endif; ?>

    <?php if(!$n['is_read']): ?>
      <form action="/notifications/read-one" method="post" style="display:inline;">
        <?= \App\Middlewares\CsrfGuard::field() ?>
        <input type="hidden" name="id" value="<?= $n['id'] ?>">
        <button style="padding:2px 8px;font-size:12px;">Mark read</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
