<nav style="margin-bottom:12px; font-size:14px;">
  <?php foreach ($items as $i => $b): ?>
    <?php if (!empty($b['url'])): ?>
      <a href="<?= $b['url'] ?>"><?= $this->e($b['label']) ?></a>
    <?php else: ?>
      <span><?= $this->e($b['label']) ?></span>
    <?php endif; ?>
    
    <?php if ($i < count($items)-1): ?> / <?php endif; ?>
  <?php endforeach; ?>
</nav>
