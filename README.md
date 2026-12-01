# Campus Hub: Borrow. Track. Stay Productive.

An installable web app for borrowing lab equipment and tracking student activities.
Built with PHP (PDO), MySQL, HTML, CSS and JavaScript, with no framework.

**Live demo:** https://campushub-paul.alwaysdata.net

> A student project. It is not an official school website.

![Home](docs/home.png)

## Features
- Sign up, log in, log out
- Two roles: **student** and **admin**
- Admin: create, read, update and delete equipment; mark items returned
- Student: search equipment, borrow (up to 14 days), view own history
- Overdue status and automatic stock counts
- Email confirmation with a 6-digit code (Gmail or Brevo)
- Activity tracker with due dates, in-app alerts and email reminders
- Installable as an app (PWA)

## Run it with XAMPP (needs PHP 8.1 or newer)
1. Install XAMPP, then start **Apache** and **MySQL** in the Control Panel.
2. Copy the `campus-hub` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin, go to **Import**, choose `database/schema.sql`, and run it.
4. Edit `app/config.php` to match your MySQL port, user and password. It is set to port
   `3307`; XAMPP usually uses `3306`.
5. Open http://localhost/campus-hub/ and sign up.

## Clean URLs
Pages open as `/login`, `/equipment`, `/activities` and `/borrowings`. The rules are in
`.htaccess` (project folder) and `public/.htaccess`, and need Apache with `mod_rewrite`
and `AllowOverride All` (XAMPP's defaults). When adding a page, add its rule to
`public/.htaccess`.

## Email
It starts in **test mode**: emails are written to `storage/mail.log`.
To send real emails, copy `app/mail_config.example.php` to `app/mail_config.php`, then:

- **Gmail:** turn on 2-Step Verification, create an app password, set `driver` to `'gmail'`,
  and fill in `from_email` and `app_password`.
- **Brevo:** verify a sender, create an API key, set `driver` to `'brevo'`,
  and fill in `from_email` and `api_key`.

If sending fails, read `storage/mail-errors.log`. Never commit `app/mail_config.php`
(it is listed in `.gitignore`), and never commit a real database password.

## Email reminders
Test by hand in Command Prompt:

    C:\xampp\php\php.exe C:\xampp\htdocs\campus-hub\cron\send_reminders.php

To run it automatically on Windows: Task Scheduler > Create Task. Add a daily trigger
that repeats every 1 hour. Add an action with program `C:\xampp\php\php.exe` and
argument `C:\xampp\htdocs\campus-hub\cron\send_reminders.php`.
The computer must be on with MySQL running. A reminder is sent at the first run inside
the reminder period and before the due time.

## Install as an app
- On the same computer: open the site in Chrome or Edge and choose **Install app**.
- On phones: the site must first be online with HTTPS.

## Deployment
1. Use a PHP + MySQL host with HTTPS and scheduled tasks (alwaysdata has a free plan).
2. Upload the project. Set the website's root folder to `public/` so other folders stay private.
3. Create the database, import `schema.sql` (edit or remove its first two lines if the
   host names the database for you), and update `app/config.php`.
4. Make `storage/` writable and schedule `php cron/send_reminders.php` every hour.
5. Optional Android APK: enter your HTTPS address at https://www.pwabuilder.com.

### Make the first admin
Sign up normally, then run this in phpMyAdmin (SQL tab of `campus_hub`):

```sql
UPDATE users SET role = 'admin' WHERE email = 'your@email.com';
```

## Structure
| Path | Purpose |
|---|---|
| `public/` | Pages the browser opens |
| `app/bootstrap.php` | Database, sessions, security helpers |
| `app/config.php` | Database settings |
| `database/schema.sql` | Tables and sample equipment |
| `cron/send_reminders.php` | Sends reminder emails |
| `storage/` | Email logs |
| `tests/test_app.py` | End-to-end tests |

## Database
`users` 1 to many `borrowings` many to 1 `equipment`; `users` 1 to many `activities`

## Security and data integrity
- Passwords hashed with `password_hash`
- Prepared statements against SQL injection
- Output escaping against XSS
- CSRF tokens on every form that submits data by POST
- New session ID on login; role checks on the server
- Transactions so stock counts match borrowing records

## Tests
    python3 tests/test_app.py

Needs Python 3 and `php` (with `pdo_sqlite` enabled) on your PATH. The tests use a
temporary SQLite database and a simulated email API, so MySQL-specific behaviour and
real email delivery are not covered.

## Possible improvements
- Admin approval before an item is released
- Limit repeated failed logins
- Pagination and CSV export of borrowing records
- REST API so an ESP32 with an RFID reader can record borrowing

## Image credits
The campus photo and sample item thumbnails are used for this student project only.
Replace them with images you have permission to use before reusing this code.

## Item photos
Put a picture in `public/img/items/` named after the item, in lowercase with dashes
(`Logic Analyzer` uses `logic-analyzer.png`). Items without one show an icon.
