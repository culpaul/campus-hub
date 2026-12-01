<?php
declare(strict_types=1);

function mail_config(): array
{
    $own = __DIR__ . '/mail_config.php';
    return require is_file($own) ? $own : __DIR__ . '/mail_config.example.php';
}

/** Send a plain text email. Returns false if it could not be sent. */
function send_mail(string $toEmail, string $toName, string $subject, string $text): bool
{
    $c = mail_config();
    $folder = __DIR__ . '/../storage';

    if ($c['driver'] === 'log') {
        $entry = '[' . date('Y-m-d H:i:s') . "] To: $toEmail\nSubject: $subject\n$text\n\n";
        return file_put_contents("$folder/mail.log", $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    if ($c['driver'] === 'gmail') {
        return send_gmail($c, $toEmail, $toName, $subject, $text);
    }

    $ch = curl_init($c['api_url']);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'api-key: ' . $c['api_key'],
            'content-type: application/json',
            'accept: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode([
            'sender'      => ['name' => APP_NAME, 'email' => $c['from_email']],
            'to'          => [['email' => $toEmail, 'name' => $toName]],
            'subject'     => $subject,
            'textContent' => $text,
        ], JSON_THROW_ON_ERROR),
    ]);
    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($status === 201) {
        return true;
    }
    log_mail_error("HTTP $status " . ($response ?: curl_error($ch)));
    return false;
}

/** The reason is saved here to help with setup problems. */
function log_mail_error(string $reason): void
{
    file_put_contents(__DIR__ . '/../storage/mail-errors.log',
        '[' . date('Y-m-d H:i:s') . "] $reason\n", FILE_APPEND | LOCK_EX);
}

/** Send through Gmail's mail server, signing in with a Google app password. */
function send_gmail(array $c, string $toEmail, string $toName, string $subject, string $text): bool
{
    // Encoding headers also stops line breaks in user input from adding extra headers.
    $encode = fn (string $value): string => implode("\r\n ", array_map(
        fn ($part) => '=?UTF-8?B?' . base64_encode($part) . '?=',
        mb_str_split($value, 10, 'UTF-8')
    ));
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $message = implode("\r\n", [
        'Date: ' . date(DATE_RFC2822),
        'From: ' . $encode(APP_NAME) . " <{$c['from_email']}>",
        'To: ' . $encode($toName) . " <$toEmail>",
        'Subject: ' . $encode($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        chunk_split(base64_encode($text)),
    ]);
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $message);
    rewind($stream);

    $ch = curl_init($c['smtp_url'] ?? 'smtps://smtp.gmail.com:465');
    curl_setopt_array($ch, [
        CURLOPT_USERNAME       => $c['from_email'],
        // Google shows app passwords with spaces; they are not part of the password.
        CURLOPT_PASSWORD       => str_replace(' ', '', $c['app_password'] ?? ''),
        CURLOPT_MAIL_FROM      => "<{$c['from_email']}>",
        CURLOPT_MAIL_RCPT      => ["<$toEmail>"],
        CURLOPT_UPLOAD         => true,
        CURLOPT_INFILE         => $stream,
        CURLOPT_INFILESIZE     => strlen($message),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $ok = curl_exec($ch) !== false;
    if (!$ok) {
        log_mail_error('Gmail: ' . curl_error($ch));
    }
    fclose($stream);
    return $ok;
}
