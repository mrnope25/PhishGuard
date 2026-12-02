<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

/*
 * Heuristic checks for the Link Scanner and Image Scanner. They look for well-known scam patterns.
 * They do not query a live blacklist, so a "Safe" result is never a guarantee.
 */
const SHORTENERS      = ['bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'ow.ly', 'is.gd', 'cutt.ly', 'rebrand.ly', 'rb.gy', 'shorturl.at'];
const RISKY_TLDS      = ['zip', 'mov', 'top', 'xyz', 'click', 'tk', 'gq', 'ml', 'cf', 'ga', 'work', 'loan', 'country', 'icu'];
const SCAM_WORDS      = ['login', 'signin', 'verify', 'verification', 'secure', 'security', 'account', 'update', 'confirm', 'unlock', 'reset', 'suspend', 'billing', 'wallet', 'bank', 'otp', 'validate', 'refund'];
const BRAND_WORDS     = ['paypal', 'gcash', 'maya', 'facebook', 'google', 'microsoft', 'apple', 'amazon', 'netflix', 'shopee', 'lazada', 'bdo', 'bpi', 'metrobank', 'landbank', 'instagram', 'whatsapp'];
const IMAGE_MAX_BYTES = 10485760;   // 10 MB
const AVATAR_MAX_BYTES = 2097152;   // 2 MB

function scan_score_result(int $score): string {
    return $score >= 50 ? 'threat' : ($score >= 20 ? 'review' : 'safe');
}

/** Returns ['ok'=>bool, 'error'?, 'score', 'result', 'reasons', 'target'] for one link. */
function analyze_link(string $input): array {
    $input = trim($input);
    if ($input === '' || mb_strlen($input) > 500) {
        return ['ok' => false, 'error' => 'Please enter a link (up to 500 characters).'];
    }
    if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $input)) {
        $input = 'https://' . $input;
    }
    $parts  = parse_url($input);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host   = strtolower(rtrim((string)($parts['host'] ?? ''), '.'));
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return ['ok' => false, 'error' => 'Please enter a valid web link, for example https://www.example.com.'];
    }
    $isIp = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;
    if (!$isIp && !preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $host)) {
        return ['ok' => false, 'error' => 'That does not look like a valid domain name. Check the spelling of the link.'];
    }

    $score = 0;
    $reasons = [];
    $add = function (int $pts, string $msg) use (&$score, &$reasons) { $score += $pts; $reasons[] = $msg; };

    if ($scheme === 'http') $add(10, 'Not encrypted: the link uses http instead of https.');
    if ($isIp) $add(40, 'Uses an IP address instead of a domain name.');

    $labels     = explode('.', $host);
    $registrable = implode('.', array_slice($labels, -2));
    if (!$isIp && (in_array($host, SHORTENERS, true) || in_array($registrable, SHORTENERS, true))) {
        $add(25, 'Shortened link: the real destination is hidden.');
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        $add(35, "Contains an '@' in the address, which can hide the real website.");
    }
    if (str_contains($host, 'xn--')) {
        $add(30, 'Look-alike domain (punycode) that may imitate a real website.');
    }
    $tld = $isIp ? '' : (string)substr($host, (int)strrpos($host, '.') + 1);
    if ($tld !== '' && in_array($tld, RISKY_TLDS, true)) {
        $add(20, 'Domain ending in .' . $tld . ' is often used in scams.');
    }

    $words = preg_split('/[^a-z0-9]+/', strtolower($host . ' ' . ($parts['path'] ?? '') . ' ' . ($parts['query'] ?? ''))) ?: [];
    $hits  = array_values(array_unique(array_intersect(SCAM_WORDS, $words)));
    if ($hits) {
        $add(min(30, 10 * count($hits)), 'Contains sensitive words such as: ' . implode(', ', array_slice($hits, 0, 4)) . '.');
    }

    if (!$isIp) {
        $tokens = preg_split('/[.\-]/', $host) ?: [];
        foreach (BRAND_WORDS as $b) {
            if (!in_array($b, $tokens, true)) continue;
            $official = (bool)preg_match('/(^|\.)' . preg_quote($b, '/') . '\.((com|net|org|co|io)(\.[a-z]{2})?|[a-z]{2})$/', $host);
            if (!$official) {
                $add(35, 'Uses the name "' . $b . '" on a domain that is not its official website.');
                break;
            }
        }
        if (count($labels) >= 5) $add(10, 'Many subdomain levels (' . count($labels) . ') can hide the real domain.');
    }
    if (substr_count($host, '-') >= 3) $add(10, 'Many hyphens in the domain name.');
    if (mb_strlen($input) > 150) $add(5, 'Very long link.');

    $score = min(100, $score);
    if (!$reasons) $reasons[] = 'No risky patterns were found in this link.';
    return [
        'ok' => true, 'score' => $score, 'result' => scan_score_result($score),
        'reasons' => $reasons, 'target' => mb_substr($input, 0, 500), 'host' => $host,
    ];
}

