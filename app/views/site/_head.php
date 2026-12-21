<?php /** @var array $page */ ?>
<header class="page-head">
  <div class="wrap">
    <h1><?= e($page['title']) ?></h1>
    <?php if ($page['lead_text']): ?><p><?= nl2br(e($page['lead_text'])) ?></p><?php endif ?>
  </div>
</header>
