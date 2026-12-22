<div class="head"><h1>Trang</h1><?php if (can('pages.manage')): ?><a class="btn btn-main" href="<?= e(url('/admin/pages/new')) ?>">Thêm trang</a><?php endif ?></div>
<?php if (can('pages.manage')): ?><p>Thứ tự ở đây cũng là thứ tự trên menu. Kéo hàng hoặc dùng nút mũi tên để đổi. Để chuyển một trang sang nhóm menu khác, mở trang đó và sửa “Nhóm menu”.</p><?php endif ?>
<div class="table-wrap"><table class="list"<?= can('pages.manage') ? ' data-sort="' . e(url('/admin/pages/sort')) . '"' : '' ?>>
  <thead><tr><?php if (can('pages.manage')): ?><th>Thứ tự</th><?php endif ?><th>Tiêu đề</th><th>Địa chỉ</th><th>Nhóm menu</th><th>Trạng thái</th><th>Sửa lần cuối</th></tr></thead>
  <tbody>
  <?php foreach ($pages as $p): $href = $p['slug'] === 'home' ? '/' : '/' . $p['slug']; ?>
  <tr data-id="<?= $p['id'] ?>">
    <?php if (can('pages.manage')): ?><td class="movers"><button type="button" data-move="-1" aria-label="Đưa <?= e($p['title']) ?> lên">↑</button><button type="button" data-move="1" aria-label="Đưa <?= e($p['title']) ?> xuống">↓</button></td><?php endif ?>
    <td><a href="<?= e(url("/admin/pages/{$p['id']}")) ?>"><?= e($p['title']) ?></a></td>
    <td><a class="quiet" href="<?= e(url($href)) ?>" target="_blank" rel="noopener"><?= e($href) ?></a></td>
    <td><?= $p['in_nav'] ? e($p['nav_group'] ?: 'Ngoài cùng') : '<span class="quiet">Không hiện</span>' ?></td>
    <td><?= $p['is_published'] ? 'Công khai' : '<strong>Bản nháp</strong>' ?></td>
    <td><?= e(vn_datetime($p['updated_at'])) ?><?= $p['editor'] ? '<br><span class="quiet">' . e($p['editor']) . '</span>' : '' ?></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
