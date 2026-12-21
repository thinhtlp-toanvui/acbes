<h1>Đăng nhập quản trị</h1>
<?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="<?= e(url('/admin/login')) ?>">
  <?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $email, 'required' => true, 'autocomplete' => 'username']) ?>
  <?= view('admin/_field', ['name' => 'password', 'label' => 'Mật khẩu', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
  <button class="btn btn-main" type="submit">Đăng nhập</button>
  <a href="<?= e(url('/admin/forgot')) ?>">Quên mật khẩu</a>
</form>
