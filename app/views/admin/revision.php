<div class="head"><h1>Bản lúc <?= e(vn_datetime($revision['created_at'])) ?></h1></div>
<p>Trang <?= e($page['title']) ?>, người sửa: <?= e($revision['editor'] ?? 'Nội dung ban đầu') ?></p>
<div class="actions">
  <form method="post"><?= csrf_field() ?><button class="btn btn-main" type="submit">Khôi phục bản này</button></form>
  <a class="btn" href="<?= e(url("/admin/pages/{$page['id']}")) ?>">Quay lại</a>
</div>
<section class="panel-box"><h2><?= e($revision['title']) ?></h2><p><?= nl2br(e($revision['lead_text'])) ?></p><div class="prose"><?= $body ?></div></section>
