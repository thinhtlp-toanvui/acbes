<?php /** @var array $page @var string $body @var array $speakers */ ?>
<?= view('site/_head', ['page' => $page]) ?>
<div class="wrap page-body">
  <?php if ($body): ?><div class="prose"><?= $body ?></div><?php endif ?>
  <?php if (!$speakers): ?><p>Keynote speakers will be announced here once confirmed.</p><?php endif ?>
  <?php foreach ($speakers as $s): ?>
  <article class="bio" id="<?= e(slugify($s['name'])) ?>">
    <?php if ($s['photo']): ?>
    <img class="bio-photo focus-<?= e($s['photo_focus']) ?>" src="<?= e(asset($s['photo'])) ?>" alt="Portrait of <?= e($s['name']) ?>" loading="lazy">
    <?php else: ?>
    <span class="bio-photo panel-initials" aria-hidden="true"><?= e(initials($s['name'])) ?></span>
    <?php endif ?>
    <div>
      <h2><?= e($s['name']) ?></h2>
      <?php if ($s['position']): ?><p class="bio-position"><?= e($s['position']) ?></p><?php endif ?>
      <?php if ($s['affiliation']): ?><p class="bio-affiliation"><?= e($s['affiliation']) ?></p><?php endif ?>
      <?php if ($s['highlight']): ?><p class="bio-highlight"><?= e($s['highlight']) ?></p><?php endif ?>
      <div class="prose"><?= App\Html::show($s['bio']) ?></div>
    </div>
  </article>
  <?php endforeach ?>
</div>
