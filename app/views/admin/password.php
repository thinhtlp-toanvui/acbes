<h1>Đặt mật khẩu</h1>
<?php if (!$user): ?>
<p>Liên kết này đã hết hạn hoặc đã được dùng. Hãy yêu cầu một liên kết mới.</p>
<p><a href="<?= e(url('/admin/forgot')) ?>">Yêu cầu liên kết mới</a></p>
<?php else: ?>
<p>Tài khoản: <?= e($user['email']) ?></p>
<?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="<?= e(url("/admin/password/$token")) ?>">
  <?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'password', 'label' => 'Mật khẩu mới', 'type' => 'password', 'required' => true, 'help' => 'Ít nhất 10 ký tự.', 'autocomplete' => 'new-password']) ?>
  <?= view('admin/_field', ['name' => 'password_again', 'label' => 'Nhập lại mật khẩu mới', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <button class="btn btn-main" type="submit">Đặt mật khẩu</button>
</form>
<?php endif ?>
