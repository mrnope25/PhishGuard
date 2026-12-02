<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

if ($a = auth()) { redirect($a['role'] === 'admin' ? 'admin' : 'dashboard'); }

$steps = ['Profile', 'Address', 'Account', 'Details', 'Security', 'Verify'];
$today = date('Y-m-d');

/** Text input with label above and error slot below. */
function in(string $name, string $label, ?bool $req = true, array $a = []): void {
    $attrs = '';
    foreach ($a + ['type' => 'text', 'maxlength' => '50', 'autocomplete' => 'off'] as $k => $v) { $attrs .= ' ' . h($k) . '="' . h($v) . '"'; }
    echo '<div class="field">' . field_label($name, $label, $req) . '<input id="' . h($name) . '" name="' . h($name) . '"' . $attrs . '>' . field_error($name) . '</div>';
}
function sel(string $name, string $label, array $opts, ?bool $req = true, string $ph = 'Select…'): void {
    echo '<div class="field">' . field_label($name, $label, $req) . '<select id="' . h($name) . '" name="' . h($name) . '"><option value="">' . h($ph) . '</option>';
    foreach ($opts as $v => $t) { echo '<option value="' . h($v) . '">' . h($t) . '</option>'; }
    echo '</select>' . field_error($name) . '</div>';
}

