# PhishGuard — IT107 Final Project

PHP 8.1+ / MySQL 8 (or MariaDB 10.4+) / vanilla JS. Glassmorphism UI continued from `Final_UI_Homepage.html`.

## Setup (XAMPP / any Apache + PHP)
1. Put the project **outside** `htdocs` or point the Apache DocumentRoot to the `web/` folder
   (`config.php`, `logs/`, `scripts/`, `sql/` must stay OUTSIDE the web root).
2. Import `sql/schema.sql` in phpMyAdmin. Create the limited DB user shown at the bottom of that file.
3. `composer install` (installs PHPMailer into `vendor/`).
4. Copy `config.sample.php` to `config.php` and fill in: DB login, Gmail SMTP + App Password,
   `encryption_key` and `otp_pepper` (commands are in the file). Set `mail.driver` to `log` for offline tests
   (mail is written to `logs/mail.log`).
5. Optional: download Chart.js (UMD build) and save it as `web/js/chart.min.js` for the nicer dashboard chart.
   Without it a built-in canvas bar chart is used.
6. Create the admin (admins cannot register on the website): `php scripts/create_admin.php admin01 you@example.com`
7. Quick local run: `php -S localhost:8000 -t web web/router.php`
8. Monitoring script (run by hand or cron): `php scripts/monitor.php`

## Design decisions (for the defence)
- **Registration** is a 6-step glass wizard: Profile → Address → Account → Details → Security → Verify.
  Each step is validated before "Next"; the server re-validates everything.
- **Hashing vs encryption**: passwords use Argon2id when the PHP build supports it, otherwise bcrypt. OTPs and security answers use HMAC-SHA256.
  The mobile number must be shown back to its owner, so it is AES-256-GCM encrypted with a key kept in `config.php`.
- **Lockout** is stored in the database per typed username (so fake and real usernames behave the same);
  a lock cannot be bypassed by editing the page. IP blocking is separate (10 failures / 10 min → 10 min block).
- **Alert emails** are sent once per lockout tier, never per attempt, and only for real accounts.
- **Log-in order**: username + password + CAPTCHA → email OTP → session created. No session exists before the OTP.
- **Append-only log**: the app only INSERTs/SELECTs `activity_log`; the schema includes a REVOKE for UPDATE/DELETE on it that you must run manually.
- **Admin** is created from the command line only and is shown a read-only dashboard.
