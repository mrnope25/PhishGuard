<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

// ---------------------------------------------------------------- CSRF
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }

/** Checks the POST token (or X-CSRF-Token header). Rejects and logs when missing/wrong. */
function csrf_require(bool $json = false): void {
    $sent = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sent !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent)) return;
    log_event('CSRF_REJECTED', null, $_SESSION['auth']['id'] ?? null, basename($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($json) json_out(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.'], 403);
    http_response_code(403);
    flash_set('error', 'Your session expired. Please try again.');
    redirect('login');
}

// ---------------------------------------------------------------- CAPTCHA (own PHP GD image, see captcha.php)
function captcha_check(string $input): bool {
    $answer = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);                              // one attempt per image
    if (!is_string($answer) || $answer === '') return false;
    $ok = hash_equals(strtolower($answer), strtolower(trim($input)));
    if (!$ok) log_event('CAPTCHA_FAILED', null, null, basename($_SERVER['SCRIPT_NAME'] ?? ''));
    return $ok;
}

// ---------------------------------------------------------------- IP blocking
function ip_block_left(): int {
    $row = q_one('SELECT MAX(blocked_until) AS u FROM ip_blocks WHERE ip_address = ? AND blocked_until > ?', [client_ip(), now_ts()]);
    return ($row && $row['u']) ? max(0, strtotime($row['u']) - time()) : 0;
}

function ip_block_message(int $left): string {
    return 'Too many failed attempts from your network. Please try again in ' . max(1, (int)ceil($left / 60)) . ' minute(s).';
}

function ip_check_threshold(): void {
    if (ip_block_left() > 0) return;
    $n = (int)q_val("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND ip_address = ? AND created_at >= ?",
        [client_ip(), date('Y-m-d H:i:s', time() - IP_BLOCK_WINDOW)]);
    if ($n >= IP_BLOCK_THRESHOLD) {
        q('INSERT INTO ip_blocks (ip_address, blocked_until, created_at) VALUES (?,?,?)', [client_ip(), ts_in(IP_BLOCK_DURATION), now_ts()]);
        log_event('IP_BLOCKED', null, null, "$n failures in 10 minutes");
    }
}

// ---------------------------------------------------------------- Lockout (per typed username, enforced in the DB)
function ukey(string $typed): string { return mb_substr(mb_strtolower(trim($typed)), 0, 100); }

function lock_state(string $typed): array {
    $r = q_one('SELECT fail_count, lock_until, alert_tier FROM login_state WHERE username_key = ?', [ukey($typed)]);
    $left = ($r && $r['lock_until']) ? max(0, strtotime($r['lock_until']) - time()) : 0;
    return ['fails' => (int)($r['fail_count'] ?? 0), 'locked' => $left, 'alert_tier' => (int)($r['alert_tier'] ?? 0)];
}

function reset_failures(string $typed): void {
    q('UPDATE login_state SET fail_count = 0, lock_until = NULL, alert_tier = 0, updated_at = ? WHERE username_key = ?', [now_ts(), ukey($typed)]);
}

/**
 * Counts one failed log-in (also used for wrong forgot-password answers).
 * Real and non-existent usernames go through exactly the same steps; only real ones get an alert email.
 */
function record_failure(string $typed, ?array $user, string $detail): array {
    log_event('LOGIN_FAILED', $typed, $user['id_number'] ?? null, $detail);
    $key = ukey($typed);
    $st = lock_state($typed);
    $fails = $st['fails'] + 1;
    $lockUntil = null; $tier = 0;
    if ($fails % 3 === 0) {
        $tier = min(3, intdiv($fails, 3));
        $lockUntil = ts_in(LOCK_TIERS[$tier]);
        log_event('LOCKOUT_TIER_' . $tier, $typed, $user['id_number'] ?? null, "$fails consecutive failures");
    }
    $alertTier = $st['alert_tier'];
    if ($tier > 0 && $user && $tier > $alertTier) {                 // once per tier, never per attempt
        $sent = send_lockout_alert($user, $fails);
        if ($sent) { $alertTier = $tier; log_event('ALERT_EMAIL_SENT', $user['username'], $user['id_number'], "lockout tier $tier"); }
    }
    $exists = q_val('SELECT COUNT(*) FROM login_state WHERE username_key = ?', [$key]);
    if ($exists) {
        q('UPDATE login_state SET fail_count = ?, lock_until = COALESCE(?, lock_until), alert_tier = ?, updated_at = ? WHERE username_key = ?',
            [$fails, $lockUntil, $alertTier, now_ts(), $key]);
    } else {
        q('INSERT INTO login_state (username_key, fail_count, lock_until, alert_tier, updated_at) VALUES (?,?,?,?,?)',
            [$key, $fails, $lockUntil, $alertTier, now_ts()]);
    }
    ip_check_threshold();
    return ['fails' => $fails, 'locked' => $lockUntil ? LOCK_TIERS[$tier] : 0];
}

function lock_message(int $secs): string { return "Too many failed attempts. Please wait $secs second(s) before trying again."; }

function send_lockout_alert(array $user, int $fails): bool {
    $body = "Security alert for your " . APP_NAME . " account\n\n"
          . "Failed log-in attempts: $fails\n"
          . "Date/time: " . ph_datetime() . "\n"
          . "IP address: " . client_ip() . "\n"
          . "Browser/device: " . (user_agent() ?: 'Unknown') . "\n\n"
          . "If this was not you, reset your password now:\n" . rtrim((string)cfg('base_url'), '/') . '/forgot' . "\n";
    return send_mail($user['email'], APP_NAME . ' security alert: repeated failed log-ins', $body);
}

function send_password_changed_email(array $user): bool {
    $body = "Your password was changed.\n\nDate/time: " . ph_datetime() . "\nIP address: " . client_ip()
          . "\nBrowser/device: " . (user_agent() ?: 'Unknown')
          . "\n\nIf this was not you, reset your password now:\n" . rtrim((string)cfg('base_url'), '/') . '/forgot' . "\n";
    return send_mail($user['email'], APP_NAME . ': Your password was changed', $body);
}

// ---------------------------------------------------------------- Sessions / auth
function auth(): ?array { return $_SESSION['auth'] ?? null; }

function session_wipe(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
    }
    session_destroy();
}