/** Returns the same shape as analyze_link() for a message's text (text copied from a screenshot). */
function analyze_text(string $text): array {
    $text = trim($text);
    $rules = [
        ['/\b(otp|one[- ]time (pin|password|code)|verification code|password|mpin|atm pin|cvv)\b/i', 30, 'Asks for an OTP, password, PIN, or verification code.'],
        ['/\b(urgent|immediately|within 24 hours|act now|final (notice|warning)|will be (blocked|suspended|closed)|expires? (today|soon))\b/i', 15, 'Uses urgent or pressure language.'],
        ['/\b(you (have )?won|winner|prize|lottery|claim (your|now)|cash reward|free (gift|money))\b/i', 20, 'Promises a prize, reward, or winnings.'],
        ['/\b(processing fee|send (money|cash)|pay (a )?fee|refund|gift card)\b/i', 15, 'Asks you to pay a fee, send money, or claim a refund.'],
        ['/\b(account (has been|is) (locked|suspended)|security alert|unusual (activity|login))\b/i', 10, 'Warns about a locked or suspicious account.'],
    ];
    $score = 0;
    $reasons = [];
    foreach ($rules as [$re, $pts, $msg]) {
        if (preg_match($re, $text)) { $score += $pts; $reasons[] = $msg; }
    }
    $links = [];
    if (preg_match_all('~(?:https?://|www\.)[^\s<>"\']+|\b[a-z0-9-]+\.(?:com|net|org|ph|info|xyz|top|zip|click|tk|ml|cf|ga|gq|io|co)(?:/[^\s<>"\']*)?~i', $text, $m)) {
        $links = array_unique($m[0]);
    }
    $worst = 0;
    foreach (array_slice($links, 0, 5) as $l) {
        $r = analyze_link($l);
        if (!$r['ok']) continue;
        $worst = max($worst, $r['score']);
        if ($r['score'] >= 20) $reasons[] = 'Risky link in the message (' . $r['host'] . '): ' . implode('; ', array_slice($r['reasons'], 0, 2));
    }
    $score = min(100, $score + $worst);
    if (!$reasons) $reasons[] = 'No scam indicators were found in this text.';
    return ['ok' => true, 'score' => $score, 'result' => scan_score_result($score), 'reasons' => $reasons, 'target' => ''];
}

/** Path to the Tesseract OCR program. Set 'tesseract_path' in config.php to override. */
function tesseract_bin(): string {
    $p = (string)(cfg('tesseract_path') ?? '');
    return $p !== '' ? $p : 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe';
}

/** True when Tesseract is installed and PHP can run it (and GD can decode the image). */
function ocr_available(): bool {
    return is_file(tesseract_bin()) && function_exists('shell_exec') && function_exists('imagecreatefromstring');
}

/**
 * Reads the text in a screenshot with Tesseract OCR.
 * Returns the text, or null when OCR is unavailable, fails, or finds no text.
 */
function ocr_image(string $path): ?string {
    if (!ocr_available()) return null;
    $raw = @file_get_contents($path);
    $src = $raw === false ? false : @imagecreatefromstring($raw);
    if ($src === false) return null;
    // Small screenshots have tiny text, so enlarge them before OCR for better results.
    if (imagesx($src) < 1600 && function_exists('imagescale')) {
        $big = imagescale($src, imagesx($src) * 2);
        if ($big !== false) { imagedestroy($src); $src = $big; }
    }
    // Re-encode as PNG so Tesseract always gets a format it reads (PNG, JPG or WEBP).
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pgocr_' . bin2hex(random_bytes(8)) . '.png';
    $saved = imagepng($src, $tmp);
    imagedestroy($src);
    if (!$saved) { @unlink($tmp); return null; }
    $nul = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $cmd = escapeshellarg(tesseract_bin()) . ' ' . escapeshellarg($tmp) . ' stdout -l eng --psm 3 2>' . $nul;
    $out = @shell_exec($cmd);
    @unlink($tmp);
    if (!is_string($out)) return null;
    $text = trim((string)preg_replace('/[ \t]+/', ' ', $out));
    return $text === '' ? null : $text;
}

