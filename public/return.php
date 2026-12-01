<?php
require __DIR__ . '/../app/bootstrap.php';
require_admin();
require_post_with_csrf();

$id = (int) input($_POST, 'id');

db()->beginTransaction();
try {
    // "returned_at IS NULL" stops the same record from being returned twice.
    $done = query('UPDATE borrowings SET returned_at = ? WHERE id = ? AND returned_at IS NULL',
        [date('Y-m-d H:i:s'), $id]);

    if ($done->rowCount() === 1) {
        query('UPDATE equipment SET available = available + 1
               WHERE id = (SELECT equipment_id FROM borrowings WHERE id = ?)', [$id]);
        db()->commit();
        flash('Item marked as returned.');
    } else {
        db()->rollBack();
        flash('Record not found or already returned.', 'error');
    }
} catch (Throwable $ex) {
    if (db()->inTransaction()) db()->rollBack();
    throw $ex;
}
redirect('borrowings');
