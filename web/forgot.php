<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

if ($a = auth()) { redirect($a['role'] === 'admin' ? 'admin' : 'dashboard'); }

if (isset($_GET['restart'])) { unset($_SESSION['reset']); redirect('forgot'); }

$errors = [];
$typed = '';
$ipLeft = ip_block_left();
$reset = $_SESSION['reset'] ?? null;
if ($reset && time() - $reset['at'] > FLOW_TTL) { unset($_SESSION['reset']); $reset = null; }

/** The 3 questions shown for an unknown username are derived from the name itself, so they stay stable between tries. */
function fake_questions(string $typed): array {
    $ids = array_keys(QUESTION_BANK);
    $seed = hash_hmac('sha256', ukey($typed), (string)cfg('otp_pepper'), true);
    $pick = [];
    for ($i = 0; count($pick) < 3; $i++) {
        $q = $ids[ord($seed[$i % strlen($seed)]) % count($ids)];
        if (!in_array($q, $pick, true)) $pick[] = $q;
    }
    return $pick;
}

if (is_post()) {
    csrf_require();
    $action = (string)($_POST['action'] ?? '');

    if ($ipLeft > 0) {
        $errors['general'] = ip_block_message($ipLeft);

    } elseif ($action === 'username') {
        $typed = trim((string)($_POST['username'] ?? ''));
        $_SESSION['last_user'] = $typed;
        if ($typed === '') $errors['username'] = 'Username is required.';
        if (trim((string)($_POST['captcha'] ?? '')) === '') $errors['captcha'] = 'Please type the characters shown in the image.';
        if (!$errors) {
            if (!captcha_check((string)$_POST['captcha'])) {
                $errors['captcha'] = 'Incorrect CAPTCHA. Please try the new image.';
            } else {
                $user = q_one('SELECT id_number, is_verified FROM users WHERE username = ?', [$typed]);
                $real = $user && $user['is_verified'];
                $qids = $real
                    ? array_map('intval', array_column(q_all('SELECT question_id FROM auth_answers WHERE id_number = ? ORDER BY question_id', [$user['id_number']]), 'question_id'))
                    : fake_questions($typed);
                $_SESSION['reset'] = ['typed' => $typed, 'qids' => $qids, 'real' => (bool)$real, 'at' => time()];
                $reset = $_SESSION['reset'];
            }
        }

    } elseif ($action === 'answer' && $reset) {
        $typed = $reset['typed'];
        $st = lock_state($typed);
        $qid = (int)($_POST['qid'] ?? 0);
        $a1 = trim((string)($_POST['answer'] ?? ''));
        $a2 = trim((string)($_POST['answer2'] ?? ''));
        if ($st['locked'] > 0) {
            $errors['locked'] = true;
        } else {
            if (!in_array($qid, $reset['qids'], true)) $errors['qid'] = 'Please choose one of the questions shown.';
            if ($e = v_answer($a1)) $errors['answer'] = $e;
            if (!isset($errors['answer']) && $a2 === '') $errors['answer2'] = 'Please re-enter your answer.';
            elseif (!isset($errors['answer']) && normalize_answer($a1) !== normalize_answer($a2)) $errors['answer2'] = 'Answers do not match.';
            if (!$errors) {
                $user = $reset['real'] ? q_one('SELECT * FROM users WHERE username = ?', [$typed]) : null;
                $hash = $user ? q_val('SELECT answer_hash FROM auth_answers WHERE id_number = ? AND question_id = ?', [$user['id_number'], $qid]) : null;
                $ok = verify_secret(normalize_answer($a1), $hash ?: dummy_hash()) && $user && $hash;
                if ($ok) {
                    unset($_SESSION['reset']);
                    log_event('RESET_REQUESTED', $user['username'], $user['id_number']);
                    flow_set('reset', $user['id_number'], ['stage' => 'otp']);
                    otp_issue($user, 'reset');
                    redirect('otp');
                }
                record_failure($typed, $user ?: null, 'forgot password: wrong answer');   // same lockout as the log-in page
                $errors['answer'] = 'Incorrect answer.';
            }
        }
    } else {
        unset($_SESSION['reset']); $reset = null;
    }
}

$typedForLock = $reset['typed'] ?? $typed ?: (string)($_SESSION['last_user'] ?? '');
$st = $typedForLock !== '' ? lock_state($typedForLock) : ['locked' => 0];
$locked = $reset ? max($st['locked'], $ipLeft) : $ipLeft;

page_start(['title' => 'Forgot Password', 'nav' => 'public', 'main' => 'scroll']);
?>
<section class="glass auth-card" aria-labelledby="t">
  <div class="card-head">
    <div class="badge-ico"><?= logo_svg() ?></div>
    <h2 id="t">Forgot password</h2>
    <p class="muted"><?= $reset ? 'Answer one of your security questions to continue.' : 'Enter your username and we’ll start the reset.' ?></p>
  </div>

  <?php if (!empty($errors['general'])): ?><div class="alert bad" role="alert"><?= h($errors['general']) ?></div><?php endif; ?>
  <div class="alert warn lockbar" id="lockbar" data-lock="<?= (int)$locked ?>" <?= $locked > 0 ? '' : 'hidden' ?>>
    Too many failed attempts. Try again in <b id="lockLeft"><?= (int)$locked ?></b> second(s).
  </div>

<?php if (!$reset): ?>
  <form method="post" action="<?= h(url('forgot')) ?>" novalidate autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="username">
    <div class="field">
      <?= field_label('username', 'Username') ?>
      <input type="text" id="username" name="username" value="<?= h($typed) ?>" maxlength="100" autofocus>
      <?= field_error('username', $errors['username'] ?? null) ?>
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
    <button type="submit" class="btn primary block" <?= $ipLeft > 0 ? 'disabled' : '' ?>>Continue</button>
  </form>
<?php else: ?>
  <form method="post" action="<?= h(url('forgot')) ?>" novalidate autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="answer">
    <fieldset class="field">
      <legend>Choose the following question <span class="req" title="required">*</span></legend>
      <?php foreach ($reset['qids'] as $i => $qid): ?>
        <label class="radio"><input type="radio" name="qid" value="<?= (int)$qid ?>" <?= ((int)($_POST['qid'] ?? 0) === (int)$qid || (!isset($_POST['qid']) && $i === 0)) ? 'checked' : '' ?>>
          <span><?= h(QUESTION_BANK[$qid]) ?></span></label>
      <?php endforeach; ?>
      <?= field_error('qid', $errors['qid'] ?? null) ?>
    </fieldset>
    <div class="field">
      <?= field_label('answer', 'Your Answer') ?>
      <input type="password" id="answer" name="answer" maxlength="50" autocomplete="off">
      <?= field_error('answer', $errors['answer'] ?? null) ?>
    </div>
    <div class="field">
      <?= field_label('answer2', 'Re-enter Answer') ?>
      <input type="password" id="answer2" name="answer2" maxlength="50" autocomplete="off">
      <?= field_error('answer2', $errors['answer2'] ?? null) ?>
      <label class="check"><input type="checkbox" data-toggle-pass="answer,answer2"> Show answers</label>
    </div>
    <button type="submit" class="btn primary block" data-lockable <?= $locked > 0 ? 'disabled' : '' ?>>Send reset code</button>
  </form>
  <p class="links-row"><a href="<?= h(url('forgot?restart=1')) ?>">Use a different username</a></p>
<?php endif; ?>
  <p class="links-row"><a href="<?= h(url('login')) ?>">Back to Log-in</a></p>
</section>
<?php page_end(['login']); ?>
