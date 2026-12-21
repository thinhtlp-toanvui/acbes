<h1>Tổng quan</h1>
<?php $todo = [];
if ($unread) { $todo[] = ["Có $unread thư liên hệ chưa đọc.", '/admin/messages', 'Đọc thư']; }
if (!$mail && can('mail')) { $todo[] = ['Chưa bật gửi email. Thư liên hệ vẫn được lưu ở đây nhưng ban tổ chức không nhận được email báo.', '/admin/mail', 'Cấu hình SMTP']; }
if ($noPhoto) { $todo[] = ['Chưa có ảnh chân dung: ' . implode(', ', $noPhoto) . '. Banner đang hiện chữ cái đầu của tên.', '/admin/list/speakers', 'Thêm ảnh']; }
?>
<?php if ($todo): ?>
<section class="panel-box"><h2>Cần xử lý</h2>
  <ul class="todo"><?php foreach ($todo as [$text, $href, $action]): ?><li><span><?= e($text) ?></span><a class="btn" href="<?= e(url($href)) ?>"><?= e($action) ?></a></li><?php endforeach ?></ul>
</section>
<?php endif ?>
<?php if ($next): $days = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($next['date_start']))->format('%r%a'); ?>
<section class="panel-box"><h2>Mốc sắp tới</h2>
  <p><strong><?= e((new DateTimeImmutable($next['date_start']))->format('d/m/Y')) ?></strong>, <?= e($next['label']) ?><?= $days > 0 ? " (còn $days ngày)" : ' (đang diễn ra)' ?></p>
</section>
<?php endif ?>
<?php if ($pages): ?>
<section class="panel-box"><h2>Trang vừa sửa</h2>
  <table class="list"><tbody>
  <?php foreach ($pages as $p): ?><tr><td><a href="<?= e(url("/admin/pages/{$p['id']}")) ?>"><?= e($p['title']) ?></a></td><td><?= e($p['editor'] ?? 'Nội dung ban đầu') ?></td><td><?= e(vn_datetime($p['updated_at'])) ?></td></tr><?php endforeach ?>
  </tbody></table>
</section>
<?php endif ?>
