<?php
// Own PHP GD image CAPTCHA: 5-6 characters, noise, answer kept in the session, new image on every request.
define('PG', true);
require __DIR__ . '/php/bootstrap.php';
no_cache_headers();

$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';           // no 0/O/1/I to avoid confusion
$len   = random_int(5, 6);
$text  = '';
for ($i = 0; $i < $len; $i++) { $text .= $chars[random_int(0, strlen($chars) - 1)]; }
$_SESSION['captcha'] = $text;                          // compared case-insensitively on the server

$w = 190; $h = 62;
$img = imagecreatetruecolor($w, $h);
$bg  = imagecolorallocate($img, 232, 237, 252);
imagefilledrectangle($img, 0, 0, $w, $h, $bg);

for ($i = 0; $i < 7; $i++) {                           // noise lines
    $c = imagecolorallocate($img, random_int(110, 200), random_int(120, 210), random_int(150, 230));
    imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
}
$step = ($w - 24) / $len;
for ($i = 0; $i < $len; $i++) {
    $tw = 14; $th = 18;
    $tmp = imagecreatetruecolor($tw, $th);
    $tbg = imagecolorallocate($tmp, 232, 237, 252);
    imagefilledrectangle($tmp, 0, 0, $tw, $th, $tbg);
    $col = imagecolorallocate($tmp, random_int(10, 90), random_int(20, 70), random_int(90, 170));
    imagestring($tmp, 5, 2, 1, $text[$i], $col);
    $tmp = imagerotate($tmp, random_int(-22, 22), $tbg);
    $rw = imagesx($tmp); $rh = imagesy($tmp);
    $scale = random_int(26, 31) / 10;
    imagecopyresampled($img, $tmp, (int)(10 + $i * $step), random_int(4, 12), 0, 0, (int)($rw * $scale), (int)($rh * $scale), $rw, $rh);
    imagedestroy($tmp);
}
for ($i = 0; $i < 220; $i++) {                         // noise dots
    $c = imagecolorallocate($img, random_int(90, 200), random_int(100, 210), random_int(130, 230));
    imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
}
header('Content-Type: image/png');
imagepng($img);
imagedestroy($img);
