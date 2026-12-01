<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';

// READ, with search. "!" escapes the LIKE wildcards typed by the user.
$search = input($_GET, 'q');
$like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
$items = query(
    "SELECT * FROM equipment WHERE name LIKE ? ESCAPE '!' OR category LIKE ? ESCAPE '!' ORDER BY name",
    [$like, $like]
)->fetchAll();

$tabs = ['all' => 'All', 'equipment' => 'Equipment', 'tools' => 'Tools', 'components' => 'Components'];
$type = isset($tabs[input($_GET, 'type')]) ? input($_GET, 'type') : 'all';
if ($type !== 'all') {
    $items = array_filter($items, fn ($item) => resource_type($item['category']) === $type);
}

page_header('Resources');
?>
<div class="topline">
  <?php heading('cube', 'Resources', 'View and borrow available resources.'); ?>
  <form method="get" class="search" role="search">
    <?= icon('search') ?>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search resources..." aria-label="Search resources">
    <input type="hidden" name="type" value="<?= $type ?>">
  </form>
</div>

<div class="toolbar">
  <nav class="tabs" aria-label="Resource type">
    <?php foreach ($tabs as $key => $label): ?>
      <a href="equipment?<?= e(http_build_query(['type' => $key, 'q' => $search])) ?>" <?= $key === $type ? 'aria-current="true"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($isAdmin): ?><a class="button" href="equipment-form"><?= icon('plus') ?> Add Resource</a><?php endif; ?>
</div>

<ul class="list">
  <?php foreach ($items as $item):
      $available = (int) $item['available'];
      $quantity  = (int) $item['quantity'];
      [$state, $label] = match (true) {
          $available === 0 => ['out', 'Out of Stock'],
          $available < $quantity && $available <= max(2, (int) ($quantity * 0.3)) => ['limited', 'Limited Stock'],
          default => ['ok', 'Available'],
      }; ?>
  <li class="card resource">
    <?= resource_picture($item['name'], $item['category']) ?>
    <div class="main">
      <strong><?= e($item['name']) ?></strong>
      <span class="note"><?= e($item['description']) ?></span>
    </div>
    <p class="stock <?= $state ?>"><?= $label ?><small><?= "$available of $quantity left" ?></small></p>
    <div class="actions">
      <?php if ($isAdmin): ?>
        <a class="button secondary" href="equipment-form?id=<?= (int) $item['id'] ?>">Edit</a>
        <form method="post" action="equipment-delete" onsubmit="return confirm('Delete this item?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
          <button class="danger">Delete</button>
        </form>
      <?php elseif ($available > 0): ?>
        <details>
          <summary class="button">Borrow</summary>
          <form method="post" action="borrow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <label>Return by
              <input type="date" name="due_date" required
                     min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+14 days')) ?>">
            </label>
            <button>Confirm borrow</button>
          </form>
        </details>
      <?php else: ?>
        <button disabled>Borrow</button>
      <?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php if (!$items): ?><p class="empty">No resources found. Try another search or tab.</p><?php endif; ?>
<?php page_footer();
