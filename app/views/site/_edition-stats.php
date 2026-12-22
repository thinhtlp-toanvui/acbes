<?php /** @var array $edition */ ?>
<table class="edition-stats">
  <caption class="sr-only">Statistics for <?= e($edition['name']) ?></caption>
  <thead><tr><th scope="col">Submissions</th><th scope="col">Countries and territories</th><th scope="col">Papers accepted</th></tr></thead>
  <tbody><tr><?php foreach (['submissions', 'countries', 'accepted'] as $key): ?><td><?= e($edition[$key] !== '' ? $edition[$key] : 'n/a') ?></td><?php endforeach ?></tr></tbody>
</table>
