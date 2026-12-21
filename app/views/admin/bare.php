<!DOCTYPE html>
<html lang="vi">
<head><?= view('admin/_assets', ['title' => $title]) ?></head>
<body class="bare">
<main class="bare-box">
<?= view('admin/_flash') ?>
<?= $content ?>
</main>
</body>
</html>
