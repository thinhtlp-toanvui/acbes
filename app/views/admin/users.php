<div class="head"><h1>Người dùng</h1><a class="btn btn-main" href="<?= e(url('/admin/users/new')) ?>">Thêm người dùng</a></div>
<div class="table-wrap"><table class="list"><thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th>Đăng nhập gần nhất</th></tr></thead><tbody>
<?php foreach ($users as $u): $can = (int) $u['id'] === App\Auth::id() || App\Auth::canGrantRole((int) $u['role_id']); ?>
<tr><td><?php if ($can): ?><a href="<?= e(url("/admin/users/{$u['id']}")) ?>"><?= e($u['name']) ?></a><?php else: ?><?= e($u['name']) ?><?php endif ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role_name']) ?></td><td><?= $u['is_active'] ? 'Hoạt động' : '<strong>Đã khóa</strong>' ?></td><td><?= e(vn_datetime($u['last_login_at']) ?: 'Chưa đăng nhập') ?></td></tr>
<?php endforeach ?></tbody></table></div>
