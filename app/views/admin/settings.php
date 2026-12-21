<h1>Cài đặt website</h1>
<?php if ($errors): ?><p class="flash flash-error" role="alert">Chưa lưu được. Hãy kiểm tra các mục được đánh dấu.</p><?php endif ?>
<form class="form" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach ($groups as $legend => $fields): ?>
  <fieldset><legend><?= e($legend) ?></legend>
    <?php foreach ($fields as $name => [$label, $type, $help]): ?>
    <?= view('admin/_field', compact('name', 'label', 'type', 'help') + ['value' => $values[$name] ?? setting($name), 'error' => $errors[$name] ?? null]) ?>
    <?php endforeach ?>
  </fieldset>
  <?php endforeach ?>
  <div class="actions"><button class="btn btn-main" type="submit">Lưu cài đặt</button></div>
</form>
