<?php
// Live availability check used while typing (username) and when leaving a field (email, ID Number).
define('PG', true);
define('PG_JSON', true);
require __DIR__ . '/bootstrap.php';
if (!is_post()) { not_found(); }
csrf_require(true);

$field = (string)($_POST['field'] ?? '');
$value = trim((string)($_POST['value'] ?? ''));

switch ($field) {
    case 'username':
        $err = v_username($value);
        $taken = !$err && q_val('SELECT COUNT(*) FROM users WHERE username = ?', [$value]);
        $takenMsg = 'This username is already taken.';
        break;
    case 'email':
        $value = strtolower($value);
        $err = v_email($value);
        $taken = !$err && q_val('SELECT COUNT(*) FROM users WHERE email = ?', [$value]);
        $takenMsg = 'This email is already registered.';
        break;
    case 'id_number':
        $err = v_id_number($value);
        $taken = !$err && q_val('SELECT COUNT(*) FROM users WHERE id_number = ?', [$value]);
        $takenMsg = 'This ID Number is already registered.';
        break;
    default:
        json_out(['ok' => false, 'error' => 'Unknown field.'], 400);
}
if ($err)   json_out(['ok' => true, 'valid' => false, 'available' => false, 'msg' => $err]);
if ($taken) json_out(['ok' => true, 'valid' => true, 'available' => false, 'msg' => $takenMsg]);
json_out(['ok' => true, 'valid' => true, 'available' => true, 'msg' => '']);
