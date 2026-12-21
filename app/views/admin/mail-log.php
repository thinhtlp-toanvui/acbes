<h1>Email SMTP</h1><?= view('admin/_mail-tabs', ['current' => '/admin/mail/log']) ?>
<?php if (!$rows): ?><p class="note">Chưa gửi email nào.</p><?php else: ?>
<div class="table-wrap"><table class="list"><thead><tr><th>Lúc</th><th>Người nhận</th><th>Tiêu đề</th><th>Kết quả</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(vn_datetime($r['created_at'])) ?></td><td><?= e($r['recipient']) ?></td><td><?= e($r['subject']) ?></td><td><?= $r['is_sent'] ? 'Đã gửi' : '<strong class="danger">Lỗi</strong><br>' . e($r['error']) ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
