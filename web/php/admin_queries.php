<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

const EVENT_TYPES = ['REGISTERED', 'ACCOUNT_VERIFIED', 'LOGIN_SUCCESS', 'LOGIN_FAILED', 'OTP_SENT', 'OTP_FAILED',
    'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3', 'IP_BLOCKED', 'ALERT_EMAIL_SENT', 'RESET_REQUESTED',
    'PASSWORD_CHANGED', 'CAPTCHA_FAILED', 'CSRF_REJECTED', 'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED', 'SCAN_LINK', 'SCAN_IMAGE', 'THREAT_REPORTED', 'PHOTO_UPLOADED'];

function admin_filters_from(array $src): array {
    $f = ['from' => '', 'to' => '', 'type' => '', 'user' => '', 'ip' => ''];
    foreach (['from', 'to'] as $k) {
        $v = trim((string)($src[$k] ?? ''));
        $f[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }
    $t = trim((string)($src['type'] ?? ''));
    $f['type'] = in_array($t, EVENT_TYPES, true) ? $t : '';
    $f['user'] = mb_substr(trim((string)($src['user'] ?? '')), 0, 100);
    $f['ip']   = preg_replace('/[^0-9a-fA-F:.]/', '', mb_substr(trim((string)($src['ip'] ?? '')), 0, 45));
    return $f;
}

function like_escape(string $s): string { return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s); }

/** Everything the security dashboard shows. Read-only: SELECT statements only. */
function admin_dashboard_data(array $f): array {
    $now = now_ts();
    $todayStart = date('Y-m-d 00:00:00');
    $count = fn(string $type) => (int)q_val('SELECT COUNT(*) FROM activity_log WHERE event_type = ? AND created_at >= ?', [$type, $todayStart]);

    $cards = [
        'login_success'  => $count('LOGIN_SUCCESS'),
        'login_failed'   => $count('LOGIN_FAILED'),
        'locked_now'     => (int)q_val('SELECT COUNT(*) FROM login_state WHERE lock_until > ?', [$now]),
        'ips_blocked'    => (int)q_val('SELECT COUNT(DISTINCT ip_address) FROM ip_blocks WHERE blocked_until > ?', [$now]),
        'otp_sent'       => $count('OTP_SENT'),
        'otp_failed'     => $count('OTP_FAILED'),
        'alerts_sent'    => $count('ALERT_EMAIL_SENT'),
    ];

    // Failed log-ins per hour, last 24 hours
    $hourStart = strtotime(date('Y-m-d H:00:00'));
    $labels = []; $values = [];
    for ($i = 23; $i >= 0; $i--) { $labels[] = date('gA', $hourStart - $i * 3600); $values[] = 0; }
    $rows = q_all("SELECT created_at FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?", [date('Y-m-d H:i:s', $hourStart - 23 * 3600)]);
    foreach ($rows as $r) {
        $idx = 23 - (int)floor(($hourStart + 3599 - strtotime($r['created_at'])) / 3600);
        if ($idx >= 0 && $idx <= 23) $values[$idx]++;
    }

    // Top 5 IPs by failures in 24h
    $top = q_all("SELECT ip_address, COUNT(*) AS failures FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
                  GROUP BY ip_address ORDER BY failures DESC LIMIT 5", [date('Y-m-d H:i:s', time() - 86400)]);
    foreach ($top as &$t) {
        $t['failures'] = (int)$t['failures'];
        $t['blocked'] = (bool)q_val('SELECT COUNT(*) FROM ip_blocks WHERE ip_address = ? AND blocked_until > ?', [$t['ip_address'], $now]);
    }
    unset($t);

    $flags = q_all('SELECT pattern, target, flag_date, details, created_at FROM security_flags ORDER BY id DESC LIMIT 20');

    // Latest 50 events with filters (all values bound as parameters)
    $where = []; $p = [];
    if ($f['from'] !== '') { $where[] = 'created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
    if ($f['to']   !== '') { $where[] = 'created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
    if ($f['type'] !== '') { $where[] = 'event_type = ?';  $p[] = $f['type']; }
    if ($f['user'] !== '') { $where[] = "username_typed LIKE ? ESCAPE '!'"; $p[] = '%' . like_escape($f['user']) . '%'; }
    if ($f['ip']   !== '') { $where[] = "ip_address LIKE ? ESCAPE '!'";     $p[] = like_escape($f['ip']) . '%'; }
    $sql = 'SELECT id, event_type, username_typed, user_id, ip_address, user_agent, details, created_at FROM activity_log'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 50';
    $events = q_all($sql, $p);

    return ['generated_at' => date('g:i:s A'), 'cards' => $cards, 'chart' => ['labels' => $labels, 'values' => $values],
            'top_ips' => $top, 'flags' => $flags, 'events' => $events];
}
