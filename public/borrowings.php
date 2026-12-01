<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';

$sql = 'SELECT b.*, u.full_name, q.name AS item_name
        FROM borrowings b
        JOIN users u ON u.id = b.user_id
        JOIN equipment q ON q.id = b.equipment_id';
// Students see only their own records.
$rows = query(
    $sql . ($isAdmin ? '' : ' WHERE b.user_id = ?') . ' ORDER BY b.id DESC',
    $isAdmin ? [] : [$user['id']]
)->fetchAll();

$today = date('Y-m-d');
$out = $overdue = 0;
foreach ($rows as $r) {
    if (!$r['returned_at']) {
        $out++;
        if ($r['due_date'] < $today) $overdue++;
    }
}
$day = fn (string $value): string => date('M j, Y', strtotime($value));

page_header('Borrowings');
heading('box', $isAdmin ? 'All Borrowings' : 'My Borrowings', "$out not yet returned, $overdue past the due date.");
?>
<?php if (!$rows): ?>
  <p class="empty">No records yet. <?= $isAdmin ? '' : '<a href="equipment">Borrow your first item</a>.' ?></p>
<?php else: ?>
<table class="card log">
  <thead>
    <tr><?php if ($isAdmin): ?><th>Student</th><?php endif; ?><th>Item</th><th>Borrowed</th><th>Due</th><th>Status</th><?php if ($isAdmin): ?><th><span class="sr-only">Action</span></th><?php endif; ?></tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r):
      $status = $r['returned_at'] ? 'Returned' : ($r['due_date'] < $today ? 'Overdue' : 'Borrowed'); ?>
    <tr class="<?= strtolower($status) ?>">
      <?php if ($isAdmin): ?><td data-label="Student"><?= e($r['full_name']) ?></td><?php endif; ?>
      <td data-label="Item"><?= e($r['item_name']) ?></td>
      <td data-label="Borrowed"><?= e($day($r['borrowed_at'])) ?></td>
      <td data-label="Due"><?= e($day($r['due_date'])) ?></td>
      <td data-label="Status"><span class="status"><?= $status ?></span></td>
      <?php if ($isAdmin): ?>
      <td class="row-action">
        <?php if (!$r['returned_at']): ?>
          <form method="post" action="return">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button class="secondary">Mark returned</button>
          </form>
        <?php endif; ?>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php page_footer();
