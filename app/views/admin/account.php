<h1>Tài khoản của tôi</h1>
<?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
<p><?= e($user['email']) ?>, vai trò <?= e($user['role_name']) ?></p>
<form class="form" method="post">
  <?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'name', 'label' => 'Họ tên', 'value' => $user['name'], 'required' => true, 'max' => 120, 'autocomplete' => 'name']) ?>
  <fieldset><legend>Đổi mật khẩu</legend>
    <?= view('admin/_field', ['name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'type' => 'password', 'autocomplete' => 'current-password']) ?>
    <?= view('admin/_field', ['name' => 'new_password', 'label' => 'Mật khẩu mới', 'type' => 'password', 'help' => 'Ít nhất 10 ký tự. Để trống nếu không đổi.', 'autocomplete' => 'new-password']) ?>
  </fieldset>
  <button class="btn btn-main" type="submit">Lưu tài khoản</button>
</form>
