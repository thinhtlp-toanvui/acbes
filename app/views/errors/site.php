<?php /** @var int $status @var string $title */ ?>
<div class="wrap page-body error-page">
  <h1><?= e($title) ?></h1>
  <?php if ($status === 404): ?>
  <p>This address does not match any page. It may have moved, or the link may be incomplete.</p>
  <?php elseif ($status === 419): ?>
  <p>The form was open too long and expired. Go back, reload the page and send it again.</p>
  <?php else: ?>
  <p>The server could not accept this request.</p>
  <?php endif ?>
  <p><a class="button" href="<?= e(url('/')) ?>">Go to the home page</a></p>
</div>
