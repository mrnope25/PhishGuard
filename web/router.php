<?php
// Dev router for:  php -S localhost:8000 -t web web/router.php
// Mimics the Apache .htaccess rules (clean URLs, direct .php / .js access = Page Not Found).
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = rawurldecode($path);
$root = __DIR__;

$notFound = function () use ($root) {
    http_response_code(404);
    require $root . '/404.php';
    exit;
};

if ($path === '/' || $path === '') { require $root . '/index.php'; return true; }
if (str_ends_with($path, '.php')) { $notFound(); }                       // direct .php access
if (preg_match('/\.(js|map)$/', $path) && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'document') { $notFound(); }
if (str_starts_with($path, '/php/')) {
    $allowed = ['check_availability', 'register_submit', 'otp_resend', 'admin_data', 'session_ping'];
    $name = substr($path, 5);
    if (!in_array($name, $allowed, true)) { $notFound(); }
}
if (is_file($root . $path . '.php')) { require $root . $path . '.php'; return true; }
if (is_file($root . $path)) { return false; }                             // static file (css, js, images)
$notFound();
