<?php /** @var array $page @var string $body @var array $toc */ ?>
<?= view('site/_head', ['page' => $page]) ?>
<div class="wrap page-body<?= count($toc) > 1 ? ' has-toc' : '' ?>">
  <?php if (count($toc) > 1): ?>
  <nav class="toc" aria-label="On this page">
    <p>On this page</p>
    <ul>
      <?php foreach ($toc as $id => $heading): ?><li><a href="#<?= e($id) ?>"><?= e($heading) ?></a></li><?php endforeach ?>
    </ul>
  </nav>
  <?php endif ?>
  <div class="prose"><?= $body ?></div>
</div>
