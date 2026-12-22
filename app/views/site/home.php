<?php
/** @var array $speakers @var array $dates @var array $editions @var string $body */
$today = new DateTimeImmutable('today');
$nextId = null;
foreach ($dates as $date) {
    if (new DateTimeImmutable($date['date_end'] ?: $date['date_start']) >= $today) {
        $nextId = $date['id'];
        break;
    }
}
// Column widths follow the real gaps between dates, with a floor so labels still fit.
$columns = [];
foreach ($dates as $i => $date) {
    $gap = isset($dates[$i + 1]) ? (new DateTimeImmutable($date['date_start']))->diff(new DateTimeImmutable($dates[$i + 1]['date_start']))->days : 14;
    $columns[] = 'minmax(0,' . min(40, max(11, $gap)) . 'fr)';
}
?>
<section class="hero<?= $speakers ? '' : ' hero-plain' ?>">
  <div class="hero-intro">
    <h1><?= e(setting('site_name')) ?></h1>
    <p class="hero-title"><?= e(setting('conference_title')) ?></p>
    <p class="hero-when"><strong><?= e(setting('hero_dates')) ?></strong><br><?= e(setting('hero_location')) ?></p>
    <?php if (setting('submission_url') && setting('hero_cta_label')): ?>
    <p class="hero-action"><a class="button" href="<?= e(setting('submission_url')) ?>"><?= e(setting('hero_cta_label')) ?></a>
      <?php if (setting('hero_cta_note')): ?><span><?= e(setting('hero_cta_note')) ?></span><?php endif ?></p>
    <?php endif ?>
  </div>
  <?php if ($speakers): ?>
  <div class="hero-speakers">
    <div class="lineup-head">
      <h2><?= e(setting('hero_speaker_title')) ?></h2>
      <?php if (setting('hero_speaker_note')): ?><p><?= e(setting('hero_speaker_note')) ?></p><?php endif ?>
      <button class="lineup-pause" type="button" hidden>Pause</button>
    </div>
    <div class="slides" id="slides">
      <?php foreach ($speakers as $i => $s): ?>
      <article class="slide<?= $i === 0 ? ' is-open' : '' ?>">
        <div class="slide-photo">
          <?php if ($s['photo']): ?>
          <img class="focus-<?= e($s['photo_focus']) ?>" src="<?= e(asset($s['photo'])) ?>" alt="Portrait of <?= e($s['name']) ?>">
          <?php else: ?>
          <span class="initials" aria-hidden="true"><?= e(initials($s['name'])) ?></span>
          <?php endif ?>
        </div>
        <div class="slide-text">
          <h3><?= e($s['name']) ?></h3>
          <?php if ($s['highlight']): ?><p class="slide-highlight"><?= e($s['highlight']) ?></p><?php endif ?>
          <p><?= e($s['affiliation']) ?></p>
          <a href="<?= e(url('/keynote-speakers') . '#' . slugify($s['name'])) ?>">Read biography<span class="sr-only"> of <?= e($s['name']) ?></span></a>
        </div>
      </article>
      <?php endforeach ?>
    </div>
    <?php if (count($speakers) > 1): ?>
    <ul class="lineup" data-lineup>
      <?php foreach ($speakers as $i => $s): ?>
      <li><button type="button" aria-controls="slides"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
        <?php if ($s['photo']): ?>
        <img class="focus-<?= e($s['photo_focus']) ?>" src="<?= e(asset($s['photo'])) ?>" alt="">
        <?php else: ?>
        <span class="initials" aria-hidden="true"><?= e(initials($s['name'])) ?></span>
        <?php endif ?>
        <span class="lineup-name"><?= e($s['name']) ?></span>
      </button></li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
  </div>
  <?php endif ?>
</section>

<?php if ($dates): ?>
<section class="section wrap" aria-labelledby="dates-title">
  <h2 class="section-title" id="dates-title"><?= e(setting('home_dates_title')) ?></h2>
  <ol class="timeline" style="--columns: <?= e(implode(' ', $columns)) ?>">
    <?php foreach ($dates as $date):
        $start = new DateTimeImmutable($date['date_start']);
        $past = new DateTimeImmutable($date['date_end'] ?: $date['date_start']) < $today;
        $isNext = $date['id'] === $nextId;
        $days = $today < $start ? $today->diff($start)->days : 0; ?>
    <li class="<?= $isNext ? 'is-next' : ($past ? 'is-past' : '') ?>">
      <time datetime="<?= e($date['date_start']) ?>"><?= e(date_range($date['date_start'], $date['date_end'])) ?></time>
      <span class="timeline-label"><?= e($date['label']) ?></span>
      <?php if ($date['note']): ?><span class="timeline-note"><?= e($date['note']) ?></span><?php endif ?>
      <?php if ($isNext): ?><span class="timeline-left"><?= $days === 0 ? 'Today' : ($days === 1 ? '1 day left' : "$days days left") ?></span><?php endif ?>
    </li>
    <?php endforeach ?>
  </ol>
</section>
<?php endif ?>

<section class="section section-tint">
  <div class="wrap about">
    <h2 class="section-title"><?= e(setting('home_about_title')) ?></h2>
    <div class="prose"><?= $body ?></div>
  </div>
</section>

<?php if ($editions): ?>
<section class="section wrap editions" aria-labelledby="editions-title">
  <h2 class="section-title" id="editions-title"><?= e(setting('home_editions_title')) ?></h2>
  <div class="table-scroll" tabindex="0" role="region" aria-labelledby="editions-title">
    <table>
      <thead><tr><th scope="col">Edition</th><th scope="col">Submissions</th><th scope="col">Countries and territories</th><th scope="col">Papers accepted</th></tr></thead>
      <tbody>
      <?php foreach ($editions as $row): ?>
        <tr><th scope="row"><?php if ($editionsPage): ?><a href="<?= e(url($editionsPage . '/' . slugify($row['name']))) ?>"><?= e($row['name']) ?></a><?php else: ?><?= e($row['name']) ?><?php endif ?></th><td><?= e($row['submissions']) ?></td><td><?= e($row['countries']) ?></td><td><?= e($row['accepted']) ?></td></tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif ?>
