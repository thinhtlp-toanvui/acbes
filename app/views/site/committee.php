<?php /** @var array $page @var string $body @var array $groups */ ?>
<?= view('site/_head', ['page' => $page]) ?>
<div class="wrap page-body has-toc">
  <nav class="toc" aria-label="On this page">
    <p>On this page</p>
    <ul><?php foreach ($groups as $g): ?><li><a href="#<?= e($g['anchor']) ?>"><?= e($g['name']) ?></a></li><?php endforeach ?></ul>
  </nav>
  <div>
    <?php if ($body): ?><div class="prose"><?= $body ?></div><?php endif ?>
    <?php foreach ($groups as $g): ?>
    <section class="people-group">
      <h2 id="<?= e($g['anchor']) ?>"><?= e($g['name']) ?></h2>
      <ul class="people">
        <?php foreach ($g['members'] as $m): ?>
        <li><strong><?= e($m['name']) ?></strong><?php if ($m['role']): ?><span class="people-role"><?= e($m['role']) ?></span><?php endif ?><span><?= e($m['affiliation']) ?></span></li>
        <?php endforeach ?>
      </ul>
    </section>
    <?php endforeach ?>
  </div>
</div>
