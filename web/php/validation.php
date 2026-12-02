<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

// Every validator returns an error string, or null when the value is fine.
// The same rules are mirrored in js/validators.js for instant feedback; the server is the authority.

function v_name(string $v, string $label, bool $required = true): ?string {
    if ($v === '') { return $required ? "$label is required." : null; }
    if (preg_match('/\s{2,}/u', $v))            return 'Double space is not allowed.';
    if (preg_match('/\d/u', $v))                return "Numbers are not allowed in $label.";
    if (preg_match('/[^\p{L} ]/u', $v))         return "Special characters are not allowed in $label.";
    $len = mb_strlen($v);
    if ($len < 2)                               return "$label must be at least 2 characters.";
    if ($len > NAME_MAX)                        return "$label must not exceed " . NAME_MAX . " characters.";
    if (mb_strtoupper($v) === $v)               return 'Do not use all capital letters.';
    if (preg_match('/(\p{L})\1\1/iu', $v))      return 'Three consecutive identical letters are not allowed.';
    return v_title_case($v, 'First letter of your name must be capital.',
        'Only the first letter of each word may be capital (example: Juan Carlo).');
}

function v_title_case(string $v, string $lowerFirstMsg, string $innerCapMsg): ?string {
    foreach (explode(' ', $v) as $w) {
        if ($w === '') continue;
        $first = mb_substr($w, 0, 1);
        if (mb_strtoupper($first) !== $first) return $lowerFirstMsg;
        $rest = mb_substr($w, 1);
        if ($rest !== '' && mb_strtolower($rest) !== $rest) return $innerCapMsg;
    }
    return null;
}

function v_id_number(string $v): ?string {
    if ($v === '') return 'ID Number is required.';
    return preg_match('/^\d{4}-\d{4}$/', $v) ? null : 'ID Number must follow the format xxxx-xxxx.';
}

function v_street(string $v): ?string {
    if ($v === '') return 'Purok/Street is required.';
    if (preg_match('/\s{2,}/', $v)) return 'Double space is not allowed.';
    if (!preg_match('/^[A-Za-z0-9 ]+$/', $v)) return 'Purok/Street may contain letters, digits and spaces only.';
    $l = strlen($v);
    if ($l < 3)  return 'Purok/Street must be at least 3 characters.';
    if ($l > 50) return 'Purok/Street must not exceed 50 characters.';
    return null;
}

function v_place(string $v, string $label): ?string {
    if ($v === '') return "$label is required.";
    if (preg_match('/\s{2,}/', $v)) return 'Double space is not allowed.';
    if (!preg_match('/^[A-Za-z ]+$/', $v)) return "$label may contain letters and spaces only.";
    $l = strlen($v);
    if ($l < 2)  return "$label must be at least 2 characters.";
    if ($l > 50) return "$label must not exceed " . NAME_MAX . " characters.";
    $msg = "Each word in $label must start with a capital letter and the rest lowercase (example: San Jose).";
    return v_title_case($v, $msg, $msg);
}

function v_zip(string $v): ?string {
    if ($v === '') return 'ZIP Code is required.';
    return preg_match('/^\d{4}$/', $v) ? null : 'ZIP Code must be exactly 4 digits.';
}

function v_email(string $v): ?string {
    if ($v === '') return 'Email is required.';
    if (strlen($v) > 100) return 'Email must not exceed 100 characters.';
    if (preg_match('/\s/', $v) || !filter_var($v, FILTER_VALIDATE_EMAIL)) return 'Please enter a valid email address.';
    return null;
}

function v_username(string $v): ?string {
    if ($v === '') return 'Username is required.';
    if (!preg_match('/^[A-Za-z]/', $v)) return 'Username must start with a letter.';
    if (!preg_match('/^[A-Za-z0-9]+$/', $v)) return 'Username may contain letters and digits only.';
    if (strlen($v) < USERNAME_MIN) return 'Username must be at least ' . USERNAME_MIN . ' characters.';
    if (strlen($v) > USERNAME_MAX) return 'Username must not exceed ' . USERNAME_MAX . ' characters.';
    return null;
}

