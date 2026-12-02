<?php
// PLACEHOLDER TEMPLATE. Copy this file to config.php in the same folder as this file
// (phishguard\config.php, OUTSIDE web\) and replace every CHANGE_ME with real values.
// config.php holds secrets. Never share it, never upload it, never commit it.
return [
    'db' => [
        'dsn'  => 'mysql:host=127.0.0.1;dbname=phishguard;charset=utf8mb4',
        'user' => 'root',                 // or the phishguard_app user you created in phpMyAdmin
        'pass' => 'CHANGE_ME',            // MySQL password (empty string '' for XAMPP root by default)
    ],
    'mail' => [
        'driver'    => 'log',             // 'log' = writes emails to logs\mail.log (testing); 'smtp' = sends real Gmail
        'host'      => 'smtp.gmail.com',
        'port'      => 587,               // 587 with 'tls', or 465 with 'ssl'
        'username'  => 'CHANGE_ME@gmail.com',
        'password'  => 'CHANGE_ME',       // Gmail App Password (needs 2-Step Verification), not your normal password
        'from'      => 'CHANGE_ME@gmail.com',
        'from_name' => 'PhishGuard',
    ],
    // Base64 of 32 random bytes. Generate with:
    // C:\xampp\php\php.exe -r "echo base64_encode(random_bytes(32));"
    'encryption_key' => 'CHANGE_ME',
    // Any long random text, used for OTP hashing.
    'otp_pepper'     => 'CHANGE_ME',
    // Address of the web folder on XAMPP, used in the Forgot Password link of alert emails.
    'base_url'       => 'http://localhost/phishguard/web',
    'error_log'      => __DIR__ . '/logs/error.log',
    'timezone'       => 'Asia/Manila',
];
