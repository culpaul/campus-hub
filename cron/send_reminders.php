<?php
// Emails reminders for unfinished activities. Run it on a schedule, for example every hour:
//   php cron/send_reminders.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$now = date('Y-m-d H:i:s');
$due = query(
    'SELECT a.id, a.title, a.subject, a.due_at, u.email, u.full_name
     FROM activities a JOIN users u ON u.id = a.user_id
     WHERE a.completed_at IS NULL AND a.reminded_at IS NULL
       AND a.remind_at <= ? AND a.due_at > ? AND u.email_verified_at IS NOT NULL',
    [$now, $now]
)->fetchAll();

$sent = $failed = 0;
foreach ($due as $a) {
    // Claim the reminder first, so two runs at once cannot send it twice.
    $claim = query('UPDATE activities SET reminded_at = ? WHERE id = ? AND reminded_at IS NULL', [$now, $a['id']]);
    if ($claim->rowCount() !== 1) continue;

    $when = date('M j, Y g:i A', strtotime($a['due_at']));
    $ok = send_mail($a['email'], $a['full_name'], "Reminder: {$a['title']} is due $when",
        "Hi {$a['full_name']},\n\nYou have not finished this activity yet:\n\n{$a['title']}\n"
        . ($a['subject'] !== '' ? "Subject: {$a['subject']}\n" : '')
        . "Due: $when\n\nMark it as done in " . APP_NAME . " once you finish.");
    if ($ok) {
        $sent++;
    } else {
        query('UPDATE activities SET reminded_at = NULL WHERE id = ?', [$a['id']]); // try again next run
        $failed++;
    }
}
echo "Reminders sent: $sent, failed: $failed\n";
