<?php
// Email settings. Copy this file to mail_config.php and edit the copy.
// mail_config.php is ignored by Git, so your password stays private.
return [
    // 'log'   = test mode: emails are written to storage/mail.log instead of being sent
    // 'gmail' = real emails through Gmail, using a Google app password
    // 'brevo' = real emails through the Brevo API
    'driver'       => getenv('MAIL_DRIVER') ?: 'log',
    'from_email'   => getenv('MAIL_FROM') ?: '',           // your Gmail address or verified Brevo sender
    'app_password' => getenv('GMAIL_APP_PASSWORD') ?: '',  // Gmail only
    'api_key'      => getenv('BREVO_API_KEY') ?: '',       // Brevo only
    'api_url'      => getenv('BREVO_API_URL') ?: 'https://api.brevo.com/v3/smtp/email',
];
