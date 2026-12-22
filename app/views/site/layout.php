<?php
/** @var string $content @var string $title @var ?array $page */
use App\Controllers\SiteController;
use App\Kernel;

$path ??= null;
$isHome = ($page['slug'] ?? '') === 'home';
$description = $description ?? ($page['meta_description'] ?? '') ?: (($page['lead_text'] ?? '') ?: setting('meta_description'));
$pageTitle = $isHome ? setting('site_name') . ': ' . setting('conference_title') : $title . ' | ' . setting('site_name');
$canonical = $page ? absolute_url($path ?? ($isHome ? '/' : '/' . $page['slug'])) : null;
// Copies on a local machine run over plain HTTP, so their visits never reach the real statistics.
$analytics = Kernel::isHttps() ? setting('ga_measurement_id') : '';
if ($analytics) {
    Kernel::contentPolicy(analytics: true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if ($canonical): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php endif ?>
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta name="theme-color" content="#00424a">
<?php if (setting('logo_main')): ?><link rel="icon" href="<?= e(asset(setting('logo_main'))) ?>"><?php endif ?>
<link rel="stylesheet" href="<?= e(asset('assets/css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/content.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
<?php if ($analytics): ?>
<script src="<?= e(asset('assets/js/analytics.js')) ?>" data-id="<?= e($analytics) ?>" defer></script>
<script src="https://www.googletagmanager.com/gtag/js?id=<?= e($analytics) ?>" async></script>
<?php endif ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap masthead">
    <a class="brand" href="<?= e(url('/')) ?>">
      <?php if (setting('logo_main')): ?><img src="<?= e(asset(setting('logo_main'))) ?>" alt="<?= e(setting('site_name')) ?>, home"><?php else: ?><strong><?= e(setting('site_name')) ?></strong><?php endif ?>
    </a>
    <div class="partners">
      <?php foreach (['logo_partner_1' => 'UEH University', 'logo_partner_2' => 'JABES'] as $logo => $alt): if (setting($logo)): ?>
      <img src="<?= e(asset(setting($logo))) ?>" alt="<?= e($alt) ?>">
      <?php endif; endforeach ?>
    </div>
    <?php if (setting('submission_url')): ?><a class="button button-small masthead-cta" href="<?= e(setting('submission_url')) ?>">Submit a paper</a><?php endif ?>
    <button class="menu-button" type="button" aria-expanded="false" aria-controls="site-nav">Menu</button>
  </div>
  <nav class="site-nav" id="site-nav" aria-label="Main">
    <ul class="wrap">
      <?php
      $link = static function (array $item) use ($page, $path): void {
          $current = ($page['slug'] ?? '') === $item['slug'];
          $mark = isset($path) ? 'true' : 'page'; ?>
          <li><a href="<?= e(url($item['slug'] === 'home' ? '/' : $item['slug'])) ?>"<?= $current ? " aria-current=\"$mark\"" : '' ?>><?= e($item['nav_label'] ?: $item['title']) ?></a></li>
      <?php };
      foreach (SiteController::nav() as $i => $entry):
          if ($entry['group'] === ''): $link($entry['pages'][0]); continue; endif;
          $inside = in_array($page['slug'] ?? '', array_column($entry['pages'], 'slug'), true); ?>
      <li class="nav-group<?= $inside ? ' is-current' : '' ?>">
        <button type="button" aria-expanded="false" aria-controls="nav-group-<?= $i ?>"><?= e($entry['group']) ?></button>
        <ul id="nav-group-<?= $i ?>"><?php foreach ($entry['pages'] as $item) { $link($item); } ?></ul>
      </li>
      <?php endforeach ?>
    </ul>
  </nav>
</header>
<main id="main">
<?= $content ?>
</main>
<footer class="site-footer">
  <div class="wrap footer-grid">
    <div>
      <p class="footer-name"><?= e(setting('site_name')) ?></p>
      <ul>
        <?php foreach (['hero_dates' => 'calendar', 'hero_location' => 'pin'] as $key => $icon): if (setting($key)): ?>
        <li><span><?= icon($icon) ?><span><?= e(setting($key)) ?></span></span></li>
        <?php endif; endforeach ?>
      </ul>
    </div>
    <p class="footer-about"><?= nl2br(e(setting('footer_text'))) ?></p>
    <ul>
      <li><a href="mailto:<?= e(setting('contact_email')) ?>"><?= icon('mail') ?><?= e(setting('contact_email')) ?></a></li>
      <?php foreach (['submission_url' => ['submit', 'ACBES submission portal'], 'journal_url' => ['web', 'JABES on Emerald'], 'facebook_url' => ['facebook', 'Facebook'], 'linkedin_url' => ['linkedin', 'LinkedIn']] as $key => [$icon, $label]): if (setting($key)): ?>
      <li><a href="<?= e(setting($key)) ?>"><?= icon($icon) ?><?= $label ?></a></li>
      <?php endif; endforeach ?>
    </ul>
  </div>
</footer>
</body>
</html>
