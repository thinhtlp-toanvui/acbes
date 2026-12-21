<h1>Quên mật khẩu</h1>
<?php if ($mail): ?>
<p>Nhập email của tài khoản. Bạn sẽ nhận một liên kết để đặt mật khẩu mới.</p>
<form method="post" action="<?= e(url('/admin/forgot')) ?>">
  <?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'autocomplete' => 'username']) ?>
  <button class="btn btn-main" type="submit">Gửi liên kết</button>
  <a href="<?= e(url('/admin/login')) ?>">Quay lại đăng nhập</a>
</form>
<?php else: ?>
<p>Website chưa bật gửi email nên không thể gửi liên kết. Hãy nhờ một quản trị viên đặt lại mật khẩu cho bạn trong mục Người dùng.</p>
<p><a href="<?= e(url('/admin/login')) ?>">Quay lại đăng nhập</a></p>
<?php endif ?>
