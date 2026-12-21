<h1><?= e($message['subject']) ?></h1>
<p><?= e($message['name']) ?>, <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a><?= $message['paper_id'] ? ', mã bài ' . e($message['paper_id']) : '' ?><br><span class="quiet"><?= e(vn_datetime($message['created_at'])) ?></span></p>
<div class="panel-box letter"><?= nl2br(e($message['message'])) ?></div>
<?php if ($message['replied_at']): ?>
<h2>Đã trả lời</h2><p class="quiet"><?= e($message['replier'] ?? '') ?>, <?= e(vn_datetime($message['replied_at'])) ?></p>
<div class="panel-box letter"><?= nl2br(e($message['reply'])) ?></div>
<?php endif ?>
<?php if ($mail): ?>
<form class="form" method="post" action="<?= e(url("/admin/messages/{$message['id']}/reply")) ?>">
  <?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'reply', 'label' => $message['replied_at'] ? 'Gửi thêm một thư trả lời' : 'Trả lời', 'type' => 'textarea', 'rows' => 8, 'value' => $reply, 'required' => true, 'help' => 'Lời chào và chữ ký lấy từ mẫu email.']) ?>
  <button class="btn btn-main" type="submit">Gửi trả lời</button>
</form>
<?php else: ?><p class="note">Chưa bật gửi email nên chưa trả lời được từ đây. Bạn có thể bấm vào địa chỉ email ở trên để trả lời bằng ứng dụng thư.</p><?php endif ?>
<div class="actions"><a class="btn" href="<?= e(url('/admin/messages')) ?>">Quay lại</a>
<form method="post" action="<?= e(url("/admin/messages/{$message['id']}/delete")) ?>" data-confirm="Xóa thư này? Không thể hoàn tác."><?= csrf_field() ?><button class="btn btn-danger" type="submit">Xóa thư</button></form></div>
