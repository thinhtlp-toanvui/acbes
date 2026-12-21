<?php /** @var int $status @var string $detail @var bool $admin */
[$heading, $text] = $admin ? match ($status) {
    403 => ['Bạn không có quyền mở trang này', $detail ?: 'Hãy nhờ quản trị viên cao nhất cấp thêm quyền nếu bạn cần.'],
    404 => ['Không tìm thấy trang', 'Mục này có thể đã bị xóa.'],
    413 => ['Tệp quá lớn', 'Máy chủ không nhận tệp có dung lượng này. Hãy chọn tệp nhỏ hơn.'],
    419 => ['Biểu mẫu đã hết hạn', 'Hãy quay lại, tải lại trang rồi gửi lại.'],
    default => ['Website gặp lỗi', 'Lỗi đã được ghi vào storage/logs/php-error.log.'],
} : ['Something went wrong', 'The website could not complete this request. Please try again in a few minutes.']; ?>
<!DOCTYPE html>
<html lang="<?= $admin ? 'vi' : 'en' ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($heading) ?></title>
<link rel="stylesheet" href="<?= e(asset('assets/css/fonts.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/content.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>"></head>
<body class="bare"><main class="bare-box"><h1><?= e($heading) ?></h1><p><?= e($text) ?></p>
<?php if ($detail && $status === 500): ?><pre><?= e($detail) ?></pre><?php endif ?>
<p><a href="<?= e(url($admin ? '/admin' : '/')) ?>"><?= $admin ? 'Về trang tổng quan' : 'Go to the home page' ?></a></p></main></body></html>
