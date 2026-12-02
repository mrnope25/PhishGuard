<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

function logo_svg(): string {
    return '<svg width="24" height="26" viewBox="0 0 24 26" fill="none" aria-hidden="true">
      <defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0" class="sl1"/><stop offset=".5" class="sl2"/><stop offset="1" class="sl3"/>
      </linearGradient></defs>
      <path d="M12 1.5 21.5 5v7.2c0 5.4-3.7 9.6-9.5 12.3C6.2 21.8 2.5 17.6 2.5 12.2V5L12 1.5Z" fill="url(#lg)" fill-opacity=".25" stroke="url(#lg)" stroke-width="1.6"/>
      <rect x="8" y="11" width="8" height="6.2" rx="1.3" fill="url(#lg)"/>
      <path d="M9.6 11V9.3a2.4 2.4 0 0 1 4.8 0V11" stroke="url(#lg)" stroke-width="1.5" fill="none" stroke-linecap="round"/>
    </svg>';
}

/** Line icons (stroke only). Names are fixed in code, never taken from user input. */
function icon(string $name): string {
    static $paths = [
        'home'     => ['M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
        'link'     => ['M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.5 1.5', 'M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.5-1.5'],
        'image'    => ['M4 4h4', 'M4 4v4', 'M20 4h-4', 'M20 4v4', 'M4 20h4', 'M4 20v-4', 'M20 20h-4', 'M20 20v-4', 'M8 8h8v8H8z'],
        'history'  => ['M3 12a9 9 0 1 0 3-6.7L3 8', 'M3 3v5h5', 'M12 7v5l3 2'],
        'user'     => ['M20 21a8 8 0 0 0-16 0', 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
        'shield'   => ['M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z', 'M9 12l2 2 4-4'],
        'alert'    => ['M12 3l10 18H2z', 'M12 10v4', 'M12 17h.01'],
        'check'    => ['M5 12l4 4 9-9'],
        'upload'   => ['M12 16V4', 'M7 9l5-5 5 5', 'M4 20h16'],
        'flag'     => ['M4 21V4h12l-2 4 2 4H4'],
        'bulb'     => ['M9 18h6', 'M10 21h4', 'M12 3a6 6 0 0 0-3 11c.6.5 1 1.2 1 2h4c0-.8.4-1.5 1-2a6 6 0 0 0-3-11z'],
        'logout'   => ['M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4', 'M16 17l5-5-5-5', 'M21 12H9'],
        'download' => ['M12 3v12', 'M7 10l5 5 5-5', 'M4 21h16'],
        'search'   => ['M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16z', 'M21 21l-4.3-4.3'],
        'chevron'  => ['M9 6l6 6-6 6'],
        'down'     => ['M6 9l6 6 6-6'],
        'scan'     => ['M4 8V4h4', 'M20 8V4h-4', 'M4 16v4h4', 'M20 16v4h-4', 'M4 12h16'],
        'doc'      => ['M7 3h7l5 5v13H7z', 'M14 3v5h5'],
        'lock'     => ['M6 11h12v10H6z', 'M8 11V7a4 4 0 0 1 8 0v4'],
        'bolt'     => ['M13 2L4 14h7l-1 8 9-12h-7z'],
        'bars'     => ['M6 20v-6', 'M12 20V5', 'M18 20v-10'],
        'trend'    => ['M3 17l6-6 4 4 8-8', 'M15 7h6v6'],
        'calendar' => ['M3 5h18v16H3z', 'M3 10h18', 'M8 3v4', 'M16 3v4'],
    ];
    $out = '<svg class="ico-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
    foreach ($paths[$name] ?? [] as $d) { $out .= '<path d="' . $d . '"/>'; }
    return $out . '</svg>';
}

/** Header links per the handout (public and admin pages). */
function render_header(string $nav): void {
    $a = auth();
    $homeHref = $a ? ($a['role'] === 'admin' ? 'admin' : 'dashboard') : '';
    $items = [];
    switch ($nav) {
        case 'home':     $items = [['Home', '', true], ['Register', 'register'], ['Log-in', 'login']]; break;
        case 'login':    $items = [['Home', ''], ['Register', 'register']]; break;
        case 'register': $items = [['Home', ''], ['Log-in', 'login']]; break;
        case 'app':      $items = [['Home', $homeHref, true], ['LOGOUT']]; break;
        default:         $items = [['Home', ''], ['Register', 'register'], ['Log-in', 'login']];   // other public pages
    }
    echo '<header><a class="brand" href="' . h(url($nav === 'app' ? $homeHref : '')) . '"><div class="logo-box">' . logo_svg() . '</div>'
       . '<span class="brand-name">Phish<b>Guard</b></span></a><nav aria-label="Main">';
    foreach ($items as $it) {
        if ($it[0] === 'LOGOUT') {
            echo '<form class="nav-form" method="post" action="' . h(url('logout')) . '">' . csrf_field()
               . '<button type="submit" class="navlink">Log-out</button></form>';
            continue;
        }
        $active = !empty($it[2]) || $nav === $it[1] ? ' class="active"' : '';
        echo '<a href="' . h(url($it[1])) . '"' . $active . '>' . h($it[0]) . '</a>';
    }
    echo '</nav></header>';
}

/** Path of the logged-in user's profile photo in storage/ (outside the web root), or null. */
function avatar_file(string $id): ?string {
    $m = glob(PG_ROOT . '/storage/avatars/' . $id . '.*');
    return $m ? $m[0] : null;
}

/** Sidebar + top bar for the user area. */
function render_shell(string $active): void {
    $a = auth();
    $first = (string)(q_val('SELECT first_name FROM users WHERE id_number = ?', [$a['id']]) ?: $a['username']);
    $items = [
        ['dashboard', 'Dashboard', 'home'],
        ['link_scanner', 'Link Scanner', 'link'],
        ['image_scanner', 'Image Scanner', 'image'],
        ['scan_history', 'Scan History', 'history'],
    ];
    echo '<aside class="side" aria-label="Main menu"><div class="brand side-brand"><div class="logo-box">' . logo_svg() . '</div>'
       . '<span class="brand-name">Phish<b>Guard</b></span></div><p class="side-tag">Scan. Detect. Stay Safe.</p>'
       . '<p class="menu-label">MAIN MENU</p><div class="side-nav">';
    foreach ($items as [$key, $label, $ic]) {
        $cls = $key === $active ? 'side-link active' : 'side-link';
        $cur = $key === $active ? ' aria-current="page"' : '';
        echo '<a class="' . $cls . '" href="' . h(url($key)) . '"' . $cur . '>' . icon($ic) . '<span>' . h($label) . '</span></a>';
    }
    echo '</div><div class="side-safety glass"><span class="safety-ico">' . icon('shield') . '</span>'
       . '<b>Your Safety</b><b>Our Priority</b><span class="muted">Browse, Share, and Stay Protected.</span></div>'
       . '<p class="side-copy">© ' . date('Y') . ' John Hope Maribao<br>All rights reserved.</p></aside>';

    $av = avatar_file($a['id']);
    $avatar = $av
        ? '<img class="avatar-img" src="' . h(url('avatar')) . '?v=' . (int)filemtime($av) . '" alt="">'
        : '<span class="avatar">' . h(mb_strtoupper(mb_substr($first, 0, 1))) . '</span>';
    echo '<div class="content"><div class="topbar"><span class="sys"><i class="dot-live" aria-hidden="true"></i>System Online</span>'
       . '<details class="acct"><summary class="acct-btn">' . $avatar . '<span class="acct-name">' . h($first) . '</span>' . icon('down') . '</summary>'
       . '<div class="acct-menu glass"><div class="acct-head"><b>' . h($first) . '</b><small>Account menu</small></div>'
       . '<a class="acct-link" href="' . h(url('profile')) . '">' . icon('user') . '<span>My Profile</span></a>'
       . '<form method="post" action="' . h(url('logout')) . '" class="acct-form">' . csrf_field()
       . '<button type="submit" class="acct-link danger">' . icon('logout') . '<span>Sign Out</span></button></form>'
       . '<div class="acct-theme"><div class="dots">'
       . '<button type="button" data-pick="green" aria-label="Green theme" title="Green theme"></button>'
       . '<button type="button" data-pick="black" aria-label="Black theme" title="Black theme"></button>'
       . '<button type="button" data-pick="blue" aria-label="Blue theme" title="Blue theme"></button></div></div>'
       . '</div></details></div>';
}

/** Page heading used on the user pages. */
function shell_head(?string $icon, ?string $badge, string $title, string $sub): void {
    echo '<div class="page-head">' . ($icon ? '<div class="page-ico">' . icon($icon) . '</div>' : '') . '<div class="page-text">'
       . ($badge ? '<span class="page-badge">' . icon($icon ?? 'scan') . h($badge) . '</span>' : '')
       . '<h2 class="page-title">' . h($title) . '</h2><p class="muted page-sub">' . h($sub) . '</p></div></div>';
}

/** Opens the page shell: head, background, header or sidebar, and <main>. */
function page_start(array $o = []): void {
    $title   = $o['title'] ?? APP_NAME;
    $nav     = $o['nav'] ?? 'public';
    $prot    = !empty($o['protected']);
    $mainCls = $o['main'] ?? '';
    $shell   = $nav === 'user';
    $GLOBALS['__pg_protected'] = $prot;
    $GLOBALS['__pg_shell'] = $shell;
    if ($prot) no_cache_headers();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="csrf" content="' . h(csrf_token()) . '"><meta name="base" content="' . h(PG_BASE) . '">'
       . '<title>' . h($title) . ' — ' . APP_NAME . '</title>'
       . '<link rel="icon" href="' . h(url('images/favicon.svg')) . '" type="image/svg+xml">'
       . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
       . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
       . '<link rel="stylesheet" href="' . h(url('css/style.css')) . '">'
       . '<script src="' . h(url('js/theme-init.js')) . '"></script></head>'
       . '<body' . ($prot ? ' data-protected="1" data-idle="' . IDLE_TIMEOUT . '" data-warn="' . IDLE_WARNING . '"' : '') . '>'
       . ($shell ? '<div class="bg bg-static"></div>' : '<div class="bg"></div><canvas id="net"></canvas>');
    if ($shell) {
        echo '<div class="app shell">';
        render_shell((string)($o['active'] ?? ''));
    } else {
        echo '<div class="app">';
        render_header($nav);
    }
    echo '<main class="' . h($mainCls) . '">';
    if ($shell) {
        $notice = flash_get('notice');
        if ($notice) echo '<div class="alert ok" role="status">' . h($notice) . '</div>';
    }
}

function page_end(array $scripts = []): void {
    $prot = auth() !== null && !empty($GLOBALS['__pg_protected']);
    if ($prot) {
        $scripts[] = 'idle';
        echo '</main><div class="modal-back" id="idleModal" hidden><div class="glass modal" role="alertdialog" aria-labelledby="idleTitle">'
           . '<h2 id="idleTitle">Still there?</h2><p>For your security you will be logged out in <b id="idleLeft">60</b> seconds because of inactivity.</p>'
           . '<div class="modal-actions"><button type="button" class="btn primary" id="idleStay">Stay logged in</button></div></div></div>';
    } else {
        echo '</main>';
    }
    if (empty($GLOBALS['__pg_shell'])) {   // footer and theme dots only on public pages (home, login, register)
        echo '<footer><span>© ' . date('Y') . ' John Hope Maribao. All rights reserved.</span>'
           . '<a class="foot-link" href="' . h(url('privacy')) . '">Privacy Notice</a>'
           . '<div class="dots">'
           . '<button type="button" data-pick="green" aria-label="Green theme" title="Green theme"></button>'
           . '<button type="button" data-pick="black" aria-label="Black theme" title="Black theme"></button>'
           . '<button type="button" data-pick="blue" aria-label="Blue theme" title="Blue theme"></button></div></footer>';
    }
    if (!empty($GLOBALS['__pg_shell'])) echo '</div>';   // .content
    echo '</div>';                                         // .app
    $bgScripts = empty($GLOBALS['__pg_shell']) ? ['scanner-bg'] : [];   // animated background only on public pages
    foreach (array_merge($bgScripts, ['common'], $scripts) as $s) {
        echo '<script src="' . h(url('js/' . $s . '.js')) . '" defer></script>';
    }
    echo '</body></html>';
}

/** Small helper for a form field: label (with red * or "optional") above the input, error slot below. */
function field_label(string $for, string $text, ?bool $required = true): string {
    $mark = $required === null ? '' : ($required ? ' <span class="req" title="required">*</span>' : ' <span class="opt">optional</span>');
    return '<label for="' . h($for) . '">' . h($text) . $mark . '</label>';
}
function field_error(string $name, ?string $msg = null): string {
    return '<p class="err" data-err="' . h($name) . '" role="alert">' . h((string)$msg) . '</p>';
}
