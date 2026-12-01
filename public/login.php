<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_user()) redirect('./');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_with_csrf();
    $email    = strtolower(input($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $row = query('SELECT id, password_hash FROM users WHERE email = ?', [$email])->fetch();
    if ($row && password_verify($password, $row['password_hash'])) {
        log_in((int) $row['id']);
        $user = current_user();
        if (!$user['email_verified_at']) {
            flash_code_result(send_verification_code($user));
            redirect('verify');
        }
        redirect('./');
    }
    $error = 'Wrong email or password.';
}

page_header('Log in', 'auth');
echo '<h1>Log in</h1>';
if ($error) echo '<p class="flash error">' . e($error) . '</p>';
?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
  <label>Password <input type="password" name="password" required></label>
  <button>Log in</button>
  <p>No account yet? <a href="register">Sign up</a></p>
</form>
<?php page_footer();
