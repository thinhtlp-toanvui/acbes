<h1>Email SMTP</h1><?= view('admin/_mail-tabs', ['current' => '/admin/mail/templates']) ?>
<div class="table-wrap"><table class="list"><thead><tr><th>Mẫu</th><th>Tiêu đề email</th></tr></thead><tbody>
<?php foreach ($templates as $t): ?><tr><td><a href="<?= e(url("/admin/mail/templates/{$t['name']}")) ?>"><?= e($t['title']) ?></a></td><td><?= e($t['subject']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
