<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();

$id = (int) input($_GET, 'id');
$activity = ['title' => '', 'subject' => '', 'notes' => '', 'due_at' => '', 'remind_days' => 1];

if ($id) {
    // The user_id condition stops anyone from opening another student's activity.
    $activity = query('SELECT * FROM activities WHERE id = ? AND user_id = ?', [$id, $user['id']])->fetch();
    if (!$activity) {
        flash('Activity not found.', 'error');
        redirect('activities');
    }
}
$subjects = ['Logic Circuits', 'Digital Logic', 'Microprocessors', 'Embedded Systems', 'Data Structures and Algorithms',
    'Computer Networks', 'Programming', 'Electronics', 'Mathematics', 'Ethics', 'Other'];
if ($activity['subject'] !== '' && !in_array($activity['subject'], $subjects, true)) {
    $subjects[] = $activity['subject']; // keep subjects typed in the earlier version
}
$existing = $id ? $activity : null;
$oldDue  = $activity['due_at'] ? substr($activity['due_at'], 0, 10) : '';
$oldDays = (int) $activity['remind_days'];
$due     = $oldDue;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_with_csrf();
    foreach (['title', 'subject', 'notes'] as $field) {
        $activity[$field] = input($_POST, $field);
    }
    $due  = input($_POST, 'due_at');
    $days = (int) input($_POST, 'remind_days');
    $activity['remind_days'] = $days;
    $date = DateTime::createFromFormat('!Y-m-d', $due);
    $validDate = $date && $date->format('Y-m-d') === $due;
    $dueChanged = !$validDate || $due !== $oldDue;
    // An activity is due at the end of its day. An unchanged date keeps its saved time.
    if ($validDate) {
        $dueChanged ? $date->setTime(23, 59) : $date = new DateTime($existing['due_at']);
    }

    if ($activity['title'] === '' || mb_strlen($activity['title']) > 150) $errors[] = 'Title is required (up to 150 characters).';
    if (!in_array($activity['subject'], $subjects, true)) $errors[] = 'Select a subject.';
    if (mb_strlen($activity['notes']) > 500) $errors[] = 'Notes are too long (up to 500 characters).';
    if (!$validDate) $errors[] = 'Enter a due date.';
    elseif ($dueChanged && $due < date('Y-m-d')) $errors[] = 'The due date cannot be in the past.';
    if (!in_array($days, [1, 3, 7], true)) $errors[] = 'Choose when to be reminded.';

    if (!$errors) {
        $values = [
            $activity['title'], $activity['subject'], $activity['notes'],
            $date->format('Y-m-d H:i:s'), $days,
            (clone $date)->modify("-$days days")->format('Y-m-d H:i:s'),
        ];
        if (!$id) {
            query('INSERT INTO activities (title, subject, notes, due_at, remind_days, remind_at, user_id)
                   VALUES (?, ?, ?, ?, ?, ?, ?)', [...$values, $user['id']]);
            flash('Activity added.');
        } else {
            // A new schedule means a new reminder email.
            $reset = $dueChanged || $days !== $oldDays ? ', reminded_at = NULL' : '';
            query("UPDATE activities SET title = ?, subject = ?, notes = ?, due_at = ?, remind_days = ?,
                   remind_at = ?$reset WHERE id = ? AND user_id = ?", [...$values, $id, $user['id']]);
            flash('Activity updated.');
        }
        redirect('activities');
    }
}

page_header($id ? 'Edit activity' : 'Add activity', 'with-art');
heading($id ? 'task' : 'add', $id ? 'Edit Activity' : 'Add Activity',
    $id ? 'Update this activity or mark it as done.' : 'Create a new activity for your schedule.');
foreach ($errors as $err) echo '<p class="flash error">' . e($err) . '</p>';
?>
<div class="split">
  <div>
    <form method="post" class="card form">
      <?= csrf_field() ?>
      <label>Title * <input name="title" value="<?= e($activity['title']) ?>" maxlength="150" placeholder="e.g. Logic Circuit Experiment" required></label>
      <label>Subject *
        <select name="subject" required>
          <option value="">Select a subject</option>
          <?php foreach ($subjects as $subject): ?>
            <option <?= $activity['subject'] === $subject ? 'selected' : '' ?>><?= e($subject) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Due Date * <input type="date" name="due_at" value="<?= e($due) ?>" required></label>
      <label>Remind me
        <select name="remind_days">
          <?php foreach ([1 => '1 day before', 3 => '3 days before', 7 => '7 days before'] as $value => $text): ?>
            <option value="<?= $value ?>" <?= (int) $activity['remind_days'] === $value ? 'selected' : '' ?>><?= $text ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Notes (Optional) <textarea name="notes" maxlength="500" rows="3" placeholder="Add notes about the activity..."><?= e($activity['notes']) ?></textarea></label>
      <button><?= $id ? 'Save Changes' : icon('plus') . ' Create Activity' ?></button>
      <a class="cancel" href="activities">Cancel</a>
    </form>

    <?php if ($id): $done = $existing['completed_at'] !== null; ?>
      <form method="post" action="activity-action" class="more" onsubmit="return event.submitter.value !== 'delete' || confirm('Delete this activity?')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <button name="action" value="<?= $done ? 'reopen' : 'done' ?>" class="secondary"><?= icon('check') ?> <?= $done ? 'Reopen' : 'Mark as done' ?></button>
        <button name="action" value="delete" class="danger">Delete activity</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="art" aria-hidden="true"><?= icon('planner') ?><p>Plan ahead.<br>Stay on track.</p></div>
</div>
<?php page_footer();