function no_cache_headers(): void {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/** Gate for every protected page. Enforces the 15-minute idle timeout and no-cache (back button). */
function require_login(): array {
    no_cache_headers();
    $a = auth();
    if (!$a) redirect('login');
    if (time() - (int)$a['last'] > IDLE_TIMEOUT) {
        session_wipe();
        session_start();
        flash_set('notice', 'You were logged out after 15 minutes of inactivity.');
        redirect('login');
    }
    $_SESSION['auth']['last'] = time();
    return $_SESSION['auth'];
}

function start_login_session(array $user): void {
    session_regenerate_id(true);                                    // new ID after log-in (fixation defence)
    $_SESSION = ['csrf' => bin2hex(random_bytes(32)),
        'auth' => ['id' => $user['id_number'], 'username' => $user['username'], 'role' => $user['role'], 'last' => time()]];
}

// Pre-login multi-step flows (OTP after password, registration OTP, password reset)
function flow_set(string $type, string $id, array $extra = []): void {
    $_SESSION['flow'] = array_merge(['type' => $type, 'id' => $id, 'at' => time()], $extra);
}
function flow_get(?string $type = null): ?array {
    $f = $_SESSION['flow'] ?? null;
    if (!$f || time() - $f['at'] > FLOW_TTL) { unset($_SESSION['flow']); return null; }
    return ($type === null || $f['type'] === $type) ? $f : null;
}
function flow_clear(): void { unset($_SESSION['flow']); }
