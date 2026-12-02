<?php
// Keeps the session alive when the person is active (called by js/idle.js), or confirms they are still logged in.
define('PG', true);
define('PG_JSON', true);
require __DIR__ . '/bootstrap.php';
if (!is_post()) { not_found(); }
no_cache_headers();
csrf_require(true);

$a = auth();
if (!$a || time() - (int)$a['last'] > IDLE_TIMEOUT) {
    if ($a) { session_wipe(); }
    json_out(['ok' => false, 'expired' => true], 401);
}
$_SESSION['auth']['last'] = time();
json_out(['ok' => true]);
