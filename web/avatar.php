<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

// Serves only the logged-in user's own photo. No id is taken from the request.
$a = auth();
$file = $a ? avatar_file($a['id']) : null;
if (!$file || !is_file($file)) {
    http_response_code(404);
    exit('Not found');
}
$info = @getimagesize($file);
$mime = $info['mime'] ?? 'application/octet-stream';
if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) { http_response_code(404); exit('Not found'); }
header('Content-Type: ' . $mime);
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
