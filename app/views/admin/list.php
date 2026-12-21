<?php $sortable = !empty($resource['sortable']); $query = $filters ? "?filter=$current" : ''; $base = "/admin/list/{$resource['key']}"; ?>
<div class="head"><h1><?= e($resource['title']) ?></h1>
  <div><a class="btn" href="<?= e(url($resource['view'])) ?>" target="_blank" rel="noopener">Xem trên website</a> <a class="btn btn-main" href="<?= e(url("$base/new") . $query) ?>">Thêm <?= e($resource['one']) ?></a></div></div>
<?php if (!empty($resource['intro'])): ?><p><?= e($resource['intro']) ?></p><?php endif ?>
<?php if ($filters !== null): ?>
<nav class="tabs" aria-label="Lọc theo ban">
  <?php foreach ($filters as $id => $name): ?><a href="?filter=<?= $id ?>"<?= $id === $current ? ' aria-current="true"' : '' ?>><?= e($name) ?></a><?php endforeach ?>
  <a class="quiet" href="<?= e(url('/admin/list/committee-groups')) ?>">Sửa các ban</a>
</nav>
<?php endif ?>
<?php if (!$rows): ?>
<p class="note">Chưa có <?= e($resource['one']) ?> nào.</p>
<?php else: ?>
<div class="table-wrap"><table class="list"<?= $sortable ? ' data-sort="' . e(url("$base/sort")) . '"' : '' ?>>
  <thead><tr><?php if ($sortable): ?><th>Thứ tự</th><?php endif ?><?php foreach ($resource['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach ?><th><span class="sr-only">Thao tác</span></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $row): $name = $row['name'] ?? $row['label']; ?>
  <tr data-id="<?= $row['id'] ?>">
    <?php if ($sortable): ?><td class="movers"><button type="button" data-move="-1" aria-label="Đưa <?= e($name) ?> lên">↑</button><button type="button" data-move="1" aria-label="Đưa <?= e($name) ?> xuống">↓</button></td><?php endif ?>
    <?php foreach (array_keys($resource['columns']) as $column): $type = $resource['fields'][$column]['type']; ?>
    <td><?php
      if ($type === 'image') { echo $row[$column] ? '<img class="thumb" src="' . e(asset($row[$column])) . '" alt="">' : '<span class="quiet">Chưa có</span>'; }
      elseif ($type === 'bool') { echo $row[$column] ? 'Có' : 'Không'; }
      elseif ($type === 'date') { echo $row[$column] ? e((new DateTimeImmutable($row[$column]))->format('d/m/Y')) : ''; }
      elseif ($column === 'name' || $column === 'label') { echo '<a href="' . e(url("$base/{$row['id']}")) . '">' . e($row[$column]) . '</a>'; }
      else { echo e($row[$column]); }
    ?></td>
    <?php endforeach ?>
    <td class="right"><form method="post" action="<?= e(url("$base/{$row['id']}/delete")) ?>" data-confirm="Xóa <?= e($name) ?>? Không thể hoàn tác."><?= csrf_field() ?><button class="link danger" type="submit">Xóa<span class="sr-only"> <?= e($name) ?></span></button></form></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
