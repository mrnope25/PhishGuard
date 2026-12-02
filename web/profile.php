<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = require_login();
if ($a['role'] === 'admin') { redirect('admin'); }
$uid = $a['id'];
$u = q_one('SELECT * FROM users WHERE id_number = ?', [$uid]);
if (!$u) { session_wipe(); redirect('login'); }

$photoErr = null;
$pw = ['current' => null, 'password' => null, 'password2' => null];

if (is_post()) {
    csrf_require();
    $form = (string)($_POST['form'] ?? '');

    if ($form === 'photo') {
        $f = $_FILES['photo'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $photoErr = 'Choose a photo first, then click Save Changes.';
        } elseif (($f['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'] ?? '')) {
            $photoErr = 'The upload failed. Please try again.';
        } elseif ((int)$f['size'] > AVATAR_MAX_BYTES) {
            $photoErr = 'The photo is too large. Maximum size is 2 MB.';
        } else {
            $info = @getimagesize($f['tmp_name']);
            $map = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
            if (!$info || !isset($map[$info['mime'] ?? ''])) {
                $photoErr = 'Only PNG, JPG, JPEG, and WEBP images are allowed.';
            } else {
                $dir = PG_ROOT . '/storage/avatars';
                if (!is_dir($dir)) { mkdir($dir, 0750, true); }
                foreach (glob($dir . '/' . $uid . '.*') ?: [] as $old) { @unlink($old); }
                move_uploaded_file($f['tmp_name'], $dir . '/' . $uid . '.' . $map[$info['mime']]);
                log_event('PHOTO_UPLOADED', $u['username'], $uid);
                flash_set('notice', 'Your profile photo was updated.');
                redirect('profile');
            }
        }
    } elseif ($form === 'password') {
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        $new2 = (string)($_POST['password2'] ?? '');
        if (!verify_secret($cur, $u['password_hash'])) {
            $pw['current'] = 'Your current password is incorrect.';
        } elseif ($e = v_password($new, $u['username'])) {
            $pw['password'] = $e;
        } elseif ($new2 === '' || $new !== $new2) {
            $pw['password2'] = 'Passwords do not match.';
        } else {
            $recent = q_all('SELECT hash FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT ' . (int)PASSWORD_HISTORY, [$uid]);
            $recent[] = ['hash' => $u['password_hash']];
            foreach ($recent as $r) {
                if (verify_secret($new, $r['hash'])) { $pw['password'] = 'You cannot reuse a recent password.'; break; }
            }
            if ($pw['password'] === null) {
                $hash = hash_secret($new);
                $pdo = db();
                $pdo->beginTransaction();
                q('UPDATE users SET password_hash = ? WHERE id_number = ?', [$hash, $uid]);
                q('INSERT INTO password_history (id_number, hash, created_at) VALUES (?,?,?)', [$uid, $hash, now_ts()]);
                q('UPDATE otps SET cancelled = 1 WHERE id_number = ? AND used = 0 AND cancelled = 0', [$uid]);
                $pdo->commit();
                session_regenerate_id(true);
                log_event('PASSWORD_CHANGED', $u['username'], $uid);
                if (send_password_changed_email($u)) { log_event('ALERT_EMAIL_SENT', $u['username'], $uid, 'password changed'); }
                flash_set('notice', 'Your password was changed successfully.');
                redirect('profile');
            }
        }
    }
}

$fullName = trim($u['first_name'] . ' ' . ($u['middle_name'] ? $u['middle_name'] . ' ' : '') . $u['family_name'] . ($u['name_ext'] ? ' ' . $u['name_ext'] : ''));
$avatar = avatar_file($uid);
$avUrl = $avatar ? url('avatar') . '?v=' . (int)filemtime($avatar) : '';
$initial = mb_strtoupper(mb_substr((string)$u['first_name'], 0, 1));

page_start(['title' => 'My Profile', 'nav' => 'user', 'active' => '', 'protected' => true, 'main' => 'scroll']);
shell_head('user', 'My Profile', 'My Profile', 'Manage your personal information and account security.');
?>
<div class="profile-grid">
  <section class="glass wide-card">
    <h3><?= icon('user') ?>Profile Information</h3>
    <p class="muted small">Upload a profile picture. Your name and email are set during registration.</p>

    <div class="field">
      <label for="fullName">Full Name</label>
      <input type="text" id="fullName" value="<?= h($fullName) ?>" readonly>
    </div>
    <div class="field">
      <label for="emailAddr">Email Address</label>
      <input type="email" id="emailAddr" value="<?= h($u['email']) ?>" readonly>
    </div>

    <form method="post" action="<?= h(url('profile')) ?>" enctype="multipart/form-data" id="photoForm" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form" value="photo">
      <label class="photo-drop" for="photo">
        <span class="photo-frame" id="photoFrame">
          <?php if ($avUrl): ?><img id="photoPreview" src="<?= h($avUrl) ?>" alt="Your profile photo"><?php else: ?><img id="photoPreview" src="" alt="Your profile photo" hidden><span id="photoInitial"><?= h($initial) ?></span><?php endif; ?>
        </span>
        <span class="help-text">Choose an image from your device to use as your profile picture (PNG, JPG, or WEBP, up to 2 MB).</span>
        <span class="btn ghost"><?= icon('upload') ?> Upload / Change Photo</span>
        <input class="visually-hidden" type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp">
      </label>
      <?php if ($photoErr): ?><p class="err" role="alert"><?= h($photoErr) ?></p><?php endif; ?>
      <div class="row-end"><button type="submit" class="btn primary">Save Changes</button></div>
    </form>
  </section>

  <section class="glass wide-card">
    <h3><?= icon('shield') ?>Change Password</h3>
    <p class="muted small">Keep your PhishGuard account secure.</p>
    <form method="post" action="<?= h(url('profile')) ?>" novalidate autocomplete="off" data-username="<?= h($u['username']) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form" value="password">
      <div class="field">
        <label for="current">Current Password</label>
        <input type="password" id="current" name="current" maxlength="64" autocomplete="current-password" placeholder="Enter current password">
        <?= field_error('current', $pw['current']) ?>
      </div>
      <div class="field">
        <label for="password">New Password</label>
        <input type="password" id="password" name="password" maxlength="64" autocomplete="new-password" placeholder="Enter new password">
        <div class="meter" data-meter="password"><span class="bar"></span></div>
        <p class="meter-label" data-meter-label="password"></p>
        <?= field_error('password', $pw['password']) ?>
      </div>
      <div class="field">
        <label for="password2">Confirm New Password</label>
        <input type="password" id="password2" name="password2" maxlength="64" autocomplete="new-password" placeholder="Confirm new password">
        <?= field_error('password2', $pw['password2']) ?>
        <label class="check"><input type="checkbox" data-toggle-pass="current,password,password2"> Show Password</label>
      </div>
      <div class="row-end"><button type="submit" class="btn primary">Update Password</button></div>
    </form>
  </section>
</div>
<?php page_end(['validators', 'password-meter', 'profile']); ?>
