<?php
/** @var array $page @var array $edition @var string $program @var array $photos @var ?array $newer @var ?array $older */
$when = implode(', ', array_filter([$edition['dates'], $edition['location']]));
?>
<header class="page-head">
  <div class="wrap">
    <p class="back"><a href="<?= e(url($page['slug'])) ?>"><?= e($page['title']) ?></a></p>
    <h1><?= e($edition['name']) ?></h1>
    <?php if ($when): ?><p><?= e($when) ?></p><?php endif ?>
  </div>
</header>
<div class="wrap page-body edition-page">
  <?= view('site/_edition-stats', ['edition' => $edition]) ?>
  <?php if ($photos): ?>
  <section aria-labelledby="photos">
    <h2 id="photos">Photos</h2>
    <ul class="photos" data-gallery>
      <?php foreach ($photos as $i => $photo):
          $thumb = App\Upload::thumb($photo['path']);
          [$width, $height] = @getimagesize(PUBLIC_DIR . '/' . $thumb) ?: [3, 2]; ?>
      <li style="--ratio: <?= number_format(max(.5, min(3, $width / $height)), 3, '.', '') ?>"><a href="<?= e(asset($photo['path'])) ?>" data-caption="<?= e($photo['caption']) ?>"><img src="<?= e(asset($thumb)) ?>" width="<?= $width ?>" height="<?= $height ?>" alt="<?= e($photo['caption'] ?: $edition['name'] . ', photo ' . ($i + 1)) ?>" loading="lazy"></a><?php if ($photo['caption']): ?><p><?= e($photo['caption']) ?></p><?php endif ?></li>
      <?php endforeach ?>
    </ul>
  </section>
  <?php endif ?>
  <?php if ($program || $edition['program_file']): ?>
  <section aria-labelledby="program">
    <h2 id="program">Program</h2>
    <?php if ($program): ?><div class="prose"><?= $program ?></div><?php endif ?>
    <?php if ($edition['program_file']): ?><p class="edition-file"><a class="button" href="<?= e(url($edition['program_file'])) ?>">Download the program (PDF)</a></p><?php endif ?>
  </section>
  <?php endif ?>
  <?php if (!$photos && !$program && !$edition['program_file']): ?>
  <section><p>The program and photos of this conference have not been added yet.</p></section>
  <?php endif ?>
  <?php if ($newer || $older): ?>
  <nav class="edition-nav" aria-label="Other conferences">
    <?php if ($older): ?><a href="<?= e(url("{$page['slug']}/{$older['slug']}")) ?>">Earlier: <?= e($older['name']) ?></a><?php endif ?>
    <?php if ($newer): ?><a href="<?= e(url("{$page['slug']}/{$newer['slug']}")) ?>">Later: <?= e($newer['name']) ?></a><?php endif ?>
  </nav>
  <?php endif ?>
</div>
<?php if ($photos): ?>
<dialog class="lightbox" aria-label="Photo">
  <img src="data:," alt="">
  <p></p>
  <div><button type="button" data-step="-1">Previous</button><button type="button" data-step="1">Next</button><span></span><button type="button" data-close>Close</button></div>
</dialog>
<?php endif ?>
