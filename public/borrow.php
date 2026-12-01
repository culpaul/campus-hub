<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_login();
require_post_with_csrf();

if ($user['role'] !== 'student') {
    http_response_code(403);
    exit('Only students can borrow.');
}

$itemId = (int) input($_POST, 'id');
$due    = input($_POST, 'due_date');
$date   = DateTime::createFromFormat('!Y-m-d', $due);

if (!$date || $date->format('Y-m-d') !== $due
    || $due < date('Y-m-d') || $due > date('Y-m-d', strtotime('+14 days'))) {
    flash('Choose a return date within the next 14 days.', 'error');
    redirect('equipment');
}

// A transaction keeps the stock count and the borrowing record consistent.
db()->beginTransaction();
try {
    // Take one unit only if one is left. This also locks the row in MySQL,
    // so two students cannot take the last unit at the same time.
    $taken = query('UPDATE equipment SET available = available - 1 WHERE id = ? AND available > 0', [$itemId]);

    if ($taken->rowCount() !== 1) {
        db()->rollBack();
        flash('That item is not available.', 'error');
    } elseif (query('SELECT COUNT(*) FROM borrowings WHERE user_id = ? AND equipment_id = ? AND returned_at IS NULL',
                    [$user['id'], $itemId])->fetchColumn() > 0) {
        db()->rollBack();
        flash('You already have this item. Return it first.', 'error');
    } else {
        query('INSERT INTO borrowings (user_id, equipment_id, borrowed_at, due_date) VALUES (?, ?, ?, ?)',
            [$user['id'], $itemId, date('Y-m-d H:i:s'), $due]);
        db()->commit();
        flash('Item borrowed.');
    }
} catch (Throwable $ex) {
    if (db()->inTransaction()) db()->rollBack();
    throw $ex;
}
redirect('borrowings');
