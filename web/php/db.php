<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = cfg('db');
        $pdo = new PDO($c['dsn'], $c['user'] ?? null, $c['pass'] ?? null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,    // real prepared statements
        ]);
        if (str_starts_with($c['dsn'], 'mysql')) {
            $pdo->exec("SET time_zone = '+08:00'");
        }
    }
    return $pdo;
}

// Every query in the project goes through these helpers: always prepared statements.
function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function q_one(string $sql, array $params = []): ?array {
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}
function q_all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function q_val(string $sql, array $params = []) { $r = q($sql, $params)->fetchColumn(); return $r === false ? null : $r; }
