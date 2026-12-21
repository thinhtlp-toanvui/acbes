<h1><?= e($title) ?></h1>
<?php if ($errors): ?><p class="flash flash-error" role="alert">Chưa lưu được. Hãy kiểm tra các mục được đánh dấu.</p><?php endif ?>
<form class="form" method="post" id="user-form"><?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'name', 'label' => 'Họ tên', 'value' => $user['name'], 'required' => true, 'max' => 120, 'error' => $errors['name'] ?? null]) ?>
  <?= view('admin/_field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $user['email'], 'required' => true, 'error' => $errors['email'] ?? null, 'help' => 'Dùng để đăng nhập.']) ?>
  <?php if ($isSelf): ?><p class="note">Bạn không thể tự đổi vai trò hoặc khóa tài khoản của mình.</p><?php else: ?>
  <fieldset><legend>Vai trò</legend>
    <?php foreach ($roles as $r): ?><label class="check role"><input type="radio" name="role_id" value="<?= $r['id'] ?>" required<?= (int) $r['id'] === (int) $user['role_id'] ? ' checked' : '' ?>> <span><strong><?= e($r['name']) ?></strong><br><?= e($r['description']) ?></span></label><?php endforeach ?>
    <?php if (isset($errors['role_id'])): ?><p class="error"><?= e($errors['role_id']) ?></p><?php endif ?>
  </fieldset>
  <?= view('admin/_field', ['name' => 'is_active', 'label' => 'Cho phép đăng nhập', 'type' => 'bool', 'value' => $user['is_active']]) ?>
  <?php endif ?>
  <?php if (!$user['id'] && $mail): ?><?= view('admin/_field', ['name' => 'send_invite', 'label' => 'Gửi email mời để người này tự đặt mật khẩu', 'type' => 'bool', 'value' => 1]) ?><?php endif ?>
  <?= view('admin/_field', ['name' => 'password', 'label' => $user['id'] ? 'Mật khẩu mới' : 'Mật khẩu', 'type' => 'password', 'error' => $errors['password'] ?? null, 'autocomplete' => 'new-password', 'help' => 'Ít nhất 10 ký tự.' . ($user['id'] ? ' Để trống nếu không đổi.' : ($mail ? ' Bỏ qua nếu gửi email mời.' : ''))]) ?>
</form>
<div class="actions"><button class="btn btn-main" type="submit" form="user-form">Lưu người dùng</button> <a class="btn" href="<?= e(url('/admin/users')) ?>">Hủy</a>
<?php if ($user['id'] && !$isSelf): ?>
  <?php if ($mail): ?><form method="post" action="<?= e(url("/admin/users/{$user['id']}/invite")) ?>"><?= csrf_field() ?><button class="btn" type="submit">Gửi lại email mời</button></form><?php endif ?>
  <form method="post" action="<?= e(url("/admin/users/{$user['id']}/delete")) ?>" data-confirm="Xóa người dùng này? Không thể hoàn tác."><?= csrf_field() ?><button class="btn btn-danger" type="submit">Xóa người dùng</button></form>
<?php endif ?></div>
