<?php
/**
 * Monitoring script — run from the command line only:   php scripts/monitor.php
 * Reads the last 24 hours of activity_log, writes findings to security_flags (one per pattern + target + day)
 * and prints a console summary. SELECT/INSERT with prepared statements only.
 */
if (PHP_SAPI !== 'cli') {                       // never runnable from a browser
    http_response_code(404);
    exit('Page Not Found');
}

define('PG', true);
define('PG_ROOT', dirname(__DIR__));
define('PG_WEB', PG_ROOT . '/web');
define('PG_BASE', '');
require PG_WEB . '/php/constants.php';
require PG_WEB . '/php/helpers.php';
require PG_WEB . '/php/db.php';

date_default_timezone_set(cfg('timezone') ?: 'Asia/Manila');
$since = date('Y-m-d H:i:s', time() - 86400);
$today = date('Y-m-d');
$new = [];

function flag(string $pattern, string $target, string $details): bool {
    global $today, $new;
    $exists = q_val('SELECT COUNT(*) FROM security_flags WHERE pattern = ? AND target = ? AND flag_date = ?', [$pattern, $target, $today]);
    if ($exists) return false;                                   // no duplicate for the same pattern + target on the same day
    q('INSERT INTO security_flags (pattern, target, flag_date, details, created_at) VALUES (?,?,?,?,?)',
        [$pattern, $target, $today, mb_substr($details, 0, 255), date('Y-m-d H:i:s')]);
    $GLOBALS['new'][] = "$pattern → $target ($details)";
    return true;
}

$found = ['IP_OVER_THRESHOLD' => 0, 'ACCOUNT_TARGETED' => 0, 'OTP_GUESSING' => 0, 'OFF_HOURS_LOGIN' => 0];

// 1. One IP with failures >= threshold, across any usernames
foreach (q_all("SELECT ip_address, COUNT(*) AS n FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
                GROUP BY ip_address HAVING COUNT(*) >= " . (int)IP_BLOCK_THRESHOLD, [$since]) as $r) {
    $found['IP_OVER_THRESHOLD']++;
    flag('IP_OVER_THRESHOLD', $r['ip_address'], $r['n'] . ' failed log-ins in 24h');
}

// 2. One username with failures from 3 or more different IPs
foreach (q_all("SELECT username_typed, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS n FROM activity_log
                WHERE event_type = 'LOGIN_FAILED' AND username_typed IS NOT NULL AND created_at >= ?
                GROUP BY username_typed HAVING COUNT(DISTINCT ip_address) >= 3", [$since]) as $r) {
    $found['ACCOUNT_TARGETED']++;
    flag('ACCOUNT_TARGETED', $r['username_typed'], $r['n'] . ' failures from ' . $r['ips'] . ' different IPs');
}

// 3. 5 or more OTP_FAILED for one account within 10 minutes (sliding window)
$byUser = [];
foreach (q_all("SELECT user_id, created_at FROM activity_log WHERE event_type = 'OTP_FAILED' AND user_id IS NOT NULL
                AND created_at >= ? ORDER BY user_id, created_at", [$since]) as $r) {
    $byUser[$r['user_id']][] = strtotime($r['created_at']);
}
foreach ($byUser as $uid => $times) {
    for ($i = 0; $i + 4 < count($times); $i++) {
        if ($times[$i + 4] - $times[$i] <= 600) {
            $found['OTP_GUESSING']++;
            flag('OTP_GUESSING', (string)$uid, '5+ failed OTP codes within 10 minutes');
            break;
        }
    }
}

// 4. Successful log-in between 12:00 AM and 5:00 AM Philippine time
foreach (q_all("SELECT user_id, username_typed, created_at FROM activity_log WHERE event_type = 'LOGIN_SUCCESS' AND created_at >= ?", [$since]) as $r) {
    if ((int)date('G', strtotime($r['created_at'])) < 5) {
        $found['OFF_HOURS_LOGIN']++;
        flag('OFF_HOURS_LOGIN', (string)($r['username_typed'] ?: $r['user_id']), 'log-in at ' . date('g:i A', strtotime($r['created_at'])));
    }
}

echo "PhishGuard monitor — " . date('Y-m-d g:i:s A') . " (Philippine time)\n";
echo "Window: last 24 hours\n\n";
foreach ($found as $k => $n) { printf("  %-20s %d matched\n", $k, $n); }
echo "\nNew flags written: " . count($new) . "\n";
foreach ($new as $line) echo "  + $line\n";
echo count($new) === 0 ? "Nothing new to report.\n" : '';