function password_strength(string $p, string $username = ''): string {
    $len = mb_strlen($p);
    $classes = (preg_match('/[a-z]/', $p) ? 1 : 0) + (preg_match('/[A-Z]/', $p) ? 1 : 0)
             + (preg_match('/\d/', $p) ? 1 : 0) + (preg_match('/[^A-Za-z0-9]/', $p) ? 1 : 0);
    if ($len < PASSWORD_MIN || $classes < 3) return 'Weak';
    if (in_array(strtolower($p), COMMON_PASSWORDS, true)) return 'Weak';
    if (strlen($username) >= 4 && stripos($p, $username) !== false) return 'Weak';
    if ($len >= 12 && $classes === 4) return 'Strong';
    return 'Medium';
}

function v_password(string $p, string $username = ''): ?string {
    if ($p === '') return 'Password is required.';
    if (mb_strlen($p) < PASSWORD_MIN) return 'Password must be at least ' . PASSWORD_MIN . ' characters.';
    if (mb_strlen($p) > PASSWORD_MAX) return 'Password must not exceed 64 characters.';
    if (password_strength($p, $username) === 'Weak') {
        return 'Password is too weak. Use 10+ characters with at least 3 of: lowercase, uppercase, numbers, symbols.';
    }
    return null;
}

/** @return array{0:?string,1:?int} [error, age] */
function v_birthdate(string $v): array {
    if ($v === '') return ['Birthdate is required.', null];
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    $e = DateTime::getLastErrors();
    if (!$d || ($e && ($e['warning_count'] || $e['error_count'])) || $d->format('Y-m-d') !== $v) {
        return ['Please enter a valid birthdate.', null];
    }
    $today = new DateTime('today');
    if ($d > $today) return ['Birthdate cannot be in the future.', null];
    $age = $d->diff($today)->y;
    if ($age > 120) return ['Please enter a valid birthdate.', null];
    if ($age < 18) return ['You must be at least 18 years old to register.', $age];
    return [null, $age];
}

function v_phone(string $v): ?string {
    if ($v === '') return 'Mobile Number is required.';
    return preg_match('/^09\d{2}-\d{3}-\d{4}$/', $v) ? null : 'Mobile Number must follow the format 09xx-xxx-xxxx.';
}

function v_choice(string $v, array $allowed, string $label): ?string {
    if ($v === '') return "Please choose a $label.";
    return in_array($v, $allowed, true) ? null : "Please choose a valid $label from the list.";
}

function v_purpose(string $v): ?string {
    if ($v === '') return 'Please tell us how you plan to use PhishGuard.';
    if (mb_strlen($v) < 10)  return 'Please write at least 10 characters.';
    if (mb_strlen($v) > 200) return 'Please keep it within 200 characters.';
    if (!preg_match("/^[A-Za-z0-9 .,'!?-]+$/", $v)) return "Only letters, digits, spaces and . , ' ! ? - are allowed.";
    if (preg_match('/\s{2,}/', $v)) return 'Double space is not allowed.';
    return null;
}

function v_answer(string $v): ?string {
    if ($v === '') return 'Answer is required.';
    if (preg_match('/\s{2,}/', $v)) return 'Double space is not allowed.';
    if (!preg_match('/^[A-Za-z ]+$/', $v)) return 'Answer may contain letters and spaces only.';
    $l = strlen($v);
    if ($l < 2)  return 'Answer must be at least 2 characters.';
    if ($l > 50) return 'Answer must not exceed 50 characters.';
    return null;
}

