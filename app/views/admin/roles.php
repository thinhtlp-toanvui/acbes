<div class="head"><h1>Vai trò và quyền</h1><?php if (App\Auth::isSuper()): ?><a class="btn btn-main" href="<?= e(url('/admin/roles/new')) ?>">Thêm vai trò</a><?php endif ?></div>
<?php if (!App\Auth::isSuper()): ?><p class="note">Chỉ quản trị viên cao nhất được thay đổi vai trò.</p><?php endif ?>
<div class="table-wrap"><table class="list matrix">
  <thead><tr><th>Quyền</th><?php foreach ($roles as $r): ?><th><?php if (App\Auth::isSuper() && !$r['is_super']): ?><a href="<?= e(url("/admin/roles/{$r['id']}")) ?>"><?= e($r['name']) ?></a><?php else: ?><?= e($r['name']) ?><?php endif ?><br><span class="quiet"><?= $r['members'] ?> người</span></th><?php endforeach ?></tr></thead>
  <tbody><?php foreach ($permissions as $key => [$label]): ?><tr><th scope="row"><?= e($label) ?></th><?php foreach ($roles as $r): ?><td><?= in_array($key, $r['permissions'], true) ? '<strong>Có</strong>' : '<span class="quiet">Không</span>' ?></td><?php endforeach ?></tr><?php endforeach ?></tbody>
</table></div>
