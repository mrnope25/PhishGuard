<?php
/**
 * Creates the administrator directly in the database (admins can never register through the website).
 * Usage:  php scripts/create_admin.php admin1 you@example.com
 * The password is typed at the prompt, never passed on the command line.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit('Page Not Found'); }

define('PG', true);
define('PG_ROOT', dirname(__DIR__));
define('PG_WEB', PG_ROOT . '/web');
define('PG_BASE', '');
require PG_WEB . '/php/constants.php';
require PG_WEB . '/php/helpers.php';
require PG_WEB . '/php/db.php';
require PG_WEB . '/php/crypto.php';
require PG_WEB . '/php/validation.php';

date_default_timezone_set(cfg('timezone') ?: 'Asia/Manila');
[$script, $username, $email] = $argv + [null, null, null];
if (!$username || !$email) { fwrite(STDERR, "Usage: php scripts/create_admin.php <username> <email>\n"); exit(1); }
if ($e = v_username($username)) { fwrite(STDERR, "$e\n"); exit(1); }
if ($e = v_email(strtolower($email))) { fwrite(STDERR, "$e\n"); exit(1); }

fwrite(STDOUT, 'Password (min 8, not Weak): ');
system('stty -echo 2>/dev/null');
$pw = trim((string)fgets(STDIN));
system('stty echo 2>/dev/null');
fwrite(STDOUT, "\n");
if ($e = v_password($pw, $username)) { fwrite(STDERR, "$e\n"); exit(1); }

$id = '0000-' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
$hash = hash_secret($pw);
$now = date('Y-m-d H:i:s');
q('INSERT INTO users (id_number, first_name, middle_name, family_name, name_ext, birthdate, age, purok, barangay, city, province, country, zip,
                      email, username, password_hash, phone_enc, account_type, scam_channel, purpose, role, is_verified, consent_at, created_at)
   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
    $id, 'System', null, 'Administrator', null, '1990-01-01', 36, 'Admin Office', 'Central', 'Zamboanga City', 'Zamboanga Del Sur', 'Philippines', '7000',
    strtolower($email), $username, $hash, encrypt_field('0900-000-0000'), 'Employee', 'Email', 'Administers PhishGuard security', 'admin', 1, $now, $now]);
q('INSERT INTO password_history (id_number, hash, created_at) VALUES (?,?,?)', [$id, $hash, $now]);
foreach ([1, 2, 3] as $qid) {      // placeholder answers: the admin can use Forgot Password only after changing these in the DB
    q('INSERT INTO auth_answers (id_number, question_id, answer_hash) VALUES (?,?,?)', [$id, $qid, hash_secret(bin2hex(random_bytes(8)))]);
}
echo "Admin '$username' created ($id). Log in at /login — an email OTP is required.\n";
