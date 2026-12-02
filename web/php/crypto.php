<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

// ---- Hashing (one-way: passwords, security answers, OTPs) -------------------
function hash_secret(string $plain): string {
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_hash($plain, $algo);
}
function verify_secret(string $plain, string $hash): bool { return password_verify($plain, $hash); }

function dummy_hash(): string {          // used to keep timing similar when a username does not exist
    static $h = null;
    return $h ??= hash_secret('dummy-' . bin2hex(random_bytes(8)));
}

function otp_hmac(string $code, string $idNumber, string $purpose): string {
    return hash_hmac('sha256', $code . '|' . $idNumber . '|' . $purpose, (string)cfg('otp_pepper'));
}

function normalize_answer(string $a): string { return mb_strtolower(trim($a)); }

// ---- Encryption (reversible: data we must show to its owner again) ----------
function enc_key(): string {
    $k = base64_decode((string)cfg('encryption_key'), true);
    if ($k === false || strlen($k) !== 32) { throw new RuntimeException('encryption_key must be 32 random bytes (base64).'); }
    return $k;
}

function encrypt_field(string $plain): string {         // AES-256-GCM, fresh random IV every time
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', enc_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) { throw new RuntimeException('Encryption failed.'); }
    return base64_encode($iv . $tag . $ct);
}

function decrypt_field(string $blob): ?string {
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) { return null; }
    $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', enc_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $pt === false ? null : $pt;
}
