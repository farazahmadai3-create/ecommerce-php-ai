<?php $this->layout('layouts/admin',['title'=>'Ticket #'.$ticket['id']]) ?>

<h1>Ticket #<?= $ticket['id'] ?> — <?= $this->e($ticket['subject']) ?></h1>
<p><strong>Email:</strong> <?= $this->e($ticket['email']) ?></p>
<p><strong>Status:</strong> <?= ucfirst($ticket['status']) ?></p>

<hr>

<h3>Conversation</h3>

<?php foreach ($messages as $m): ?>
  <div style="margin-bottom:20px; padding:10px; border-left:3px solid <?= $m['sender']=='admin'?'#0a0':'#00f' ?>;">
    <strong><?= $m['sender']=='admin'?'Admin':'User' ?></strong>
    <small><?= $m['created_at'] ?></small>
    <p><?= nl2br($this->e($m['message'])) ?></p>
  </div>
<?php endforeach; ?>

<hr>

<h3>Reply</h3>

<form method="post" action="/admin/support/<?= $ticket['id'] ?>/reply">
  <?= \App\Middlewares\CsrfGuard::field() ?>
  <textarea name="message" required style="width:100%; height:120px;"></textarea>
  <button style="margin-top:10px; padding:8px 12px; background:#000; color:#fff;">Reply</button>
</form>

<?php if ($ticket['status']=='open'): ?>
  <form method="post" action="/admin/support/<?= $ticket['id'] ?>/close" style="margin-top:10px;">
    <?= \App\Middlewares\CsrfGuard::field() ?>
    <button style="background:#c00; color:#fff; padding:8px 12px;">Close Ticket</button>
  </form>
<?php endif; ?>
