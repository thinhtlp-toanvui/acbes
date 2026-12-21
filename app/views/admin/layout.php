<?php
/** @var string $content @var string $title */
use App\DB;

$path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path())), '/');
$unread = can('messages') ? (int) DB::value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0') : 0;
$menu = [
    '' => [['/admin', 'Tổng quan', true]],
    'Nội dung' => [
        ['/admin/pages', 'Trang', can('pages.edit')],
        ['/admin/list/speakers', 'Diễn giả và banner', can('speakers')],
        ['/admin/list/dates', 'Mốc thời gian', can('schedule')],
        ['/admin/list/editions', 'Các kỳ trước', can('schedule')],
        ['/admin/list/committee', 'Ban tổ chức', can('committee')],
        ['/admin/media', 'Thư viện tệp', can('media')],
    ],
    'Liên lạc' => [
        ['/admin/messages', 'Thư liên hệ', can('messages')],
        ['/admin/mail', 'Email SMTP', can('mail')],
    ],
    'Hệ thống' => [
        ['/admin/settings', 'Cài đặt website', can('settings')],
        ['/admin/users', 'Người dùng', can('users')],
        ['/admin/roles', 'Vai trò và quyền', can('users')],
        ['/admin/activity', 'Nhật ký hoạt động', can('activity')],
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<?= view('admin/_assets', ['title' => $title]) ?>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<?php if (!empty($editor)): ?><script src="<?= e(asset('assets/vendor/tinymce/tinymce.min.js')) ?>" defer></script><?php endif ?>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</head>
<body data-base="<?= e(base_path()) ?>">
<div class="shell">
  <header class="side">
    <div class="side-top">
      <a class="side-name" href="<?= e(url('/admin')) ?>"><?= e(setting('site_name')) ?></a>
      <button class="side-toggle" type="button" aria-expanded="false" aria-controls="side-nav">Menu</button>
    </div>
    <nav id="side-nav" aria-label="Quản trị">
      <?php foreach ($menu as $group => $items): $items = array_filter($items, static fn($i) => $i[2]); if ($items): ?>
      <?php if ($group): ?><p><?= e($group) ?></p><?php endif ?>
      <ul>
        <?php foreach ($items as [$href, $label]): $active = $path === $href || ($href !== '/admin' && str_starts_with($path, $href)); ?>
        <li><a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($href === '/admin/messages' && $unread): ?> <span class="count"><?= $unread ?><span class="sr-only"> thư chưa đọc</span></span><?php endif ?></a></li>
        <?php endforeach ?>
      </ul>
      <?php endif; endforeach ?>
    </nav>
  </header>
  <div class="main">
    <div class="topbar">
      <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Xem website</a>
      <a href="<?= e(url('/admin/account')) ?>"><?= e(App\Auth::user()['name']) ?></a>
      <form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button class="link" type="submit">Đăng xuất</button></form>
    </div>
    <main>
      <?= view('admin/_flash') ?>
      <?= $content ?>
    </main>
  </div>
</div>
</body>
</html>
