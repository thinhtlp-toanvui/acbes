<h1><?= e($title) ?></h1>
<?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
<form class="form" method="post" id="role-form"><?= csrf_field() ?>
  <?= view('admin/_field', ['name' => 'name', 'label' => 'Tên vai trò', 'value' => $role['name'], 'required' => true, 'max' => 100]) ?>
  <?= view('admin/_field', ['name' => 'description', 'label' => 'Mô tả', 'value' => $role['description'], 'max' => 255]) ?>
  <fieldset><legend>Người có vai trò này được phép</legend>
    <?php foreach ($permissions as $key => [$label, $help]): ?><label class="check role"><input type="checkbox" name="permissions[]" value="<?= e($key) ?>"<?= in_array($key, $role['permissions'], true) ? ' checked' : '' ?>> <span><strong><?= e($label) ?></strong><br><?= e($help) ?></span></label><?php endforeach ?>
  </fieldset>
</form>
<div class="actions"><button class="btn btn-main" type="submit" form="role-form">Lưu vai trò</button> <a class="btn" href="<?= e(url('/admin/roles')) ?>">Hủy</a>
<?php if ($role['id']): ?><form method="post" action="<?= e(url("/admin/roles/{$role['id']}/delete")) ?>" data-confirm="Xóa vai trò này? Không thể hoàn tác."><?= csrf_field() ?><button class="btn btn-danger" type="submit">Xóa vai trò</button></form><?php endif ?></div>
