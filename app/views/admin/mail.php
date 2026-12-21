<?php $v = static fn(string $name): string => $values[$name] ?? setting($name);
$f = static fn(string $name, string $label, string $type = 'text', string $help = '', array $more = []): string => view('admin/_field', $more + compact('name', 'label', 'type', 'help') + ['value' => $name === 'smtp_pass' ? '' : $v($name), 'error' => $errors[$name] ?? null]); ?>
<h1>Email SMTP</h1>
<?= view('admin/_mail-tabs', ['current' => '/admin/mail']) ?>
<?php if ($errors): ?><p class="flash flash-error" role="alert">Chưa lưu được. Hãy kiểm tra các mục được đánh dấu.</p><?php endif ?>
<form class="form" method="post">
  <?= csrf_field() ?>
  <?= $f('smtp_enabled', 'Bật gửi email qua SMTP', 'bool') ?>
  <fieldset><legend>Máy chủ</legend>
    <?= $f('smtp_host', 'Máy chủ SMTP', 'text', 'Gmail và Google Workspace: smtp.gmail.com. Microsoft 365: smtp.office365.com.') ?>
    <div class="cols"><?= $f('smtp_encryption', 'Mã hóa', 'select', '', ['options' => ['tls' => 'STARTTLS (cổng 587)', 'ssl' => 'SSL/TLS (cổng 465)', 'none' => 'Không mã hóa']]) ?><?= $f('smtp_port', 'Cổng', 'number') ?></div>
    <?= $f('smtp_user', 'Tên đăng nhập', 'text', 'Thường là địa chỉ email đầy đủ.', ['autocomplete' => 'off']) ?>
    <?= $f('smtp_pass', 'Mật khẩu', 'password', setting('smtp_pass') ? 'Đã lưu mật khẩu. Chỉ nhập khi muốn đổi.' : 'Với Gmail, hãy dùng Mật khẩu ứng dụng, không dùng mật khẩu đăng nhập.', ['autocomplete' => 'new-password']) ?>
  </fieldset>
  <fieldset><legend>Người gửi và người nhận</legend>
    <div class="cols"><?= $f('mail_from', 'Email người gửi', 'email') ?><?= $f('mail_from_name', 'Tên người gửi') ?></div>
    <?= $f('mail_notify', 'Nhận thông báo khi có thư liên hệ', 'text', 'Nhiều địa chỉ thì cách nhau bằng dấu phẩy.') ?>
    <?= $f('mail_autoreply', 'Tự động gửi thư xác nhận cho người liên hệ', 'bool') ?>
  </fieldset>
  <div class="actions"><button class="btn btn-main" type="submit">Lưu cấu hình</button></div>
</form>
<section class="panel-box"><h2>Gửi thử</h2>
  <p>Dùng cấu hình đã lưu. Hãy lưu trước khi gửi thử.</p>
  <form class="inline" method="post" action="<?= e(url('/admin/mail/test')) ?>"><?= csrf_field() ?><?= view('admin/_field', ['name' => 'to', 'label' => 'Gửi tới', 'type' => 'email', 'value' => $user['email'], 'required' => true]) ?><button class="btn" type="submit">Gửi email thử</button></form>
</section>
