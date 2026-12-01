<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
require_post_with_csrf();

$params = [(int) input($_POST, 'id'), $user['id']];

[$stmt, $message] = match (input($_POST, 'action')) {
    'done'   => [query('UPDATE activities SET completed_at = ? WHERE id = ? AND user_id = ?',
                    [date('Y-m-d H:i:s'), ...$params]), 'Marked as done.'],
    'reopen' => [query('UPDATE activities SET completed_at = NULL WHERE id = ? AND user_id = ?', $params), 'Activity reopened.'],
    'delete' => [query('DELETE FROM activities WHERE id = ? AND user_id = ?', $params), 'Activity deleted.'],
    default  => [null, ''],
};

$stmt && $stmt->rowCount() ? flash($message) : flash('Activity not found.', 'error');
redirect('activities');
