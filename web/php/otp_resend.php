<?php
define('PG', true);
define('PG_JSON', true);
require __DIR__ . '/bootstrap.php';
if (!is_post()) { not_found(); }
csrf_require(true);

$flow = flow_get();
if (!$flow || !in_array($flow['type'], ['login', 'register', 'reset'], true)) {
    json_out(['ok' => false, 'error' => 'Your session expired. Please start again.', 'expired' => true], 401);
}
if (($left = ip_block_left()) > 0) { json_out(['ok' => false, 'error' => ip_block_message($left)], 429); }

$user = q_one('SELECT id_number, email, username FROM users WHERE id_number = ?', [$flow['id']]);
if (!$user) { json_out(['ok' => false, 'error' => 'Your session expired. Please start again.', 'expired' => true], 401); }

$r = otp_issue($user, $flow['type'], true);
json_out(['ok' => $r['ok'], 'error' => $r['error'], 'cooldown' => $r['cooldown'], 'ttl' => OTP_TTL]);
