<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

const OTP_PURPOSE_LABEL = [
    'register' => 'verify your new account',
    'login'    => 'complete your log-in',
    'reset'    => 'reset your password',
];

function otp_last_sent(string $id, string $purpose): ?string {
    return q_val('SELECT MAX(created_at) FROM otps WHERE id_number = ? AND purpose = ?', [$id, $purpose]);
}

function otp_cooldown_left(string $id, string $purpose): int {
    $last = otp_last_sent($id, $purpose);
    return $last ? max(0, OTP_COOLDOWN - (time() - strtotime($last))) : 0;
}

function otp_sends_in_window(string $id, string $purpose): int {
    return (int)q_val('SELECT COUNT(*) FROM otps WHERE id_number = ? AND purpose = ? AND created_at >= ?',
        [$id, $purpose, date('Y-m-d H:i:s', time() - OTP_WINDOW)]);
}

function otp_active_row(string $id, string $purpose): ?array {
    return q_one('SELECT * FROM otps WHERE id_number = ? AND purpose = ? AND used = 0 AND cancelled = 0
                  AND attempts < ? AND expires_at > ? ORDER BY id DESC LIMIT 1',
                  [$id, $purpose, OTP_MAX_TRIES, now_ts()]);
}

/**
 * Create + email a fresh OTP (any older one is cancelled).
 * @return array{ok:bool,error:?string,cooldown:int,sent:bool}
 */
function otp_issue(array $user, string $purpose, bool $isResend = false): array {
    $id = $user['id_number'];
    $left = otp_cooldown_left($id, $purpose);
    if ($left > 0) {                                  // cooldown: keep the current code, do not send another
        return ['ok' => $isResend ? false : (bool)otp_active_row($id, $purpose), 'error' => $isResend ? "Please wait $left seconds before requesting another code." : null, 'cooldown' => $left, 'sent' => false];
    }
    if (otp_sends_in_window($id, $purpose) > OTP_MAX_RESENDS) {
        return ['ok' => false, 'error' => 'Too many codes requested. Please wait 15 minutes and try again.', 'cooldown' => 0, 'sent' => false];
    }
    q('UPDATE otps SET cancelled = 1 WHERE id_number = ? AND purpose = ? AND used = 0 AND cancelled = 0', [$id, $purpose]);

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);    // CSPRNG, never rand()
    q('INSERT INTO otps (id_number, purpose, code_hash, attempts, used, cancelled, expires_at, created_at)
       VALUES (?,?,?,?,?,?,?,?)', [$id, $purpose, otp_hmac($code, $id, $purpose), 0, 0, 0, ts_in(OTP_TTL), now_ts()]);

    $expires = date('g:i:s A', time() + OTP_TTL);
    $body = APP_NAME . " — code to " . OTP_PURPOSE_LABEL[$purpose] . "\n\n"
          . "Your verification code: $code\n\n"
          . "This code expires in 5 minutes (at $expires Philippine Time) and can be used only once.\n\n"
          . "If you did not request this code, ignore this email and consider changing your password.\n";
    $sent = send_mail($user['email'], APP_NAME . ' verification code', $body);
    log_event('OTP_SENT', $user['username'], $id, $purpose . ($sent ? '' : ' (email delivery failed)'));
    return ['ok' => $sent, 'error' => $sent ? null : 'We could not send the email right now. Please try again shortly.', 'cooldown' => OTP_COOLDOWN, 'sent' => $sent];
}

/** @return array{ok:bool,msg:string} */
function otp_verify(array $user, string $purpose, string $code): array {
    $id = $user['id_number'];
    if (!preg_match('/^\d{6}$/', $code)) return ['ok' => false, 'msg' => 'Enter the 6-digit code.'];

    $row = q_one('SELECT * FROM otps WHERE id_number = ? AND purpose = ? ORDER BY id DESC LIMIT 1', [$id, $purpose]);
    $dead = 'This code is no longer valid. Please request a new one.';
    if (!$row || $row['used'] || $row['cancelled'] || (int)$row['attempts'] >= OTP_MAX_TRIES || strtotime($row['expires_at']) <= time()) {
        log_event('OTP_FAILED', $user['username'], $id, $purpose . ': no valid code');
        return ['ok' => false, 'msg' => $dead];
    }
    if (hash_equals($row['code_hash'], otp_hmac($code, $id, $purpose))) {
        q('UPDATE otps SET used = 1 WHERE id = ?', [$row['id']]);          // single use
        return ['ok' => true, 'msg' => ''];
    }
    $attempts = (int)$row['attempts'] + 1;
    $cancel = $attempts >= OTP_MAX_TRIES ? 1 : 0;
    q('UPDATE otps SET attempts = ?, cancelled = ? WHERE id = ?', [$attempts, $cancel, $row['id']]);
    log_event('OTP_FAILED', $user['username'], $id, $purpose . ": wrong code ($attempts/" . OTP_MAX_TRIES . ')');
    return ['ok' => false, 'msg' => $cancel
        ? 'Too many wrong attempts. This code has been cancelled. Please request a new one.'
        : 'Incorrect code. ' . (OTP_MAX_TRIES - $attempts) . ' attempt(s) left.'];
}
