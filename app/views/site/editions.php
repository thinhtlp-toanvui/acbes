<?php /** @var array $page @var string $body @var array $editions */ ?>
<?= view('site/_head', ['page' => $page]) ?>
<div class="wrap page-body<?= $editions ? ' has-toc' : '' ?>">
  <?php if ($editions): ?>
  <nav class="toc" aria-label="On this page">
    <p>On this page</p>
    <ul><?php foreach ($editions as $e): ?><li><a href="#<?= e($e['anchor']) ?>"><?= e($e['name']) ?></a></li><?php endforeach ?></ul>
  </nav>
  <?php endif ?>
  <div>
    <?php if ($body): ?><div class="prose"><?= $body ?></div><?php endif ?>
    <?php foreach ($editions as $e): ?>
    <section class="edition">
      <h2 id="<?= e($e['anchor']) ?>"><?= e($e['name']) ?></h2>
      <?php if ($e['dates'] || $e['location']): ?><p class="edition-when"><?= e(implode(', ', array_filter([$e['dates'], $e['location']]))) ?></p><?php endif ?>
      <table class="edition-stats">
        <caption class="sr-only">Statistics for <?= e($e['name']) ?></caption>
        <thead><tr><th scope="col">Submissions</th><th scope="col">Countries and territories</th><th scope="col">Papers accepted</th></tr></thead>
        <tbody><tr><?php foreach (['submissions', 'countries', 'accepted'] as $key): ?><td><?= e($e[$key] !== '' ? $e[$key] : 'n/a') ?></td><?php endforeach ?></tr></tbody>
      </table>
      <?php if ($e['program']): ?>
      <details class="edition-program">
        <summary>Program</summary>
        <div class="prose"><?= $e['program'] ?></div>
      </details>
      <?php endif ?>
      <?php if ($e['program_file']): ?><p class="edition-file"><a href="<?= e(url($e['program_file'])) ?>">Download the program (PDF)<span class="sr-only"> of <?= e($e['name']) ?></span></a></p><?php endif ?>
      <?php if ($e['photos']): ?>
      <ul class="photos" data-gallery>
        <?php foreach ($e['photos'] as $i => $photo): ?>
        <li><a href="<?= e(asset($photo['path'])) ?>" data-caption="<?= e($photo['caption']) ?>"><img src="<?= e(asset($photo['path'])) ?>" alt="<?= e($photo['caption'] ?: $e['name'] . ', photo ' . ($i + 1)) ?>" loading="lazy"></a><?php if ($photo['caption']): ?><p><?= e($photo['caption']) ?></p><?php endif ?></li>
        <?php endforeach ?>
      </ul>
      <?php endif ?>
    </section>
    <?php endforeach ?>
  </div>
</div>
<dialog class="lightbox" aria-label="Photo">
  <img src="data:," alt="">
  <p></p>
  <div><button type="button" data-step="-1">Previous</button><button type="button" data-step="1">Next</button><button type="button" data-close>Close</button></div>
</dialog>
