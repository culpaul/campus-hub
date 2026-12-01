<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect('./');

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_with_csrf();
    $name     = input($_POST, 'full_name');
    $email    = strtolower(input($_POST, 'email'));
    // Passwords are not trimmed.
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter your name (up to 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email.';
    if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'Password must be 8 to 72 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            query('INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
                [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            log_in((int) db()->lastInsertId());
            flash_code_result(send_verification_code(current_user()));
            redirect('verify');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex; // 23000 = duplicate value
            $errors[] = 'That email is already registered.';
        }
    }
}

page_header('Sign up', 'auth');
echo '<h1>Sign up</h1>';
foreach ($errors as $err) echo '<p class="flash error">' . e($err) . '</p>';
?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label>Full name <input name="full_name" value="<?= e($name) ?>" maxlength="100" required></label>
  <label>Email <input type="email" name="email" value="<?= e($email) ?>" maxlength="150" required></label>
  <label>Password <input type="password" name="password" minlength="8" maxlength="72" required></label>
  <label>Confirm password <input type="password" name="confirm" minlength="8" maxlength="72" required></label>
  <button>Create account</button>
  <p>Already registered? <a href="login">Log in</a></p>
</form>
<?php page_footer();
