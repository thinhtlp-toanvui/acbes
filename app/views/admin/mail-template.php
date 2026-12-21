<h1><?= e($template['title']) ?></h1>
<p>Website thay các mục sau bằng thông tin thật khi gửi: <?php foreach (explode(', ', $template['variables']) as $i => $name): ?><?= $i ? ', ' : '' ?><code>{{<?= e($name) ?>}}</code><?php endforeach ?></p>
<form class="form" method="post"><?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'subject', 'label' => 'Tiêu đề email', 'value' => $template['subject'], 'required' => true, 'max' => 200]) ?>
  <?= view('admin/_field', ['name' => 'body', 'label' => 'Nội dung', 'type' => 'textarea', 'rows' => 14, 'value' => $template['body'], 'required' => true]) ?>
  <div class="actions"><button class="btn btn-main" type="submit">Lưu mẫu email</button> <a class="btn" href="<?= e(url('/admin/mail/templates')) ?>">Quay lại</a></div>
</form>
