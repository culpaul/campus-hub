<?php
require __DIR__ . '/../app/bootstrap.php';
require_admin();

// With ?id= this page edits (UPDATE); without it, it adds (CREATE).
$id = (int) input($_GET, 'id');
$item = ['name' => '', 'category' => '', 'description' => '', 'quantity' => '1'];

if ($id) {
    $item = query('SELECT * FROM equipment WHERE id = ?', [$id])->fetch();
    if (!$item) {
        flash('Item not found.', 'error');
        redirect('equipment');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_with_csrf();
    foreach (['name', 'category', 'description', 'quantity'] as $field) {
        $item[$field] = input($_POST, $field);
    }
    $qty = filter_var($item['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);

    if ($item['name'] === '' || mb_strlen($item['name']) > 100) $errors[] = 'Name is required (up to 100 characters).';
    if ($item['category'] === '' || mb_strlen($item['category']) > 50) $errors[] = 'Category is required (up to 50 characters).';
    if (mb_strlen($item['description']) > 255) $errors[] = 'Description is too long.';
    if ($qty === false) $errors[] = 'Quantity must be a whole number from 0 to 10000.';

    if (!$errors) {
        $values = [$item['name'], $item['category'], $item['description']];
        if (!$id) {
            query('INSERT INTO equipment (name, category, description, quantity, available) VALUES (?, ?, ?, ?, ?)',
                [...$values, $qty, $qty]);
            flash('Resource added.');
            redirect('equipment');
        }
        // "available" must be set before "quantity" because MySQL assigns left to right.
        // The WHERE clause blocks a quantity lower than the number currently borrowed.
        $stmt = query(
            'UPDATE equipment SET name = ?, category = ?, description = ?,
                    available = available + (? - quantity), quantity = ?
             WHERE id = ? AND quantity - available <= ?',
            [...$values, $qty, $qty, $id, $qty]
        );
        if ($stmt->rowCount() === 1) {
            flash('Resource updated.');
            redirect('equipment');
        }
        $errors[] = 'Quantity cannot be lower than the number of units currently borrowed.';
    }
}

page_header($id ? 'Edit resource' : 'Add resource');
heading($id ? 'cube' : 'add', $id ? 'Edit Resource' : 'Add Resource', 'Details of an item students can borrow.');
foreach ($errors as $err) echo '<p class="flash error">' . e($err) . '</p>';
?>
<form method="post" class="card form">
  <?= csrf_field() ?>
  <label>Name <input name="name" value="<?= e($item['name']) ?>" maxlength="100" required></label>
  <label>Category <input name="category" value="<?= e($item['category']) ?>" maxlength="50" list="categories" required></label>
  <datalist id="categories"><option>Instrument</option><option>Tool</option><option>Microcontroller</option><option>Component</option></datalist>
  <label>Description <input name="description" value="<?= e($item['description']) ?>" maxlength="255"></label>
  <label>Total quantity <input type="number" name="quantity" value="<?= e($item['quantity']) ?>" min="0" max="10000" required></label>
  <button>Save</button>
  <a class="cancel" href="equipment">Cancel</a>
</form>
<?php page_footer();
