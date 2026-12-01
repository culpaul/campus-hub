<?php
require __DIR__ . '/../app/bootstrap.php';
require_admin();
require_post_with_csrf();

try {
    $stmt = query('DELETE FROM equipment WHERE id = ?', [(int) input($_POST, 'id')]);
    $stmt->rowCount() ? flash('Resource deleted.') : flash('Item not found.', 'error');
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') throw $ex; // foreign key: item has history
    flash('Cannot delete: this item has borrowing records. Set its quantity to 0 instead.', 'error');
}
redirect('equipment');
