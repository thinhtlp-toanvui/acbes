<?php
$notes = [
    'home' => 'Đây là phần giới thiệu ở giữa trang chủ. Banner sửa trong Cài đặt website và Diễn giả; các mốc và bảng thống kê có mục riêng.',
    'speakers' => 'Danh sách diễn giả tự lấy từ mục Diễn giả. Nội dung dưới đây hiện phía trên danh sách.',
    'committee' => 'Danh sách thành viên tự lấy từ mục Ban tổ chức. Nội dung dưới đây hiện phía trên danh sách.',
    'editions' => 'Các kỳ hội thảo tự lấy từ mục Các kỳ trước. Nội dung dưới đây hiện phía trên danh sách.',
    'contact' => 'Biểu mẫu liên hệ luôn hiện cạnh nội dung này.',
];
$isHome = $page['slug'] === 'home' && $page['id'];
?>
<div class="head"><h1><?= e($title) ?></h1><?php if ($page['id'] && $page['is_published']): ?><a class="btn" href="<?= e(url($isHome ? '/' : '/' . $page['slug'])) ?>" target="_blank" rel="noopener">Xem trang</a><?php endif ?></div>
<?php if (isset($notes[$page['template']])): ?><p class="note"><?= e($notes[$page['template']]) ?></p><?php endif ?>
<form class="form form-wide" method="post" id="page-form">
  <?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'title', 'label' => 'Tiêu đề', 'value' => $page['title'], 'required' => true, 'max' => 200, 'error' => $errors['title'] ?? null]) ?>
  <?php if (!$isHome): ?><?= view('admin/_field', ['name' => 'lead_text', 'label' => 'Đoạn dẫn', 'type' => 'textarea', 'value' => $page['lead_text'], 'help' => 'Một hai câu hiện ngay dưới tiêu đề. Có thể để trống.']) ?><?php endif ?>
  <?= view('admin/_field', ['name' => 'body', 'label' => 'Nội dung', 'type' => 'html', 'value' => $page['body'], 'help' => 'Dùng “Tiêu đề mục” cho các phần chính. Chúng tự tạo mục lục bên trái trang.']) ?>
  <?= view('admin/_field', ['name' => 'meta_description', 'label' => 'Mô tả cho Google', 'type' => 'textarea', 'rows' => 2, 'value' => $page['meta_description'], 'help' => 'Để trống thì dùng đoạn dẫn.']) ?>
  <?php if (can('pages.manage')): ?>
  <fieldset><legend>Địa chỉ và menu</legend>
    <?php if (!$page['is_system']): ?><?= view('admin/_field', ['name' => 'slug', 'label' => 'Địa chỉ trang', 'value' => $page['slug'], 'max' => 120, 'error' => $errors['slug'] ?? null, 'help' => 'Ví dụ: call-for-papers. Để trống thì tạo từ tiêu đề. Đổi địa chỉ sẽ làm hỏng các liên kết cũ.']) ?><?php endif ?>
    <?= view('admin/_field', ['name' => 'nav_label', 'label' => 'Tên trên menu', 'value' => $page['nav_label'], 'max' => 80, 'help' => 'Để trống thì dùng tiêu đề.']) ?>
    <?php if (!$isHome): ?>
    <?= view('admin/_field', ['name' => 'nav_group', 'label' => 'Nhóm menu', 'value' => $page['nav_group'], 'max' => 80, 'suggestions' => $groups, 'help' => 'Các trang cùng nhóm nằm chung một menu xổ xuống. Chọn nhóm có sẵn, gõ tên mới để tạo nhóm, hoặc để trống để trang nằm ngoài cùng.']) ?>
    <?= view('admin/_field', ['name' => 'in_nav', 'label' => 'Hiện trên menu', 'type' => 'bool', 'value' => $page['in_nav']]) ?>
    <?= view('admin/_field', ['name' => 'is_published', 'label' => 'Hiển thị công khai', 'type' => 'bool', 'value' => $page['is_published']]) ?>
    <?php endif ?>
  </fieldset>
  <?php endif ?>
</form>
<div class="actions">
  <button class="btn btn-main" type="submit" form="page-form">Lưu trang</button>
  <?php if ($page['id'] && !$page['is_system'] && can('pages.manage')): ?>
  <form method="post" action="<?= e(url("/admin/pages/{$page['id']}/delete")) ?>" data-confirm="Xóa trang này? Không thể hoàn tác."><?= csrf_field() ?><button class="btn btn-danger" type="submit">Xóa trang</button></form>
  <?php endif ?>
</div>
<?php if ($revisions): ?>
<section class="panel-box"><h2>Các bản trước</h2>
  <table class="list"><tbody>
  <?php foreach ($revisions as $r): ?><tr><td><?= e(vn_datetime($r['created_at'])) ?></td><td><?= e($r['editor'] ?? 'Nội dung ban đầu') ?></td><td><a href="<?= e(url("/admin/pages/{$page['id']}/revisions/{$r['id']}")) ?>">Xem và khôi phục</a></td></tr><?php endforeach ?>
  </tbody></table>
</section>
<?php endif ?>
