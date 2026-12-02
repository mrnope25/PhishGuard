<?php
// JSON feed for the security dashboard (auto-refresh every 60 s). Admin session required.
define('PG', true);
define('PG_JSON', true);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/admin_queries.php';
no_cache_headers();

$a = auth();
if (!$a || time() - (int)$a['last'] > IDLE_TIMEOUT || $a['role'] !== 'admin') {
    if ($a && $a['role'] !== 'admin') { log_event('ADMIN_ACCESS_DENIED', $a['username'], $a['id'], 'admin_data'); }
    json_out(['ok' => false, 'error' => 'Access denied'], $a ? 403 : 401);
}
$_SESSION['auth']['last'] = time();
json_out(['ok' => true] + admin_dashboard_data(admin_filters_from($_GET)));
