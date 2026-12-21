<?php /** @var int $page @var int $total @var int $size */ $last = (int) ceil($total / $size); if ($last > 1): ?>
<nav class="pager" aria-label="Phân trang">
  <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Trang trước</a><?php endif ?>
  <span>Trang <?= $page ?> trên <?= $last ?></span>
  <?php if ($page < $last): ?><a href="?page=<?= $page + 1 ?>">Trang sau</a><?php endif ?>
</nav>
<?php endif ?>
