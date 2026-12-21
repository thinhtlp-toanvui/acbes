<h1>Thư liên hệ</h1>
<?php if (!$messages): ?><p class="note">Chưa có thư nào. Thư gửi từ trang Contact sẽ hiện ở đây.</p><?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Người gửi</th><th>Tiêu đề</th><th>Mã bài</th><th>Nhận lúc</th><th>Trạng thái</th></tr></thead>
  <tbody>
  <?php foreach ($messages as $m): ?>
  <tr<?= $m['is_read'] ? '' : ' class="unread"' ?>><td><?= e($m['name']) ?><br><span class="quiet"><?= e($m['email']) ?></span></td><td><a href="<?= e(url("/admin/messages/{$m['id']}")) ?>"><?= e($m['subject']) ?></a></td><td><?= e($m['paper_id']) ?></td><td><?= e(vn_datetime($m['created_at'])) ?></td><td><?= $m['replied_at'] ? 'Đã trả lời' : ($m['is_read'] ? 'Đã đọc' : 'Mới') ?></td></tr>
  <?php endforeach ?>
  </tbody></table></div>
<?= view('admin/_pager', ['page' => $page, 'total' => $total, 'size' => 50]) ?>
<?php endif ?>
