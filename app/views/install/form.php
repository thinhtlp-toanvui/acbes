<?php /** @var array $form @var ?string $error @var array $checks @var ?string $manual */
$field = static function (string $name, string $label, string $type = 'text', string $help = '') use ($form): void { ?>
  <div class="field"><label for="<?= $name ?>"><?= e($label) ?></label>
  <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= e($form[$name] ?? '') ?>"<?= $name === 'db_pass' ? '' : ' required' ?>>
  <?php if ($help): ?><p class="help"><?= e($help) ?></p><?php endif ?></div>
<?php }; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Cài đặt website ACBES 2027</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/fonts.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/content.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="bare"><main class="bare-box bare-wide">
<h1>Cài đặt website ACBES 2027</h1>
<?php if ($manual !== null): ?>
  <p class="flash flash-error">Cơ sở dữ liệu đã sẵn sàng, nhưng máy chủ không cho ghi vào thư mục config.</p>
  <p>Hãy tạo tệp <code>config/config.php</code> với nội dung dưới đây, rồi mở <a href="<?= e(url('/admin/login')) ?>">trang đăng nhập</a>.</p>
  <textarea rows="18" readonly><?= e($manual) ?></textarea>
<?php else: ?>
  <?php if (in_array(false, $checks, true)): ?>
  <div class="flash flash-error"><p>Máy chủ còn thiếu:</p><ul><?php foreach ($checks as $label => $ok): if (!$ok): ?><li><?= e($label) ?></li><?php endif; endforeach ?></ul></div>
  <?php endif ?>
  <?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post">
    <fieldset><legend>Website</legend><?php $field('base_url', 'Địa chỉ website', 'url', 'Dùng để tạo liên kết trong email.') ?></fieldset>
    <fieldset><legend>Cơ sở dữ liệu MySQL</legend>
      <p class="help">Tạo trước một cơ sở dữ liệu trống trong cPanel hoặc phpMyAdmin.</p>
      <div class="cols"><?php $field('db_host', 'Máy chủ'); $field('db_port', 'Cổng', 'number'); ?></div>
      <?php $field('db_name', 'Tên cơ sở dữ liệu') ?>
      <div class="cols"><?php $field('db_user', 'Tên đăng nhập MySQL'); $field('db_pass', 'Mật khẩu MySQL', 'password'); ?></div></fieldset>
    <fieldset><legend>Quản trị viên cao nhất</legend>
      <?php $field('admin_name', 'Họ tên'); $field('admin_email', 'Email', 'email'); $field('admin_pass', 'Mật khẩu', 'password', 'Ít nhất 10 ký tự.') ?></fieldset>
    <button class="btn btn-main" type="submit">Cài đặt</button>
  </form>
<?php endif ?>
</main></body></html>
