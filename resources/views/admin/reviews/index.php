<?php $this->layout('layouts/admin', ['title'=>'Reviews']) ?>

<h1>Reviews</h1>

<form method="get" style="margin-bottom:12px;">
  <label>Status</label>
  <select name="status">
    <?php foreach (['pending','approved','rejected',''] as $st): ?>
      <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>>
        <?= $st===''?'All':ucfirst($st) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button style="padding:6px 10px;">Filter</button>
</form>

<table style="width:100%; border-collapse:collapse;">
  <tr style="background:#eee;">
    <th style="padding:8px;">ID</th>
    <th style="padding:8px;">Product</th>
    <th style="padding:8px;">Reviewer</th>
    <th style="padding:8px;">Rating</th>
    <th style="padding:8px;">Snippet</th>
    <th style="padding:8px;">Status</th>
    <th style="padding:8px;">Actions</th>
  </tr>

  <?php foreach ($rows as $r): ?>
  <tr style="border-bottom:1px solid #ddd;">
    <td style="padding:8px;"><?= (int)$r['id'] ?></td>
    <td style="padding:8px;"><?= $this->e($r['product_name']) ?></td>
    <td style="padding:8px;"><?= $this->e($r['reviewer'] ?: 'Anonymous') ?><br><small><?= $this->e($r['email'] ?: '') ?></small></td>
    <td style="padding:8px;">★ <?= (int)$r['rating'] ?>/5</td>
    <td style="padding:8px;"><?= $this->e(mb_strimwidth((string)$r['body'],0,60,'…')) ?></td>
    <td style="padding:8px;"><?= ucfirst($r['status']) ?></td>
    <td style="padding:8px;">
      <?php if ($r['status']==='pending'): ?>
        <form action="/admin/reviews/<?= (int)$r['id'] ?>/approve" method="post" style="display:inline;">
          <?= \App\Middlewares\CsrfGuard::field() ?>
          <button style="background:#0a0;color:#fff;border:none;padding:6px 8px;">Approve</button>
        </form>
        <form action="/admin/reviews/<?= (int)$r['id'] ?>/reject" method="post" style="display:inline;">
          <?= \App\Middlewares\CsrfGuard::field() ?>
          <button style="background:#a60;color:#fff;border:none;padding:6px 8px;">Reject</button>
        </form>
      <?php endif; ?>
      <form action="/admin/reviews/<?= (int)$r['id'] ?>/delete" method="post" style="display:inline;" onsubmit="return confirm('Delete review?')">
        <?= \App\Middlewares\CsrfGuard::field() ?>
        <button style="background:#c00;color:#fff;border:none;padding:6px 8px;">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>

<?php if ($pages>1): ?>
<nav style="margin-top:12px;">
  <?php for ($p=1;$p<=$pages;$p++): $q=http_build_query(['page'=>$p,'status'=>$status]); ?>
    <a href="/admin/reviews?<?= $q ?>"
       style="display:inline-block;padding:6px 10px;border:1px solid #ccc;border-radius:4px;<?= $p==$page?'background:#000;color:#fff;':'' ?>">
      <?= $p ?>
    </a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
