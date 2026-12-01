<?php
declare(strict_types=1);

const CODE_MINUTES = 10;
const CODE_TRIES = 5;
const RESEND_SECONDS = 60;

/** Email a new 6-digit code. Returns 'sent', 'wait' or 'failed'. */
function send_verification_code(array $user): string
{
    $code = sprintf('%06d', random_int(0, 999999));

    // Only a hash is stored. The WHERE clause enforces the resend waiting time.
    $saved = query(
        'UPDATE users SET code_hash = ?, code_expires_at = ?, code_sent_at = ?, code_attempts = 0
         WHERE id = ? AND email_verified_at IS NULL AND (code_sent_at IS NULL OR code_sent_at <= ?)',
        [
            password_hash($code, PASSWORD_DEFAULT),
            date('Y-m-d H:i:s', time() + CODE_MINUTES * 60),
            date('Y-m-d H:i:s'),
            $user['id'],
            date('Y-m-d H:i:s', time() - RESEND_SECONDS),
        ]
    );
    if ($saved->rowCount() !== 1) {
        return 'wait';
    }

    $sent = send_mail($user['email'], $user['full_name'], 'Your ' . APP_NAME . ' confirmation code',
        "Hi {$user['full_name']},\n\nYour confirmation code is: $code\n\nIt expires in " . CODE_MINUTES
        . " minutes. If you did not sign up, you can ignore this email.");
    if (!$sent) {
        query('UPDATE users SET code_sent_at = NULL WHERE id = ?', [$user['id']]);
        return 'failed';
    }
    return 'sent';
}

/** Show the result of send_verification_code() on the next page. */
function flash_code_result(string $result): void
{
    match ($result) {
        'sent'   => flash('We sent a 6-digit code to your email.'),
        'wait'   => flash('A code was sent less than a minute ago. Please wait before asking again.', 'error'),
        default  => flash('The email could not be sent. Check the email settings, then try again.', 'error'),
    };
}

function check_verification_code(int $userId, string $code): bool
{
    // Count the try first, so the limit holds even if many requests arrive at once.
    $allowed = query(
        'UPDATE users SET code_attempts = code_attempts + 1
         WHERE id = ? AND email_verified_at IS NULL AND code_attempts < ? AND code_expires_at > ?',
        [$userId, CODE_TRIES, date('Y-m-d H:i:s')]
    );
    if ($allowed->rowCount() !== 1) {
        return false;
    }
    $hash = query('SELECT code_hash FROM users WHERE id = ?', [$userId])->fetchColumn();
    if (!$hash || !password_verify($code, $hash)) {
        return false;
    }
    query('UPDATE users SET email_verified_at = ?, code_hash = NULL, code_expires_at = NULL WHERE id = ?',
        [date('Y-m-d H:i:s'), $userId]);
    return true;
}