function v_name_ext(string $choice, string $other): array {   // [error-for-field, value-to-store]
    if ($choice === '') return [null, null];
    if (!in_array($choice, NAME_EXT_CHOICES, true)) return ['Please choose a valid Name Extension from the list.', null];
    if ($choice !== 'Other') return [null, $choice];
    if ($other === '') return ['Please type the Name Extension (I, II, III, IV, IX or X).', null];
    if (!in_array($other, ROMAN_EXT, true)) return ['Name Extension must be a Roman numeral such as I, II, III, IV, IX or X.', null];
    return [null, $other];                                     // saved exactly as typed
}

/** Full registration validation (format rules only; uniqueness is checked against the DB by the caller). */
function validate_registration(array $in): array {
    $s = fn(string $k) => trim((string)($in[$k] ?? ''));
    $err = [];
    $set = function (string $f, ?string $m) use (&$err) { if ($m !== null && !isset($err[$f])) $err[$f] = $m; };

    $set('id_number',   v_id_number($s('id_number')));
    $set('first_name',  v_name($s('first_name'), 'First Name'));
    $set('middle_name', v_name($s('middle_name'), 'Middle Name', false));
    $set('family_name', v_name($s('family_name'), 'Family Name'));
    [$extErr, $ext] = v_name_ext($s('name_ext'), $s('name_ext_other'));
    $set($s('name_ext') === 'Other' ? 'name_ext_other' : 'name_ext', $extErr);
    [$bErr, $age] = v_birthdate($s('birthdate'));
    $set('birthdate', $bErr);

    $set('purok',    v_street($s('purok')));
    $set('barangay', v_place($s('barangay'), 'Barangay'));
    $set('city',     v_place($s('city'), 'Municipality/City'));
    $set('province', v_place($s('province'), 'Province'));
    $set('country',  v_place($s('country'), 'Country'));
    $set('zip',      v_zip($s('zip')));

    $email = strtolower($s('email'));
    $set('email',    v_email($email));
    $set('username', v_username($s('username')));
    $pw = (string)($in['password'] ?? '');
    $set('password', v_password($pw, $s('username')));
    if (!isset($err['password']) && $pw !== (string)($in['password2'] ?? '')) $set('password2', 'Passwords do not match.');
    elseif (($in['password2'] ?? '') === '') $set('password2', 'Please re-enter your password.');

    $set('phone',        v_phone($s('phone')));
    $set('account_type', v_choice($s('account_type'), SCAN_TYPES, 'Preferred Scan Type'));
    $set('scam_channel', v_choice($s('scam_channel'), SCAM_CHANNELS, 'Scam Channel'));
    $set('purpose',      v_purpose($s('purpose')));

    foreach (array_keys(AUTH_QUESTION_IDS) as $idx) {
        $i = $idx + 1;
        $q = (int)($in["q$i"] ?? 0);
        if ($q !== AUTH_QUESTION_IDS[$idx]) { $set("q$i", 'Security question does not match this system. Please reload the page.'); }
        $set("a$i", v_answer($s("a$i")));
    }

    if (empty($in['consent'])) $set('consent', 'You must agree to the Privacy Notice to register.');

    return [$err, [
        'id_number' => $s('id_number'), 'first_name' => $s('first_name'), 'middle_name' => $s('middle_name') ?: null,
        'family_name' => $s('family_name'), 'name_ext' => $ext, 'birthdate' => $s('birthdate'), 'age' => $age,
        'purok' => $s('purok'), 'barangay' => $s('barangay'), 'city' => $s('city'), 'province' => $s('province'),
        'country' => $s('country'), 'zip' => $s('zip'), 'email' => $email, 'username' => $s('username'),
        'password' => $pw, 'phone' => $s('phone'), 'account_type' => $s('account_type'),
        'scam_channel' => $s('scam_channel'), 'purpose' => $s('purpose'),
        'questions' => array_map(fn($i) => (int)($in["q$i"] ?? 0), [1, 2, 3]),
        'answers' => array_map(fn($i) => normalize_answer($s("a$i")), [1, 2, 3]),
    ]];
}
