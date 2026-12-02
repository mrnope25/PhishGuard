<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = require_login();
if (!is_post()) { redirect('dashboard'); }
csrf_require();

$sid  = (int)($_POST['scan_id'] ?? 0);
$note = mb_substr(trim((string)($_POST['details'] ?? '')), 0, 150);
$scan = $sid > 0 ? scan_owned($a['id'], $sid) : null;
$detail = $scan
    ? 'scan #' . $scan['id'] . ' (' . $scan['result'] . '): ' . $scan['target']
    : ($note !== '' ? $note : 'reported from the app');
log_event('THREAT_REPORTED', null, $a['id'], $detail);
flash_set('notice', 'Thank you. Your report has been recorded.');

$return = (string)($_POST['return'] ?? 'dashboard');
if (!in_array($return, ['dashboard', 'link_scanner', 'image_scanner', 'scan_history'], true)) { $return = 'dashboard'; }
redirect($return);
