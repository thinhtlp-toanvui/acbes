<?php
/** One form field. @var string $name @var string $label @var string $type @var mixed $value @var ?string $error @var ?string $help */
$type ??= 'text';
$error ??= null;
$help ??= '';
$value ??= '';
$describe = ($help ? "h-$name " : '') . ($error ? "e-$name" : '');
$attributes = "id=\"$name\" name=\"$name\"" . ($describe ? ' aria-describedby="' . trim($describe) . '"' : '') . ($error ? ' aria-invalid="true"' : '') . (!empty($required) ? ' required' : '');
?>
<div class="field field-<?= e($type) ?>">
<?php if ($type === 'bool'): ?>
  <label class="check"><input type="checkbox" <?= $attributes ?> value="1"<?= $value ? ' checked' : '' ?>> <?= e($label) ?></label>
<?php else: ?>
  <label for="<?= e($name) ?>"><?= e($label) ?></label>
  <?php if ($type === 'textarea'): ?>
  <textarea <?= $attributes ?> rows="<?= (int) ($rows ?? 3) ?>"><?= e($value) ?></textarea>
  <?php elseif ($type === 'html'): ?>
  <textarea <?= $attributes ?> rows="16" data-editor><?= e(App\Html::show((string) $value)) ?></textarea>
  <?php elseif ($type === 'select'): ?>
  <select <?= $attributes ?>>
    <?php if (!empty($required) && !isset($options[$value])): ?><option value="">Chọn…</option><?php endif ?>
    <?php foreach ($options as $key => $text): ?><option value="<?= e($key) ?>"<?= (string) $key === (string) $value ? ' selected' : '' ?>><?= e($text) ?></option><?php endforeach ?>
  </select>
  <?php elseif ($type === 'image'): ?>
  <div class="image-field">
    <?php if ($value): ?><img src="<?= e(asset($value)) ?>" alt="Ảnh hiện tại"><?php endif ?>
    <div>
      <input type="file" <?= $attributes ?> accept="image/jpeg,image/png,image/webp,image/gif">
      <?php if ($value): ?><label class="check"><input type="checkbox" name="<?= e($name) ?>_remove" value="1"> Bỏ ảnh hiện tại</label><?php endif ?>
    </div>
  </div>
  <?php else: ?>
  <input type="<?= e($type) ?>" <?= $attributes ?> value="<?= e($value) ?>"<?= isset($max) ? ' maxlength="' . (int) $max . '"' : '' ?><?= isset($autocomplete) ? ' autocomplete="' . e($autocomplete) . '"' : '' ?>>
  <?php endif ?>
<?php endif ?>
  <?php if ($help): ?><p class="help" id="h-<?= e($name) ?>"><?= e($help) ?></p><?php endif ?>
  <?php if ($error): ?><p class="error" id="e-<?= e($name) ?>"><?= e($error) ?></p><?php endif ?>
</div>