/** Validates an uploaded screenshot. Returns an error message, or null when the file is fine. */
function image_upload_error(?array $f): ?string {
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Please choose a screenshot to upload.';
    if (($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE) return 'The file is too large. Maximum size is 10 MB.';
    if (($f['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'] ?? '')) return 'The upload failed. Please try again.';
    if ((int)$f['size'] > IMAGE_MAX_BYTES) return 'The file is too large. Maximum size is 10 MB.';
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info['mime'] ?? '', ['image/png', 'image/jpeg', 'image/webp'], true)) {
        return 'Only PNG, JPG, JPEG, and WEBP images are allowed.';
    }
    return null;
}

function clean_filename(string $name): string {
    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', basename($name)) ?? '';
    return mb_substr($name !== '' ? $name : 'screenshot', 0, 120);
}

function save_scan(string $idNumber, string $type, string $target, array $a): int {
    q('INSERT INTO scans (id_number, scan_type, target, result, score, reasons, created_at) VALUES (?,?,?,?,?,?,?)', [
        $idNumber, $type, mb_substr($target, 0, 500), $a['result'], (int)$a['score'],
        mb_substr(implode(' | ', $a['reasons']), 0, 1000), now_ts(),
    ]);
    return (int)db()->lastInsertId();
}

function scan_owned(string $id, int $scanId): ?array {
    return q_one('SELECT * FROM scans WHERE id = ? AND id_number = ?', [$scanId, $id]);
}

function scan_recent(string $id, ?string $type = null, int $limit = 4): array {
    $sql = 'SELECT * FROM scans WHERE id_number = ?';
    $p = [$id];
    if ($type !== null) { $sql .= ' AND scan_type = ?'; $p[] = $type; }
    return q_all($sql . ' ORDER BY id DESC LIMIT ' . (int)$limit, $p);
}

function scan_stats(string $id): array {
    $m = date('Y-m-01 00:00:00');
    $s = q_one("SELECT COUNT(*) total,
            COALESCE(SUM(scan_type = 'link'), 0) links,
            COALESCE(SUM(scan_type = 'image'), 0) images,
            COALESCE(SUM(result = 'safe'), 0) safe,
            COALESCE(SUM(result = 'threat'), 0) threats,
            COALESCE(SUM(scan_type = 'link' AND created_at >= ?), 0) links_month,
            COALESCE(SUM(scan_type = 'image' AND created_at >= ?), 0) images_month,
            COALESCE(SUM(result = 'threat' AND created_at >= ?), 0) threats_month
        FROM scans WHERE id_number = ?", [$m, $m, $m, $id]);
    return array_map('intval', $s ?: []);
}

/** Threat counts for the last $days days, oldest first. */
function threat_series(string $id, int $days = 7): array {
    $from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
    $rows = q_all("SELECT DATE(created_at) d, COUNT(*) n FROM scans
                   WHERE id_number = ? AND result = 'threat' AND created_at >= ? GROUP BY d", [$id, $from]);
    $map = [];
    foreach ($rows as $r) { $map[(string)$r['d']] = (int)$r['n']; }
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $ts = strtotime("-$i days");
        $out[] = ['label' => date('D', $ts), 'count' => $map[date('Y-m-d', $ts)] ?? 0];
    }
    return $out;
}

/** Inline SVG line chart (no JavaScript needed). */
function threat_chart_svg(array $series): string {
    $W = 720; $H = 260; $padL = 44; $padR = 18; $padT = 28; $padB = 40;
    $n = count($series);
    if ($n === 0) return '';
    $vals = array_map(fn($p) => (int)$p['count'], $series);
    $peak = max($vals);
    $max = max(4, (int)(ceil($peak / 4) * 4));
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB; $baseY = $padT + $plotH;
    $pts = [];
    foreach ($series as $i => $p) {
        $x = $n > 1 ? $padL + $i * ($plotW / ($n - 1)) : $padL + $plotW / 2;
        $y = $baseY - ($vals[$i] / $max) * $plotH;
        $pts[] = [round($x, 1), round(min($baseY, max($padT, $y)), 1)];
    }
    // Smooth curve: Catmull-Rom points converted to cubic Bezier segments.
    $d = 'M' . $pts[0][0] . ' ' . $pts[0][1];
    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $pts[max(0, $i - 1)]; $p1 = $pts[$i]; $p2 = $pts[$i + 1]; $p3 = $pts[min($n - 1, $i + 2)];
        $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6; $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
        $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6; $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
        $d .= ' C' . round($c1x, 1) . ' ' . round($c1y, 1) . ' ' . round($c2x, 1) . ' ' . round($c2y, 1) . ' ' . $p2[0] . ' ' . $p2[1];
    }
    $first = $pts[0]; $last = $pts[$n - 1];
    $area = $d . ' L' . $last[0] . ' ' . $baseY . ' L' . $first[0] . ' ' . $baseY . ' Z';
    $peakIdx = array_search($peak, $vals, true);

    $svg = '<svg class="chart-svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Threats detected in the last 7 days">'
         . '<defs><linearGradient id="trendFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="fill-top"/><stop offset="1" class="fill-bot"/></linearGradient></defs>';
    for ($g = 0; $g <= 4; $g++) {
        $y = round($baseY - ($g / 4) * $plotH, 1);
        $svg .= '<line class="grid-line" x1="' . $padL . '" x2="' . ($W - $padR) . '" y1="' . $y . '" y2="' . $y . '"/>'
              . '<text class="axis-t" x="' . ($padL - 12) . '" y="' . ($y + 4) . '" text-anchor="end">' . (int)round($max * $g / 4) . '</text>';
    }
    $svg .= '<path class="area" d="' . $area . '"/><path class="trend" d="' . $d . '"/>';
    foreach ($pts as $i => $p) {
        $isPeak = ($i === $peakIdx && $peak > 0);
        $svg .= '<circle class="' . ($isPeak ? 'dot-peak' : 'dot') . '" cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . ($isPeak ? 6 : 4.5) . '">'
              . '<title>' . h($series[$i]['label']) . ': ' . $vals[$i] . ' threat(s)</title></circle>'
              . '<text class="axis-t" x="' . $p[0] . '" y="' . ($H - 12) . '" text-anchor="middle">' . h($series[$i]['label']) . '</text>';
    }
    if ($peak > 0) {
        $svg .= '<text class="peak-label" x="' . $pts[$peakIdx][0] . '" y="' . ($pts[$peakIdx][1] - 14) . '" text-anchor="middle">'
              . $peak . ' threat' . ($peak === 1 ? '' : 's') . '</text>';
    }
    return $svg . '</svg>';
}

