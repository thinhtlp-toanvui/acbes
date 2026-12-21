<nav class="tabs" aria-label="Email">
<?php foreach (['/admin/mail' => 'Máy chủ SMTP', '/admin/mail/templates' => 'Mẫu email', '/admin/mail/log' => 'Nhật ký gửi'] as $href => $label): ?>
<a href="<?= e(url($href)) ?>"<?= $current === $href ? ' aria-current="true"' : '' ?>><?= $label ?></a>
<?php endforeach ?>
</nav>
