<h1>Thư viện tệp</h1>
<form class="upload" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <label for="file">Tải lên ảnh hoặc PDF, tối đa 10 MB</label>
  <input type="file" id="file" name="file" required accept="image/jpeg,image/png,image/webp,image/gif,application/pdf">
  <button class="btn btn-main" type="submit">Tải lên</button>
</form>
<?php if (!$files): ?><p class="note">Chưa có tệp nào. Tệp bạn tải lên ở đây có thể dùng làm liên kết tải về trong nội dung trang.</p><?php endif ?>
<ul class="media">
  <?php foreach ($files as $f): ?>
  <li>
    <a href="<?= e(url($f['path'])) ?>" target="_blank" rel="noopener"><?php if (str_starts_with($f['mime'], 'image/')): ?><img src="<?= e(url($f['path'])) ?>" alt="" loading="lazy"><?php else: ?><span class="media-doc">PDF</span><?php endif ?></a>
    <p><?= e($f['original_name']) ?></p>
    <p class="quiet"><?= number_format($f['size'] / 1024, 0, ',', '.') ?> KB</p>
    <div><button class="link" type="button" data-copy="<?= e(url($f['path'])) ?>">Sao chép địa chỉ</button>
    <form method="post" action="<?= e(url("/admin/media/{$f['id']}/delete")) ?>" data-confirm="Xóa tệp này? Không thể hoàn tác."><?= csrf_field() ?><button class="link danger" type="submit">Xóa</button></form></div>
  </li>
  <?php endforeach ?>
</ul>
<?= view('admin/_pager', ['page' => $page, 'total' => $total, 'size' => 48]) ?>
