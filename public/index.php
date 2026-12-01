<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';

$unfinished = query(
    'SELECT * FROM activities WHERE user_id = ? AND completed_at IS NULL ORDER BY due_at',
    [$user['id']]
)->fetchAll();
$alerts = activity_alerts((int) $user['id']);

// Admins see every item that is still out; students see their own.
$loans = query(
    'SELECT b.due_date, q.name AS item_name, u.full_name
     FROM borrowings b JOIN equipment q ON q.id = b.equipment_id JOIN users u ON u.id = b.user_id
     WHERE b.returned_at IS NULL' . ($isAdmin ? '' : ' AND b.user_id = ?') . ' ORDER BY b.due_date',
    $isAdmin ? [] : [$user['id']]
)->fetchAll();
$available = (int) query('SELECT COALESCE(SUM(available), 0) FROM equipment')->fetchColumn();

page_header('Home', 'home');
?>
<div class="hero">
  <img src="img/campus.jpg" alt="Campus buildings and basketball court">
  <div>
    <h1>Hello, <?= e(explode(' ', $user['full_name'])[0]) ?></h1>
    <p><?= date('l, F j') ?></p>
  </div>
</div>

<?php if (array_sum($alerts) > 0): ?>
  <p class="flash reminder">
    Unfinished activities: <?= $alerts['overdue'] ?> overdue, <?= $alerts['soon'] ?> due soon.
    <a href="activities?show=ongoing">View them</a>
  </p>
<?php endif; ?>

<div class="stats">
  <a class="card" href="activities"><strong><?= count($unfinished) ?></strong> Unfinished activities</a>
  <a class="card" href="borrowings"><strong><?= count($loans) ?></strong> <?= $isAdmin ? 'Items out on loan' : 'Items you are borrowing' ?></a>
  <a class="card" href="equipment"><strong><?= $available ?></strong> Units ready to borrow</a>
</div>

<h2>Next activities</h2>
<?php if ($unfinished): ?>
  <ul class="list"><?php foreach (array_slice($unfinished, 0, 3) as $a) activity_card($a); ?></ul>
<?php else: ?>
  <p class="empty">Nothing pending. <a href="activity-form">Add an activity</a> to get reminders.</p>
<?php endif; ?>

<h2><?= $isAdmin ? 'Items out on loan' : 'Your borrowed items' ?></h2>
<?php if ($loans): ?>
  <ul class="list">
    <?php foreach (array_slice($loans, 0, 5) as $loan): $late = $loan['due_date'] < date('Y-m-d'); ?>
      <li class="card loan">
        <strong><?= e($loan['item_name']) ?></strong>
        <?php if ($isAdmin): ?><span><?= e($loan['full_name']) ?></span><?php endif; ?>
        <span class="badge <?= $late ? 'overdue' : 'ongoing' ?>"><?= $late ? 'Overdue since' : 'Return by' ?> <?= date('M j', strtotime($loan['due_date'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="empty">No items out right now. <a href="equipment">Browse resources</a>.</p>
<?php endif; ?>
<?php page_footer();