page_start(['title' => 'Register', 'nav' => 'register', 'main' => 'scroll']);
?>
<section class="glass wizard" id="wizard" aria-labelledby="t" data-total="<?= count($steps) ?>">
  <div class="card-head">
    <h2 id="t">Create your account</h2>
    <p class="muted">Step <b id="stepNow">1</b> of <?= count($steps) ?> — <span id="stepName"><?= h($steps[0]) ?></span></p>
  </div>

  <ol class="stepper" aria-label="Registration progress">
    <?php foreach ($steps as $i => $s): ?>
      <li data-ind="<?= $i + 1 ?>" class="<?= $i === 0 ? 'current' : '' ?>"><span><?= $i + 1 ?></span><em><?= h($s) ?></em></li>
    <?php endforeach; ?>
  </ol>
  <div class="progress"><div class="progress-bar" id="progressBar"></div></div>

  <div class="alert bad" id="formAlert" role="alert" hidden></div>

  <form id="regForm" novalidate autocomplete="off" data-today="<?= h($today) ?>" data-submit="<?= h(url('php/register_submit')) ?>"
        data-check="<?= h(url('php/check_availability')) ?>">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label for="website">Website</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>

    <!-- Step 1 · Profile -->
    <div class="step active" data-step="1" data-title="<?= h($steps[0]) ?>">
      <?php in('id_number', 'ID Number', true, ['placeholder' => 'xxxx-xxxx', 'maxlength' => '9', 'inputmode' => 'numeric']); ?>
      <div class="grid2">
        <?php in('first_name', 'First Name'); in('middle_name', 'Middle Name', false); ?>
      </div>
      <div class="grid2">
        <?php in('family_name', 'Family Name'); ?>
        <div class="field">
          <?= field_label('name_ext', 'Name Extension', false) ?>
          <select id="name_ext" name="name_ext"><option value="">None</option>
            <?php foreach (NAME_EXT_CHOICES as $e): ?><option value="<?= h($e) ?>"><?= h($e) ?></option><?php endforeach; ?></select>
          <?= field_error('name_ext') ?>
          <input type="text" id="name_ext_other" name="name_ext_other" maxlength="4" placeholder="I, II, III, IV, IX, X" class="mt" hidden>
          <?= field_error('name_ext_other') ?>
        </div>
      </div>
      <div class="grid2">
        <?php in('birthdate', 'Birthdate', true, ['type' => 'date', 'max' => $today, 'maxlength' => '10']); in('age', 'Age', true, ['type' => 'text', 'readonly' => 'readonly', 'tabindex' => '-1', 'placeholder' => 'Auto-calculated']); ?>
      </div>
    </div>

    <!-- Step 2 · Address -->
    <div class="step" data-step="2" data-title="<?= h($steps[1]) ?>">
      <?php in('purok', 'Purok/Street', true, ['placeholder' => 'e.g. Purok 5 Mabini Street']); ?>
      <div class="grid2">
        <?php in('barangay', 'Barangay'); in('city', 'Municipality/City'); ?>
      </div>
      <div class="grid2">
        <?php in('province', 'Province'); in('country', 'Country', true, ['value' => 'Philippines']); ?>
      </div>
      <?php in('zip', 'ZIP Code', true, ['maxlength' => '4', 'inputmode' => 'numeric', 'placeholder' => '7000']); ?>
    </div>

    <!-- Step 3 · Account -->
    <div class="step" data-step="3" data-title="<?= h($steps[2]) ?>">
      <?php in('email', 'Email', true, ['type' => 'email', 'maxlength' => '100', 'placeholder' => 'you@example.com']); ?>
      <div class="field">
        <?= field_label('username', 'Username') ?>
        <input id="username" name="username" type="text" maxlength="18" autocomplete="off" placeholder="6–18 letters/digits, starts with a letter">
        <p class="hint" id="usernameHint" data-state=""></p>
        <?= field_error('username') ?>
      </div>
      <div class="field">
        <?= field_label('password', 'Password') ?>
        <input id="password" name="password" type="password" maxlength="64" autocomplete="new-password">
        <div class="meter" data-meter="password"><span class="bar"></span></div>
        <p class="meter-label" data-meter-label="password"></p>
        <?= field_error('password') ?>
      </div>
      <div class="field">
        <?= field_label('password2', 'Re-enter Password') ?>
        <input id="password2" name="password2" type="password" maxlength="64" autocomplete="new-password">
        <?= field_error('password2') ?>
        <label class="check"><input type="checkbox" data-toggle-pass="password,password2"> Show Password</label>
      </div>
    </div>

    <!-- Step 4 · Details (system fields) -->
    <div class="step" data-step="4" data-title="<?= h($steps[3]) ?>">
      <?php in('phone', 'Mobile Number', true, ['placeholder' => '09xx-xxx-xxxx', 'maxlength' => '13', 'inputmode' => 'numeric']);
            sel('account_type', 'Preferred Scan Type', array_combine(SCAN_TYPES, SCAN_TYPES));
            sel('scam_channel', 'Where do scams reach you most?', array_combine(SCAM_CHANNELS, SCAM_CHANNELS)); ?>
      <div class="field">
        <?= field_label('purpose', 'How will you use PhishGuard?') ?>
        <textarea id="purpose" name="purpose" rows="3" maxlength="200" placeholder="10–200 characters"></textarea>
        <p class="hint" id="purposeCount">0 / 200</p>
        <?= field_error('purpose') ?>
      </div>
    </div>

    <!-- Step 5 · Security questions -->
    <div class="step" data-step="5" data-title="<?= h($steps[4]) ?>">
      <p class="muted small">Answer the three security questions below. You will use one of them if you ever forget your password. Answers use letters and spaces only.</p>
      <?php foreach (AUTH_QUESTION_IDS as $i => $qid): $n = $i + 1; ?>
        <div class="qa">
          <input type="hidden" name="q<?= $n ?>" value="<?= (int)$qid ?>">
          <p class="muted small"><b>Security Question <?= $n ?>:</b> <?= h(QUESTION_BANK[$qid]) ?></p>
          <?php in("a$n", "Answer $n", true, ['maxlength' => '50']); ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Step 6 · Verify -->
    <div class="step" data-step="6" data-title="<?= h($steps[5]) ?>">
      <div class="field">
        <?= field_label('captcha', 'CAPTCHA') ?>
        <div class="captcha-row">
          <img class="captcha-img" alt="CAPTCHA image" width="190" height="62" data-captcha data-src="<?= h(url('captcha')) ?>">
          <button type="button" class="btn ghost icon-btn" data-captcha-refresh aria-label="Get a new image" title="New image">&#8635;</button>
        </div>
        <input type="text" id="captcha" name="captcha" maxlength="8" autocomplete="off" placeholder="Type the characters">
        <?= field_error('captcha') ?>
      </div>
      <div class="field">
        <label class="check consent"><input type="checkbox" id="consent" name="consent" value="1">
          <span>I have read and agree to the <a href="<?= h(url('privacy')) ?>" target="_blank" rel="noopener">Privacy Notice</a> (RA 10173). <span class="req">*</span></span></label>
        <?= field_error('consent') ?>
      </div>
      <p class="muted small">After you submit, we will email a 6-digit code to verify your address. Your account stays inactive until then.</p>
    </div>

    <div class="wiz-actions">
      <button type="button" class="btn ghost" id="btnBack" hidden>Back</button>
      <span class="spacer"></span>
      <button type="button" class="btn primary" id="btnNext">Next</button>
      <button type="submit" class="btn primary" id="btnSubmit" hidden>Create account</button>
    </div>
  </form>
  <p class="links-row">Already have an account? <a href="<?= h(url('login')) ?>">Log-in</a></p>
</section>
<?php page_end(['validators', 'password-meter', 'register']); ?>
