<?php /** @var array $page @var string $body @var array $editions */ ?>
<?= view('site/_head', ['page' => $page]) ?>
<div class="wrap page-body">
  <?php if ($body): ?><div class="prose"><?= $body ?></div><?php endif ?>
  <ul class="editions-list">
    <?php foreach ($editions as $edition):
        $when = implode(', ', array_filter([$edition['dates'], $edition['location']]));
        $has = array_filter([
            $edition['program'] || $edition['program_file'] ? 'Program' : '',
            $edition['photo_count'] ? $edition['photo_count'] . ($edition['photo_count'] === 1 ? ' photo' : ' photos') : '',
        ]); ?>
    <li class="edition-row">
      <?php if ($edition['cover']): ?>
      <img class="edition-cover" src="<?= e(asset(App\Upload::thumb($edition['cover']))) ?>" alt="" loading="lazy">
      <?php else: ?>
      <span class="edition-cover" aria-hidden="true"><?= e(preg_match('/\b(?:19|20)\d\d\b/', $edition['name'], $year) ? $year[0] : initials($edition['name'])) ?></span>
      <?php endif ?>
      <div>
        <h2><a href="<?= e(url("{$page['slug']}/{$edition['slug']}")) ?>"><?= e($edition['name']) ?></a></h2>
        <?php if ($when): ?><p class="edition-when"><?= e($when) ?></p><?php endif ?>
        <?= view('site/_edition-stats', ['edition' => $edition]) ?>
        <?php if ($has): ?><p class="edition-has"><?= e(implode(', ', $has)) ?></p><?php endif ?>
      </div>
    </li>
    <?php endforeach ?>
  </ul>
</div>
