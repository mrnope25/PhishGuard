<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

/**
 * Sends an email through PHPMailer + SMTP (composer require phpmailer/phpmailer).
 * With mail.driver = 'log' (development only) the message is appended to logs/mail.log instead.
 */
function send_mail(string $to, string $subject, string $text): bool {
    $m = cfg('mail');
    try {
        if (($m['driver'] ?? 'smtp') === 'log') {
            @file_put_contents(PG_ROOT . '/logs/mail.log',
                "=== " . date('c') . " TO: $to\nSUBJECT: $subject\n$text\n\n", FILE_APPEND | LOCK_EX);
            return true;
        }
        $autoload = PG_ROOT . '/vendor/autoload.php';
        if (!is_file($autoload)) throw new RuntimeException('PHPMailer is not installed (run: composer install).');
        require_once $autoload;
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $m['host'];
        $mail->Port       = (int)$m['port'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $m['username'];
        $mail->Password   = $m['password'];
        $mail->SMTPSecure = ((int)$m['port'] === 465) ? 'ssl' : 'tls';
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($m['from'], $m['from_name'] ?? APP_NAME);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body    = $text;
        $mail->send();
        return true;
    } catch (Throwable $e) {
        log_error('Mail failure: ' . $e->getMessage());
        return false;
    }
}
