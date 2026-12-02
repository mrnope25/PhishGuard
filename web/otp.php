<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

// The OTP step cannot be skipped: it only opens while a pending flow exists in the server-side session.
$flow = flow_get();
if (!$flow || !in_array($flow['type'], ['login', 'register', 'reset'], true) || ($flow['type'] === 'reset' && ($flow['stage'] ?? '') !== 'otp')) {
    redirect($flow && $flow['type'] === 'reset' ? 'forgot' : 'login');
}
$user = q_one('SELECT * FROM users WHERE id_number = ?', [$flow['id']]);
if (!$user) { flow_clear(); redirect('login'); }
$type = $flow['type'];

$error = null;
$ipLeft = ip_block_left();

if (is_post()) {
    csrf_require();
    if ($ipLeft > 0) {
        $error = ip_block_message($ipLeft);
    } else {
        $res = otp_verify($user, $type, trim((string)($_POST['code'] ?? '')));
        if ($res['ok']) {
            if ($type === 'register') {
                q('UPDATE users SET is_verified = 1 WHERE id_number = ?', [$user['id_number']]);
                log_event('ACCOUNT_VERIFIED', $user['username'], $user['id_number']);
                flow_clear();
                flash_set('notice', 'Your account is verified. You can now log in.');
                redirect('login');
            }
            if ($type === 'login') {
                reset_failures($user['username']);                      // success resets the lockout counter
                log_event('LOGIN_SUCCESS', $user['username'], $user['id_number']);
                start_login_session($user);                             // new session ID, first time a session exists
                redirect($user['role'] === 'admin' ? 'admin' : 'dashboard');
            }
            // reset: unlock Change Password for this session only
            flow_clear();
            $_SESSION['reset_ok'] = ['id' => $user['id_number'], 'at' => time()];
            redirect('change_password');
        }
        $error = $res['msg'];
    }
}

$active = otp_active_row($user['id_number'], $type);
$ttl = $active ? max(0, strtotime($active['expires_at']) - time()) : 0;
$cool = otp_cooldown_left($user['id_number'], $type);
$titles = ['register' => 'Verify your email', 'login' => 'Enter your log-in code', 'reset' => 'Confirm it’s you'];

page_start(['title' => 'Email OTP', 'nav' => $type === 'register' ? 'register' : ($type === 'login' ? 'login' : 'public'), 'main' => 'scroll']);
?>
<section class="glass auth-card" aria-labelledby="t">
  <div class="card-head">
    <div class="badge-ico"><?= logo_svg() ?></div>
    <h2 id="t"><?= h($titles[$type]) ?></h2>
    <p class="muted">We sent a 6-digit code to <b><?= h(mask_email($user['email'])) ?></b>.
      It expires in 5 minutes<?= $type === 'register' ? ' — your account stays inactive until it is verified' : '' ?>.</p>
  </div>

  <form method="post" action="<?= h(url('otp')) ?>" novalidate id="otpForm">
    <?= csrf_field() ?>
    <div class="field">
      <label for="otp1">Verification code <span class="req" title="required">*</span></label>
      <div class="otp-boxes" id="otpBoxes">
        <?php for ($i = 1; $i <= 6; $i++): ?>
          <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" id="otp<?= $i ?>" class="otp-box" aria-label="Digit <?= $i ?>" autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>">
        <?php endfor; ?>
      </div>
      <input type="hidden" name="code" id="otpCode">
      <?= field_error('code', $error) ?>
    </div>
    <p class="muted center" id="otpTtl" data-ttl="<?= (int)$ttl ?>"><?= $ttl > 0 ? '' : 'This code has expired. Request a new one below.' ?></p>
    <button type="submit" class="btn primary block">Verify</button>
  </form>

  <div class="resend-row">
    <button type="button" class="btn ghost" id="resendBtn" data-cooldown="<?= (int)$cool ?>">Resend code</button>
    <span class="muted" id="resendInfo" role="status"></span>
  </div>
  <p class="links-row"><a href="<?= h(url($type === 'reset' ? 'forgot' : 'login')) ?>">Cancel</a></p>
</section>
<?php page_end(['otp']); ?>
