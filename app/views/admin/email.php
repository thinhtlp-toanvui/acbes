<?php /** @var string $text */
$html = preg_replace('~https?://[^\s<]+~', '<a href="$0" style="color:#005f69">$0</a>', nl2br(e($text))); ?>
<!DOCTYPE html>
<html><body style="margin:0;padding:24px;background:#dcedee;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;color:#17282b">
<div style="max-width:600px;margin:0 auto;background:#ffffff">
<div style="padding:18px 28px;background:#00424a;color:#ffffff;font-size:20px;font-weight:bold"><?= e(setting('site_name')) ?></div>
<div style="padding:28px"><?= $html ?></div>
<div style="padding:16px 28px;border-top:1px solid #b4d3d5;font-size:13px;color:#4a5e61"><?= e(setting('conference_title')) ?><br><?= e(setting('hero_dates')) ?>, <?= e(setting('hero_location')) ?></div>
</div></body></html>
