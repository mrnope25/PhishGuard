<?php
define('PG', true);
define('PG_JSON', true);
require __DIR__ . '/bootstrap.php';
if (!is_post()) { not_found(); }
csrf_require(true);

// Honeypot: a real person never sees this field. Refuse silently (no hint about why).
if (trim((string)($_POST['website'] ?? '')) !== '') {
    log_error('Honeypot filled on registration from ' . client_ip());
    json_out(['ok' => false, 'error' => 'Something went wrong. Please try again later.'], 400);
}

[$errors, $d] = validate_registration($_POST);

// CAPTCHA is verified on the server; a missing/removed CAPTCHA is simply a wrong answer.
if (!captcha_check((string)($_POST['captcha'] ?? ''))) {
    $errors['captcha'] = trim((string)($_POST['captcha'] ?? '')) === '' ? 'Please type the characters shown in the image.' : 'Incorrect CAPTCHA. Please try the new image.';
}

// Uniqueness (also enforced by UNIQUE keys, see the 23000 handler below)
if (!isset($errors['id_number']) && q_val('SELECT COUNT(*) FROM users WHERE id_number = ?', [$d['id_number']])) $errors['id_number'] = 'This ID Number is already registered.';
if (!isset($errors['email'])     && q_val('SELECT COUNT(*) FROM users WHERE email = ?', [$d['email']]))          $errors['email']     = 'This email is already registered.';
if (!isset($errors['username'])  && q_val('SELECT COUNT(*) FROM users WHERE username = ?', [$d['username']]))    $errors['username']  = 'This username is already taken.';

if ($errors) { json_out(['ok' => false, 'errors' => $errors], 422); }

$pdo = db();
try {
    $pdo->beginTransaction();
    $hash = hash_secret($d['password']);
    q('INSERT INTO users (id_number, first_name, middle_name, family_name, name_ext, birthdate, age, purok, barangay, city, province,
                          country, zip, email, username, password_hash, phone_enc, account_type, scam_channel, purpose, role,
                          is_verified, consent_at, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $d['id_number'], $d['first_name'], $d['middle_name'], $d['family_name'], $d['name_ext'], $d['birthdate'], $d['age'],
        $d['purok'], $d['barangay'], $d['city'], $d['province'], $d['country'], $d['zip'], $d['email'], $d['username'],
        $hash, encrypt_field($d['phone']), $d['account_type'], $d['scam_channel'], $d['purpose'], 'user', 0, now_ts(), now_ts(),
    ]);
    foreach ($d['questions'] as $i => $qid) {
        q('INSERT INTO auth_answers (id_number, question_id, answer_hash) VALUES (?,?,?)', [$d['id_number'], $qid, hash_secret($d['answers'][$i])]);
    }
    q('INSERT INTO password_history (id_number, hash, created_at) VALUES (?,?,?)', [$d['id_number'], $hash, now_ts()]);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23000') {                                  // lost a race on a UNIQUE key
        json_out(['ok' => false, 'errors' => ['username' => 'That ID Number, email or username was just taken. Please check them again.']], 422);
    }
    throw $e;
}

log_event('REGISTERED', $d['username'], $d['id_number']);
$user = ['id_number' => $d['id_number'], 'email' => $d['email'], 'username' => $d['username']];
flow_set('register', $d['id_number']);
otp_issue($user, 'register');
json_out(['ok' => true, 'redirect' => url('otp')]);
