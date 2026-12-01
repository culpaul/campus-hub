<?php
require __DIR__ . '/../app/bootstrap.php';
$user = current_user() ?? redirect('login');
if ($user['email_verified_at']) redirect('./');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_with_csrf();
    if (input($_POST, 'action') === 'resend') {
        flash_code_result(send_verification_code($user));
        redirect('verify');
    }
    if (check_verification_code((int) $user['id'], input($_POST, 'code'))) {
        session_regenerate_id(true);
        flash('Email confirmed. Welcome!');
        redirect('./');
    }
    $error = 'That code did not work. After ' . CODE_TRIES . ' tries or ' . CODE_MINUTES
           . ' minutes, send a new code.';
}

$sentAt = query('SELECT code_sent_at FROM users WHERE id = ?', [$user['id']])->fetchColumn();
$wait = $sentAt ? max(0, strtotime($sentAt) + RESEND_SECONDS - time()) : 0;

page_header('Confirm your email', 'auth');
?>
<h1>Confirm your email</h1>
<p class="lead">Enter the 6-digit code sent to <?= e($user['email']) ?> to verify your account and continue using <?= APP_NAME ?>.</p>
<?php if ($error) echo '<p class="flash error">' . e($error) . '</p>'; ?>
<?php if (mail_config()['driver'] === 'log'): ?>
  <p class="flash reminder">Test mode: no email is sent. Open <code>storage/mail.log</code> to see the code.</p>
<?php endif; ?>
<form method="post" class="form center">
  <?= csrf_field() ?>
  <input class="code" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" aria-label="6-digit confirmation code" required>
  <p class="countdown" data-wait="<?= $wait ?>"><?= icon('refresh') ?> <span><?= $wait ? "You can resend the code in $wait seconds" : 'You can resend the code now' ?></span></p>
  <button>Confirm email</button>
</form>
<p class="or">or</p>
<form method="post" class="form center">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="resend">
  <button class="secondary" id="resend"><?= icon('mail') ?> Send a new code</button>
</form>
<form method="post" action="logout" class="form center">
  <?= csrf_field() ?>
  <button class="link">Log out</button>
</form>
<?php page_footer();
