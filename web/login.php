<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

if ($a = auth()) { redirect($a['role'] === 'admin' ? 'admin' : 'dashboard'); }

$errors = [];
$username = '';
$ipLeft = ip_block_left();

if (is_post()) {
    csrf_require();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $captcha  = (string)($_POST['captcha'] ?? '');
    $_SESSION['last_user'] = $username;

    if ($ipLeft > 0) {
        $errors['general'] = ip_block_message($ipLeft);
    } elseif (lock_state($username)['locked'] > 0) {
        // Locked: refuse before touching the password. Enforced here, not just in the browser;
        // the countdown bar below shows the remaining time.
        $errors['locked'] = true;
    } else {
        if ($username === '') $errors['username'] = 'Username is required.';
        if ($password === '') $errors['password'] = 'Password is required.';
        if ($captcha === '')  $errors['captcha']  = 'Please type the characters shown in the image.';
        if (!$errors) {
            if (!captcha_check($captcha)) {
                $errors['captcha'] = 'Incorrect CAPTCHA. Please try the new image.';
            } else {
                $user = q_one('SELECT * FROM users WHERE username = ?', [$username]);
                // Always run one password check (dummy hash for unknown users) so both cases look and time alike
                $ok = verify_secret($password, $user['password_hash'] ?? dummy_hash()) && $user;
                if (!$ok) {
                    record_failure($username, $user ?: null, 'invalid username or password');
                    $errors['password'] = 'Invalid username or password.';
                } else {
                    $type = $user['is_verified'] ? 'login' : 'register';
                    flow_set($type, $user['id_number']);                          // no session yet: OTP comes first
                    $sent = otp_issue($user, $type);
                    if (!$sent['ok']) {
                        $errors['general'] = $sent['error'] ?? 'We could not send your code right now. Please try again shortly.';
                    } else {
                        redirect('otp');
                    }
                }
            }
        }
    }
} else {
    $username = (string)($_SESSION['last_user'] ?? '');
}

$st = $username !== '' ? lock_state($username) : ['fails' => 0, 'locked' => 0];
$locked = max($st['locked'], $ipLeft);
$notice = flash_get('notice');
$flashErr = flash_get('error');

page_start(['title' => 'Log-in', 'nav' => 'login', 'main' => 'scroll']);
?>
<section class="glass auth-card" aria-labelledby="t">
  <div class="card-head">
    <div class="badge-ico"><?= logo_svg() ?></div>
    <h2 id="t">Welcome back</h2>
    <p class="muted">Log in to scan links and message screenshots.</p>
  </div>

  <?php if ($notice): ?><div class="alert ok" role="status"><?= h($notice) ?></div><?php endif; ?>
  <?php if ($flashErr): ?><div class="alert bad" role="alert"><?= h($flashErr) ?></div><?php endif; ?>
  <?php if (!empty($errors['general'])): ?><div class="alert bad" role="alert"><?= h($errors['general']) ?></div><?php endif; ?>
  <div class="alert warn lockbar" id="lockbar" data-lock="<?= (int)$locked ?>" <?= $locked > 0 ? '' : 'hidden' ?>>
    Too many failed attempts. Try again in <b id="lockLeft"><?= (int)$locked ?></b> second(s).
  </div>

  <form method="post" action="<?= h(url('login')) ?>" novalidate autocomplete="off" id="loginForm">
    <?= csrf_field() ?>
    <div class="field">
      <?= field_label('username', 'Username') ?>
      <input type="text" id="username" name="username" value="<?= h($username) ?>" maxlength="100" autocomplete="username" autofocus>
      <?= field_error('username', $errors['username'] ?? null) ?>
    </div>
    <div class="field">
      <?= field_label('password', 'Password') ?>
      <input type="password" id="password" name="password" maxlength="64" autocomplete="current-password">
      <?= field_error('password', $errors['password'] ?? null) ?>
      <label class="check"><input type="checkbox" data-toggle-pass="password"> Show Password</label>
    </div>
    <div class="field">
      <?= field_label('captcha', 'CAPTCHA') ?>
      <div class="captcha-row">
        <img class="captcha-img" src="<?= h(url('captcha')) ?>" alt="CAPTCHA image" width="190" height="62" data-captcha>
        <button type="button" class="btn ghost icon-btn" data-captcha-refresh aria-label="Get a new image" title="New image">&#8635;</button>
      </div>
      <input type="text" id="captcha" name="captcha" maxlength="8" autocomplete="off" placeholder="Type the characters">
      <?= field_error('captcha', $errors['captcha'] ?? null) ?>
    </div>

    <button type="submit" class="btn primary block" id="loginBtn" data-lockable <?= $locked > 0 ? 'disabled' : '' ?>>Log-in</button>
  </form>

  <p class="links-row" id="forgotRow" <?= $st['fails'] >= FORGOT_LINK_AFTER ? '' : 'hidden' ?>>
    <a href="<?= h(url('forgot')) ?>">Forgot Password? Reset Here</a>
  </p>
  <p class="links-row">No account yet?
    <a href="<?= $locked > 0 ? '#' : h(url('register')) ?>" id="regLink" data-href="<?= h(url('register')) ?>" data-lockable-link
       <?= $locked > 0 ? 'class="disabled" aria-disabled="true" tabindex="-1"' : '' ?>>Please register here</a>
  </p>
</section>
<?php page_end(['login']); ?>
