<?php
// Included by every page and endpoint. Direct access to this file shows "Page Not Found".
if (!defined('PG')) {
    http_response_code(404);
    exit('Page Not Found');
}

define('PG_WEB', dirname(__DIR__));
define('PG_ROOT', dirname(PG_WEB));                // config.php, logs/ and scripts/ live here, outside the web root

// ---- Error handling: nothing technical ever reaches the browser --------------
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
if (!is_dir(PG_ROOT . '/logs')) { @mkdir(PG_ROOT . '/logs', 0750, true); }
ini_set('error_log', PG_ROOT . '/logs/error.log');

$__base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if (str_ends_with($__base, '/php')) { $__base = substr($__base, 0, -4); }
define('PG_BASE', $__base);

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/helpers.php';

set_exception_handler(function (Throwable $e) {
    @error_log('[' . date('c') . '] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . PHP_EOL, 3, PG_ROOT . '/logs/error.log');
    if (!headers_sent()) { http_response_code(500); }
    if (defined('PG_JSON')) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again later.']);
    } else {
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Error</title><body>Something went wrong. Please try again later.</body>';
    }
    exit;
});
set_error_handler(function ($no, $str, $file, $line) {
    if (!(error_reporting() & $no)) { return true; }      // silenced with @ (e.g. getimagesize on a bad upload)
    @error_log('[' . date('c') . "] PHP[$no] $str @ " . basename($file) . ":$line" . PHP_EOL, 3, PG_ROOT . '/logs/error.log');
    return true;
});

date_default_timezone_set(cfg('timezone') ?: 'Asia/Manila');

// ---- Security headers on every response --------------------------------------
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; "
     . "font-src https://fonts.gstatic.com; img-src 'self' data: blob:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

// ---- Hardened session ---------------------------------------------------------
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('PGSESS');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/activity_log.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/otp_service.php';
require_once __DIR__ . '/scanner.php';
require_once __DIR__ . '/layout.php';
