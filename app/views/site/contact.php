<?php
/** @var array $page @var string $body @var array $form @var array $errors @var bool $sent */
$field = static function (string $name, string $label, string $type = 'text', array $extra = []) use ($form, $errors): void {
    $error = $errors[$name] ?? null; ?>
    <div class="field">
      <label for="f-<?= $name ?>"><?= e($label) ?></label>
      <?php if ($type === 'textarea'): ?>
      <textarea id="f-<?= $name ?>" name="<?= $name ?>" rows="7" maxlength="5000" required<?= $error ? " aria-invalid=\"true\" aria-describedby=\"e-$name\"" : '' ?>><?= e($form[$name] ?? '') ?></textarea>
      <?php else: ?>
      <input id="f-<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= e($form[$name] ?? '') ?>"<?= isset($extra['autocomplete']) ? " autocomplete=\"{$extra['autocomplete']}\"" : '' ?><?= empty($extra['optional']) ? ' required' : '' ?><?= $error ? " aria-invalid=\"true\" aria-describedby=\"e-$name\"" : '' ?>>
      <?php endif ?>
      <?php if ($error): ?><p class="field-error" id="e-<?= $name ?>"><?= e($error) ?></p><?php endif ?>
    </div>
<?php }; ?>
<?= view('site/_head', ['page' => $page]) ?>
<div class="wrap page-body contact-grid">
  <div class="prose"><?= $body ?></div>
  <?php if ($sent): ?>
  <div class="form-sent" role="status">
    <h2>Message sent</h2>
    <p>The organizing team will reply by email. <a href="<?= e(url('/contact')) ?>">Send another message</a></p>
  </div>
  <?php else: ?>
  <form class="contact-form" method="post" action="<?= e(url('/contact')) ?>">
    <h2>Write to the organizing team</h2>
    <?php if ($errors): ?><p class="form-error" role="alert">Your message was not sent. Check the marked fields.</p><?php endif ?>
    <?= csrf_field() ?>
    <div class="trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <?php $field('name', 'Name', 'text', ['autocomplete' => 'name']) ?>
    <?php $field('email', 'Email', 'email', ['autocomplete' => 'email']) ?>
    <?php $field('paper_id', 'Paper ID (if you have one)', 'text', ['optional' => true]) ?>
    <?php $field('subject', 'Subject') ?>
    <?php $field('message', 'Message', 'textarea') ?>
    <button class="button" type="submit">Send message</button>
  </form>
  <?php endif ?>
</div>
