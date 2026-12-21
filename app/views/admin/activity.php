<h1>Nhật ký hoạt động</h1>
<p>200 hoạt động gần nhất.</p>
<div class="table-wrap"><table class="list"><thead><tr><th>Lúc</th><th>Người dùng</th><th>Hoạt động</th><th>Địa chỉ IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(vn_datetime($r['created_at'])) ?></td><td><?= e($r['user_name']) ?></td><td><?= e($r['action']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
