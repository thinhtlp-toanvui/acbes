<?php foreach (take_flash() as [$type, $message]): ?>
<p class="flash flash-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($message) ?></p>
<?php endforeach ?>