function scan_filter_sql(string $id, array $f): array {
    $w = ['id_number = ?'];
    $p = [$id];
    if ($f['type'] !== '')   { $w[] = 'scan_type = ?'; $p[] = $f['type']; }
    if ($f['result'] !== '') { $w[] = 'result = ?';    $p[] = $f['result']; }
    if ($f['q'] !== '') {
        $like = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['q']);
        $w[] = "target LIKE ? ESCAPE '!'";
        $p[] = '%' . $like . '%';
    }
    return [implode(' AND ', $w), $p];
}

function scan_count(string $id, array $f): int {
    [$w, $p] = scan_filter_sql($id, $f);
    return (int)q_val("SELECT COUNT(*) FROM scans WHERE $w", $p);
}

function scan_page(string $id, array $f, int $page, int $per): array {
    [$w, $p] = scan_filter_sql($id, $f);
    return q_all("SELECT * FROM scans WHERE $w ORDER BY id DESC LIMIT " . (int)$per . ' OFFSET ' . (int)(($page - 1) * $per), $p);
}

function scan_label(string $type, string $result): string {
    if ($result === 'safe')   return 'Legitimate';
    if ($result === 'review') return 'Review';
    return $type === 'image' ? 'Scam' : 'Malicious';
}

function scan_status(string $result): string {
    return ['safe' => 'Safe', 'review' => 'Review', 'threat' => 'Threat'][$result] ?? 'Review';
}

function scan_pill(string $result): string {
    $cls = ['safe' => 'pill-ok', 'review' => 'pill-warn', 'threat' => 'pill-bad'][$result] ?? 'pill-warn';
    return '<span class="' . $cls . '">' . h(scan_status($result)) . '</span>';
}

function scan_first_reason(string $reasons): string {
    return explode(' | ', $reasons)[0] ?? '';
}

function fmt_ts(string $ts): string { return date('M j, Y · g:i A', strtotime($ts)); }

function time_ago(string $ts): string {
    $d = max(0, time() - strtotime($ts));
    if ($d < 60) return 'just now';
    if ($d < 3600) { $n = intdiv($d, 60); return $n . ' minute' . ($n === 1 ? '' : 's') . ' ago'; }
    if ($d < 86400) { $n = intdiv($d, 3600); return $n . ' hour' . ($n === 1 ? '' : 's') . ' ago'; }
    $n = intdiv($d, 86400);
    return $n . ' day' . ($n === 1 ? '' : 's') . ' ago';
}

/** Protects CSV exports from spreadsheet formula injection. */
function csv_safe($v): string {
    $s = (string)$v;
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
}
