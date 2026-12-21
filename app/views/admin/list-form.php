<h1><?= e($title) ?></h1>
<?php if ($errors): ?><p class="flash flash-error" role="alert">Chưa lưu được. Hãy kiểm tra các mục được đánh dấu.</p><?php endif ?>
<form class="form<?= !empty($editor) ? ' form-wide' : '' ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach ($resource['fields'] as $name => $field): ?>
  <?= view('admin/_field', $field + ['name' => $name, 'value' => $row[$name] ?? '', 'error' => $errors[$name] ?? null]) ?>
  <?php endforeach ?>
  <div class="actions"><button class="btn btn-main" type="submit">Lưu <?= e($resource['one']) ?></button> <a class="btn" href="<?= e(url("/admin/list/{$resource['key']}") . (isset($resource['filter']) ? '?filter=' . $row[$resource['filter']['column']] : '')) ?>">Hủy</a></div>
</form>
