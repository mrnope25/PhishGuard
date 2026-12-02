<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

function cfg(?string $key = null) {
    static $c = null;
    if ($c === null) {
        $file = PG_ROOT . '/config.php';
        if (!is_file($file)) {
            error_log('PhishGuard: config.php is missing (copy config.sample.php).');
            http_response_code(500);
            exit('The service is temporarily unavailable.');
        }
        $c = require $file;
    }
    return $key === null ? $c : ($c[$key] ?? null);
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }   // never trust X-Forwarded-For here
function user_agent(): string { return mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255); }
function now_ts(): string { return date('Y-m-d H:i:s'); }
function ts_in(int $seconds): string { return date('Y-m-d H:i:s', time() + $seconds); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function is_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'); }

function url(string $path = ''): string { return PG_BASE . '/' . ltrim($path, '/'); }

function redirect(string $path): never {
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{"ok":false}';
    exit;
}

function not_found(): never {
    http_response_code(404);
    require PG_WEB . '/404.php';
    exit;
}

function flash_set(string $key, string $msg): void { $_SESSION['flash'][$key] = $msg; }
function flash_get(string $key): ?string {
    $m = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $m;
}

function mask_email(string $e): string {
    [$u, $d] = explode('@', $e, 2) + [1 => ''];
    return mb_substr($u, 0, 2) . str_repeat('•', max(2, mb_strlen($u) - 2)) . '@' . $d;
}

function ph_datetime(?string $ts = null): string {
    $t = $ts ? strtotime($ts) : time();
    return date('F j, Y \a\t g:i:s A', $t) . ' (Philippine Time)';
}

function log_error(string $msg): void {
    $f = cfg('error_log') ?: (PG_ROOT . '/logs/error.log');
    @error_log('[' . date('c') . '] ' . $msg . PHP_EOL, 3, $f);
}
