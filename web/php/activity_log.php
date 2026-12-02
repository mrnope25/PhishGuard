<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

/** Append-only audit trail. The app only ever INSERTs and SELECTs on activity_log. */
function log_event(string $type, ?string $usernameTyped = null, ?string $userId = null, ?string $details = null): void {
    try {
        q('INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at)
           VALUES (?,?,?,?,?,?,?)', [
            $type,
            $usernameTyped === null ? null : mb_substr($usernameTyped, 0, 100),
            $userId,
            client_ip(),
            user_agent(),
            $details === null ? null : mb_substr($details, 0, 255),
            now_ts(),
        ]);
    } catch (Throwable $e) {
        log_error('log_event failed: ' . $e->getMessage());
    }
}
