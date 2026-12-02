<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

// Only reachable after: username + CAPTCHA -> security answer -> email OTP. Typing the URL does nothing.
$ok = $_SESSION['reset_ok'] ?? null;
if (!$ok || time() - $ok['at'] > 600) {
    unset($_SESSION['reset_ok']);
    redirect('forgot');
}
$user = q_one('SELECT * FROM users WHERE id_number = ?', [$ok['id']]);
if (!$user) { unset($_SESSION['reset_ok']); redirect('forgot'); }

$errors = [];
if (is_post()) {
    csrf_require();
    $pw  = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');

    if ($e = v_password($pw, $user['username'])) $errors['password'] = $e;
    if (!isset($errors['password'])) {
        if ($pw2 === '' || $pw !== $pw2) $errors['password2'] = 'Mismatch Password';
    }
    if (!$errors) {
        $recent = q_all('SELECT hash FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT ' . (int)PASSWORD_HISTORY, [$user['id_number']]);
        $recent[] = ['hash' => $user['password_hash']];
        foreach ($recent as $r) {
            if (verify_secret($pw, $r['hash'])) { $errors['password'] = 'You cannot reuse a recent password.'; break; }
        }
    }
    if (!$errors) {
        $hash = hash_secret($pw);
        $pdo = db();
        $pdo->beginTransaction();
        q('UPDATE users SET password_hash = ? WHERE id_number = ?', [$hash, $user['id_number']]);
        q('INSERT INTO password_history (id_number, hash, created_at) VALUES (?,?,?)', [$user['id_number'], $hash, now_ts()]);
        q('UPDATE otps SET cancelled = 1 WHERE id_number = ? AND used = 0 AND cancelled = 0', [$user['id_number']]);
        $pdo->commit();

        unset($_SESSION['reset_ok']);                         // the reset is used up: no replay
        session_regenerate_id(true);
        reset_failures($user['username']);
        log_event('PASSWORD_CHANGED', $user['username'], $user['id_number']);
        if (send_password_changed_email($user)) { log_event('ALERT_EMAIL_SENT', $user['username'], $user['id_number'], 'password changed'); }
        flash_set('notice', 'Successfully Change Password. You can now log in.');
        redirect('login');
    }
}

page_start(['title' => 'Change Password', 'nav' => 'public', 'main' => 'scroll']);
?>
<section class="glass auth-card" aria-labelledby="t">
  <div class="card-head">
    <div class="badge-ico"><?= logo_svg() ?></div>
    <h2 id="t">Choose a new password</h2>
    <p class="muted">Use at least <?= PASSWORD_MIN ?> characters. Your last 3 passwords cannot be reused.</p>
  </div>
  <form method="post" action="<?= h(url('change_password')) ?>" novalidate autocomplete="off" data-username="<?= h($user['username']) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <?= field_label('password', 'Enter Password') ?>
      <input type="password" id="password" name="password" maxlength="64" autocomplete="new-password" autofocus>
      <div class="meter" data-meter="password"><span class="bar"></span></div>
      <p class="meter-label" data-meter-label="password"></p>
      <?= field_error('password', $errors['password'] ?? null) ?>
    </div>
    <div class="field">
      <?= field_label('password2', 'Re-enter Password') ?>
      <input type="password" id="password2" name="password2" maxlength="64" autocomplete="new-password">
      <?= field_error('password2', $errors['password2'] ?? null) ?>
      <label class="check"><input type="checkbox" data-toggle-pass="password,password2"> Show Password</label>
    </div>
    <button type="submit" class="btn primary block">Change Password</button>
  </form>
</section>
<?php page_end(['validators', 'password-meter']); ?>
