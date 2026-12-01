<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();

// Each user sees only their own activities.
$rows = query('SELECT * FROM activities WHERE user_id = ? ORDER BY due_at', [$user['id']])->fetchAll();

$groups = ['Overdue' => [], 'Ongoing' => [], 'Upcoming' => [], 'Completed' => []];
foreach ($rows as $row) {
    $groups[activity_info($row)['status']][] = $row;
}
$tabs = ['all' => 'All', 'ongoing' => 'Ongoing', 'upcoming' => 'Upcoming', 'completed' => 'Completed'];
$show = isset($tabs[input($_GET, 'show')]) ? input($_GET, 'show') : 'all';
$wanted = match ($show) {
    'ongoing'   => ['Overdue', 'Ongoing'],
    'upcoming'  => ['Upcoming'],
    'completed' => ['Completed'],
    default     => array_keys($groups),
};
$visible = array_filter(array_intersect_key($groups, array_flip($wanted)));

page_header('Activities');
heading('calendar', 'Activities', 'Keep track of your activities and due dates.',
    '<a class="button" href="activity-form">' . icon('plus') . ' New Activity</a>');
?>
<nav class="tabs" aria-label="Activity status">
  <?php foreach ($tabs as $key => $label): ?>
    <a href="activities?show=<?= $key ?>" <?= $key === $show ? 'aria-current="true"' : '' ?>><?= $label ?></a>
  <?php endforeach; ?>
</nav>

<?php foreach ($visible as $label => $list): ?>
  <h2 class="group <?= strtolower($label) ?>"><?= $label ?></h2>
  <ul class="list"><?php foreach ($list as $a) activity_card($a); ?></ul>
<?php endforeach; ?>

<?php if (!$visible): ?>
  <p class="empty"><?= $rows ? 'No activities in this tab.' : 'No activities yet. Add one with its due date to get reminders.' ?></p>
<?php endif; ?>
<?php page_footer();
