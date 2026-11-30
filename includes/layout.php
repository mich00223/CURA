<?php
// Shared page layout and UI helpers.

function icon(string $name, int $size = 18): string
{
    static $paths = [
        'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'house' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'key' => '<circle cx="8" cy="15" r="5"/><path d="m11.5 11.5 9-9M17 6l3 3m-6 0 3 3"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21v-4h6v4M8 7h1m6 0h1M8 11h1m6 0h1"/>',
        'more' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'minus' => '<path d="M5 12h14"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'clipboard' => '<rect x="4" y="4" width="16" height="18" rx="2"/><path d="M9 4.5a3 3 0 0 1 6 0V6H9zM8 12h8M8 16h8"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'box' => '<path d="m21 8-9 5-9-5M3.3 7l7.8-4.3a2 2 0 0 1 1.8 0L20.7 7a2 2 0 0 1 1 1.7v7a2 2 0 0 1-1 1.7l-7.8 4.3a2 2 0 0 1-1.8 0L3.3 17.4a2 2 0 0 1-1-1.7v-7a2 2 0 0 1 1-1.7zM12 13v9"/>',
        'sliders' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M2 14h4M10 8h4M18 16h4"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 10h18c0-2-3-3-3-10M10 22h4"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
        'moon' => '<path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13z"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chart' => '<path d="M3 3v18h18M18 17V9M13 17V5M8 17v-3"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'arrow-up-right' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8z"/>',
        'pill' => '<path d="m10.5 20.5 10-10a5.7 5.7 0 0 0-8-8l-10 10a5.7 5.7 0 0 0 8 8zM8 8l8 8"/>',
        'hexagon' => '<path d="m7 3 10 0 5 9-5 9H7l-5-9z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>',
    ];
    $paths += [
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.5 15.5 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.4 3.8-1"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.5 2.8a2 2 0 0 1-.6 1.7L7.7 9.5a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 1.7-.6l2.8.5a2 2 0 0 1 1.5 2.8z"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'map-pin' => '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m8 12 2.5 2.5L16.5 9"/>',
        'alert-circle' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function nav_groups(string $role): array
{
    $groups = [
        'Workspace' => [
            ['dashboard.php', 'Dashboard', 'home', 'queue.view'],
        ],
        'Appointments & queue' => [
            ['appointments.php', 'Appointments', 'calendar', 'appointments.view'],
            ['book.php', 'Book for a Patient', 'plus', 'appointments.manage'],
            ['queue.php', 'Patient Queue', 'list', 'queue.view'],
            ['walkin.php', 'Walk-in Patients', 'plus', 'queue.checkin'],
        ],
        'Patient care' => [
            ['patients.php', 'Patients', 'users', 'patients.view'],
            ['households.php', 'Households', 'home', 'patients.view'],
            ['vitals.php', 'Vital Signs', 'activity', 'consult.view'],
            ['consultations.php', 'Consultations', 'clipboard', 'consult.view'],
        ],
        'Inventory & reports' => [
            ['inventory.php', 'Inventory', 'box', 'inventory.view'],
            ['dispense.php', 'Dispensing', 'clipboard', 'dispense'],
            ['reports.php', 'Reports', 'file', 'reports'],
        ],
        'Administration' => [
            ['services.php', 'Services & Schedules', 'sliders', 'services.manage'],
            ['users.php', 'User Accounts', 'shield', 'users.manage'],
            ['system_health.php', 'System Health', 'activity', 'settings'],
            ['audit.php', 'Audit Logs', 'file', 'audit'],
            ['settings.php', 'Settings', 'sliders', 'settings'],
        ],
        'Account' => [
            ['notifications.php', 'Notifications', 'bell', null],
            ['profile.php', 'My Profile', 'user', null],
        ],
    ];

    if ($role === 'resident') {
        $groups = [
            'Patient portal' => [
                ['book.php', 'Book Appointment', 'plus', null],
                ['my_appointments.php', 'My Appointments', 'calendar', null],
                ['my_records.php', 'My Health Records', 'file', null],
            ],
            'Account' => [
                ['notifications.php', 'Notifications', 'bell', null],
                ['profile.php', 'My Profile', 'user', null],
            ],
        ];
    }

    $visible = [];
    foreach ($groups as $label => $items) {
        $groupItems = [];
        foreach ($items as $item) {
            if ($item[3] === null || in_array($role, PERMS[$item[3]] ?? [], true)) {
                $groupItems[] = array_slice($item, 0, 3);
            }
        }
        if ($groupItems) {
            $visible[$label] = $groupItems;
        }
    }
    return $visible;
}

function page_start(string $title, array $opts = []): void
{
    $u = user();
    $self = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $unread = $u ? (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
    $center = setting('center_name', 'Barangay Health Center');
    $refresh = !empty($opts['refresh']);
    $adminDashboard = !empty($opts['admin_dashboard']);

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<script>(function(){try{var t=localStorage.getItem("cura_theme");if(!t)t=matchMedia("(prefers-color-scheme: light)").matches?"light":"dark";document.documentElement.dataset.theme=t}catch(e){}}())</script>';
    echo '<title>' . e($title) . ' · CURA</title><link rel="icon" type="image/svg+xml" href="' . e(url('assets/images/cura-icon.svg')) . '">';
    if ($refresh) {
        echo '<meta http-equiv="refresh" content="30">';
    }
    echo '<link rel="stylesheet" href="' . e(url('assets/css/cura.css')) . '?v=6">';
    echo '<link rel="stylesheet" href="' . e(url('assets/css/staff-shell.css')) . '?v=1">';
    if ($adminDashboard) {
        echo '<link rel="stylesheet" href="' . e(url('assets/css/admin-dashboard.css')) . '?v=1">';
    }
    echo '<link rel="stylesheet" href="' . e(url('assets/css/cinematic.css')) . '?v=5">';
    echo '<link rel="stylesheet" href="' . e(url('assets/css/forms.css')) . '?v=5">';
    echo '<link rel="stylesheet" href="' . e(url('assets/css/theme.css')) . '?v=2">';
    echo '</head>';
    echo '<body class="staff-page" data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '">';
    echo '<div class="cura-atmosphere" aria-hidden="true"><span>' . icon('plus', 48) . '</span><span>' . icon('pill', 42) . '</span><span>' . icon('heart', 54) . '</span><span>' . icon('hexagon', 52) . '</span><span>' . icon('plus', 34) . '</span></div>';

    if ($u) {
        $homeUrl = $u['role'] === 'resident' ? 'my_appointments.php' : 'dashboard.php';
        echo '<aside class="sidebar" id="sidebar"><div class="sidebar-brand-row"><a class="brand" href="' . e(url($homeUrl)) . '" aria-label="CURA home"><img class="cura-logo cura-logo-full cura-logo-dark" src="' . e(url('assets/images/cura-logo-dark.svg')) . '" alt="CURA" width="168" height="60"><img class="cura-logo cura-logo-full cura-logo-light" src="' . e(url('assets/images/cura-logo-light.svg')) . '" alt="CURA" width="168" height="60"><img class="cura-logo cura-logo-icon" src="' . e(url('assets/images/cura-icon.svg')) . '" alt="" width="38" height="38"></a><button type="button" class="sidebar-collapse" id="sidebarCollapseBtn" aria-label="Collapse navigation" aria-pressed="false">' . icon('chevron-down', 16) . '</button></div><nav aria-label="Main navigation">';
        foreach (nav_groups($u['role']) as $group => $items) {
            echo '<div class="nav-group"><div class="nav-group-label">' . e($group) . '</div>';
            foreach ($items as $item) {
                $badge = ($item[0] === 'notifications.php' && $unread > 0) ? ' <b class="dot">' . $unread . '</b>' : '';
                echo '<a href="' . e(url($item[0])) . '" title="' . e($item[1]) . '" data-nav-label="' . e($item[1]) . '"' . ($self === $item[0] ? ' class="on" aria-current="page"' : '') . '>' . icon($item[2]) . '<span>' . e($item[1]) . '</span>' . $badge . '</a>';
            }
            echo '</div>';
        }
        echo '</nav><a class="logout" href="' . e(url('logout.php')) . '" data-nav-label="Log out">' . icon('logout') . '<span>Log out</span></a></aside><div class="scrim" id="scrim"></div>';
        echo '<div class="main"><header class="topbar"><button class="iconbtn menu" id="menuBtn" aria-label="Menu" aria-controls="sidebar" aria-expanded="false">' . icon('menu', 22) . '</button><h1>' . e($title) . '</h1>';
        if (can('patients.view')) {
            echo '<form class="topbar-search" method="get" action="' . e(url('patients.php')) . '"><label class="sr-only" for="topbarPatientSearch">Search patients by ID, name or mobile number</label><span class="search-icon">' . icon('search', 18) . '</span><input id="topbarPatientSearch" type="search" name="q" placeholder="Search patients..." autocomplete="off"><button type="button" class="palette-shortcut" id="commandPaletteOpen" aria-label="Open command palette, Control K"><kbd>Ctrl K</kbd></button></form>';
        }
        echo '<div class="topright">';
        echo '<label class="sr-only" for="languageToggle">Interface language</label><select class="language-toggle" id="languageToggle" aria-label="Interface language"><option value="en">EN</option><option value="fil">FIL</option><option value="ceb">BIS</option><option value="cbk">CHA</option></select>';
        echo '<button class="iconbtn theme-toggle" id="darkModeToggle" aria-label="Switch to light theme" aria-pressed="false">' . icon('sun', 18) . '</button>';
        echo '<a class="iconbtn" href="' . e(url('notifications.php')) . '" aria-label="Notifications">' . icon('bell', 20) . ($unread ? '<b class="dot"></b>' : '') . '</a>';
        echo '<details class="profile-menu"><summary class="who"><span class="avatar">' . e(mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1))) . '</span><span class="whotxt">' . e($u['first_name'] . ' ' . $u['last_name']) . '<small>' . e(ucwords(str_replace('_', ' ', $u['role']))) . '</small></span>' . icon('chevron-down', 16) . '</summary><div class="profile-dropdown"><a href="' . e(url('profile.php')) . '" data-nav-label="My Profile">' . icon('user', 16) . '<span>My Profile</span></a><a href="' . e(url('logout.php')) . '" data-nav-label="Log out">' . icon('logout', 16) . '<span>Log out</span></a></div></details></div></header><main class="content">';
    } else {
        echo '<div class="main nolayout"><main class="content">';
    }

    foreach ($_SESSION['flash'] ?? [] as $flash) {
        echo '<div class="toast show ' . e($flash['t']) . '" role="alert">' . e($flash['m']) . '</div>';
    }
    unset($_SESSION['flash']);
}

function page_end(): void
{
    echo '</main></div><script src="' . e(url('assets/js/cura.js')) . '?v=8"></script><script src="' . e(url('assets/js/form-widgets.js')) . '?v=2"></script><script src="' . e(url('assets/js/forms.js')) . '?v=5"></script></body></html>';
}

function public_start(string $title, bool $showLinks = false): void
{
    $center = setting('center_name', 'Barangay Health Center');
    $authPage = $title === 'Log in';
    $registerPage = $title === 'Create account';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · CURA</title><link rel="icon" type="image/svg+xml" href="' . e(url('assets/images/cura-icon.svg')) . '">';
    echo '<script>(function(){try{var t=localStorage.getItem("cura_theme");if(!t)t=matchMedia("(prefers-color-scheme: light)").matches?"light":"dark";document.documentElement.dataset.theme=t}catch(e){}}())</script>';
    echo '<link rel="stylesheet" href="' . e(url('assets/css/cura.css')) . '?v=7"><link rel="stylesheet" href="' . e(url('assets/css/cinematic.css')) . '?v=6"><link rel="stylesheet" href="' . e(url('assets/css/forms.css')) . '?v=6"><link rel="stylesheet" href="' . e(url('assets/css/theme.css')) . '?v=2"></head>';
    if ($registerPage) {
        echo '<body class="public-page register-public-page" data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '"><header class="register-navbar"><a class="brand" href="' . e(url('index.php')) . '"><img class="cura-logo cura-logo-full cura-logo-dark" src="' . e(url('assets/images/cura-logo-dark.svg')) . '" alt="CURA" width="168" height="60"><img class="cura-logo cura-logo-full cura-logo-light" src="' . e(url('assets/images/cura-logo-light.svg')) . '" alt="CURA" width="168" height="60"></a><nav><a href="' . e(url('index.php')) . '">Back to home</a><a href="' . e(url('login.php')) . '">Sign in</a></nav></header><main class="register-main">';
        foreach ($_SESSION['flash'] ?? [] as $flash) echo '<div class="toast show ' . e($flash['t']) . '" role="alert">' . e($flash['m']) . '</div>';
        unset($_SESSION['flash']);
        return;
    }
    echo '<body class="' . ($authPage ? 'auth-page auth-split-page' : 'public-page') . '" data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '">';
    if ($authPage) {
        echo '<div class="auth-shell"><aside class="auth-form-panel"><header class="auth-panel-header"><a class="brand" href="' . e(url('index.php')) . '"><img class="cura-logo cura-logo-full cura-logo-dark" src="' . e(url('assets/images/cura-logo-dark.svg')) . '" alt="CURA" width="168" height="60"><img class="cura-logo cura-logo-full cura-logo-light" src="' . e(url('assets/images/cura-logo-light.svg')) . '" alt="CURA" width="168" height="60"></a><a class="auth-back-home" href="' . e(url('index.php')) . '">Back to home</a></header><div class="auth-form-scroll"><main class="auth-form-content">';
        foreach ($_SESSION['flash'] ?? [] as $flash) {
            echo '<div class="toast show ' . e($flash['t']) . '" role="alert">' . e($flash['m']) . '</div>';
        }
        unset($_SESSION['flash']);
        return;
    }
    echo '<div class="cura-atmosphere" aria-hidden="true"><span>' . icon('plus', 48) . '</span><span>' . icon('pill', 42) . '</span><span>' . icon('heart', 54) . '</span><span>' . icon('hexagon', 52) . '</span><span>' . icon('plus', 34) . '</span></div><header class="public-header"><a class="brand" href="' . e(url('index.php')) . '">';
    if ($authPage) {
        echo '<img class="cura-logo cura-logo-full cura-logo-dark" src="' . e(url('assets/images/cura-logo-dark.svg')) . '" alt="CURA — Community Unified Records & Appointments" width="168" height="60"><img class="cura-logo cura-logo-full cura-logo-light" src="' . e(url('assets/images/cura-logo-light.svg')) . '" alt="CURA — Community Unified Records & Appointments" width="168" height="60">';
    } else {
        echo '<img class="cura-logo cura-logo-full cura-logo-dark" src="' . e(url('assets/images/cura-logo-dark.svg')) . '" alt="CURA — Community Unified Records & Appointments" width="168" height="60"><img class="cura-logo cura-logo-full cura-logo-light" src="' . e(url('assets/images/cura-logo-light.svg')) . '" alt="CURA — Community Unified Records & Appointments" width="168" height="60">';
    }
    echo '</a>';
    if ($showLinks) {
        echo '<nav><a href="' . e(url('index.php')) . '">Home</a><a href="' . e(url('privacy.php')) . '">Privacy</a><a href="' . e(url('login.php')) . '">Sign in</a></nav>';
    }
    echo '</header><div class="main nolayout"><main class="content public-content">';
    foreach ($_SESSION['flash'] ?? [] as $flash) {
        echo '<div class="toast show ' . e($flash['t']) . '" role="alert">' . e($flash['m']) . '</div>';
    }
    unset($_SESSION['flash']);
}

function public_end(): void
{
    $authScripts = ['login.php'];
    $script = basename((string) $_SERVER['SCRIPT_NAME']);
    if ($script === 'register.php') {
        echo '</main><script src="' . e(url('assets/js/cura.js')) . '?v=8"></script><script src="' . e(url('assets/js/form-widgets.js')) . '?v=3"></script><script src="' . e(url('assets/js/forms.js')) . '?v=6"></script></body></html>';
        return;
    }
    if (in_array($script, $authScripts, true)) {
        echo '</main></div><footer class="auth-panel-footer"><span>© CURA, Barangay Health Center</span><nav><a href="' . e(url('privacy.php')) . '">Privacy</a><a href="' . e(url('index.php')) . '#help">Help</a></nav></footer></aside>';
        echo '<aside class="auth-art-panel" aria-label="CURA health pulse artwork"><div class="auth-art-glow"></div><svg class="care-journey ecg-art" viewBox="0 0 720 760" aria-hidden="true"><defs><linearGradient id="ecgLine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#a78bfa"/><stop offset=".55" stop-color="#f6c177"/><stop offset="1" stop-color="#c4b5fd"/></linearGradient><filter id="ecgGlow"><feGaussianBlur stdDeviation="7"/></filter></defs><ellipse cx="450" cy="390" rx="210" ry="210" fill="none" stroke="#c4b5fd" stroke-width="2" opacity=".12"/><ellipse cx="450" cy="390" rx="170" ry="170" fill="none" stroke="#c4b5fd" stroke-width="2" opacity=".16"/><ellipse cx="450" cy="390" rx="130" ry="130" fill="none" stroke="#f6c177" stroke-width="2" opacity=".12"/><path d="M40 430H170l46-30 38 52 38-150 50 238 44-110 40 0 38-42 38 42h162" fill="none" stroke="#8b5cf6" stroke-width="18" stroke-linecap="round" stroke-linejoin="round" opacity=".18" filter="url(#ecgGlow)"/><path d="M40 430H170l46-30 38 52 38-150 50 238 44-110 40 0 38-42 38 42h162" fill="none" stroke="url(#ecgLine)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><animate attributeName="stroke-dasharray" values="0 900;900 0" dur="5s" repeatCount="indefinite"/></path><g class="health-float"><circle cx="130" cy="170" r="34" fill="#fff" opacity=".07"/><path d="M130 188c-22-20-47 9-23 29l23 20 23-20c24-20-1-49-23-29z" fill="none" stroke="#d8b4fe" stroke-width="3"/></g></svg><div class="auth-art-card"><div class="auth-art-card-icon">' . icon('heart', 22) . '</div><p>Your health center, always with you.</p><div class="auth-art-bullets"><span>' . icon('calendar', 16) . 'Next appointment: Tue 9:00 AM</span><span>' . icon('list', 16) . 'Queue number 12</span><span>' . icon('bell', 16) . 'Immunization reminder</span></div></div></aside></div><script src="' . e(url('assets/js/cura.js')) . '?v=8"></script><script src="' . e(url('assets/js/form-widgets.js')) . '?v=3"></script><script src="' . e(url('assets/js/forms.js')) . '?v=6"></script></body></html>';
        return;
    }
    echo '</main></div><script src="' . e(url('assets/js/cura.js')) . '?v=6"></script><script src="' . e(url('assets/js/form-widgets.js')) . '?v=2"></script><script src="' . e(url('assets/js/forms.js')) . '?v=5"></script></body></html>';
}

function kpi(string $label, $value, string $ic = 'activity', string $sub = '', string $tone = ''): string
{
    return '<div class="kpi ' . e($tone) . '"><div class="kicon">' . icon($ic, 22) . '</div><div><div class="kval">' . e((string) $value) . '</div><div class="klabel">' . e($label) . '</div>' . ($sub !== '' ? '<div class="ksub">' . e($sub) . '</div>' : '') . '</div></div>';
}

function form_field_icon(string $name): string
{
    $key = strtolower($name);
    if (str_contains($key, 'password') || in_array($key, ['current', 'new', 'new2', 'setup_key'], true)) { return 'lock'; }
    if (str_contains($key, 'email')) { return 'mail'; }
    if (str_contains($key, 'mobile') || str_contains($key, 'phone')) { return 'phone'; }
    if (str_contains($key, 'date') || str_contains($key, 'birth')) { return 'calendar'; }
    if (str_contains($key, 'address') || str_contains($key, 'purok') || str_contains($key, 'barangay')) { return 'map-pin'; }
    if (str_contains($key, 'search') || $key === 'q') { return 'search'; }
    return 'user';
}

function form_field_label(string $label, bool $required, string $id): string
{
    $label = trim(preg_replace('/\s*\*+\s*/u', ' ', $label));
    return '<label class="f-label" id="' . e($id) . '-label" for="' . e($id) . '"><span>' . e($label) . '</span>' . ($required ? '' : ' <small class="field-optional">Optional</small>') . '</label>';
}

function input_field(string $label, string $name, $value = '', string $type = 'text', string $attr = '', bool $req = false, string $error = ''): string
{
    static $sequence = 0;
    $sequence++;
    $id = 'cura-field-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name) . '-' . $sequence;
    if (preg_match('/\bid="([^"]+)"/i', $attr, $idMatch)) {
        $id = $idMatch[1];
        $attr = preg_replace('/\s*\bid="[^"]+"/i', '', $attr, 1);
    }
    $required = $req || (bool) preg_match('/\brequired\b/i', $attr);
    $isPassword = $type === 'password';
    $isPhone = $type === 'tel' && in_array($name, ['mobile', 'emergency_mobile'], true);
    $isStrength = $isPassword && !in_array($name, ['password2', 'new2'], true) && strpos($attr, 'autocomplete="new-password"') !== false;
    if ($isPhone && is_string($value) && preg_match('/^(?:\+?63|0)?(9\d{9})$/', preg_replace('/[\s-]/', '', $value), $phoneMatch)) {
        $value = $phoneMatch[1];
    }
    if ($isPhone) {
        $attr = preg_replace('/\bplaceholder="[^"]*"/i', '', $attr);
        if (!preg_match('/\bmaxlength\s*=/i', $attr)) { $attr .= ' maxlength="11"'; }
        if (!preg_match('/\binputmode\s*=/i', $attr)) { $attr .= ' inputmode="tel"'; }
    }
    if ($isPassword && strpos($attr, 'autocomplete="new-password"') !== false && !preg_match('/\bpattern\s*=/i', $attr)) {
        $attr .= ' pattern="(?=.*[A-Za-z])(?=.*[0-9]).+"';
    }
    $placeholderValue = '';
    if (!$isPhone && preg_match('/\bplaceholder="([^"]*)"/i', $attr, $placeholderMatch)) {
        $placeholderValue = $placeholderMatch[1];
    }
    $attr = preg_replace('/\s*\bplaceholder="[^"]*"/i', '', $attr);
    if ($isPhone) {
        $placeholder = ' placeholder="9XXXXXXXXX"';
    } else {
        $placeholder = ' placeholder="' . e($placeholderValue !== '' ? $placeholderValue : ' ') . '"';
    }
    $serverError = $error !== '' ? ' data-server-error="' . e($error) . '"' : '';
    $phoneAttribute = $isPhone ? ' data-ph-phone' : '';
    $control = '<input class="form-control" id="' . e($id) . '" name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '"' . $placeholder . ' aria-invalid="false" aria-describedby="' . e($id) . '-error" data-form-control' . $phoneAttribute . $serverError . ' ' . trim($attr) . '>';
    $toggle = $isPassword ? '<button class="pwd-toggle" type="button" data-password-toggle aria-label="Show password" aria-controls="' . e($id) . '" aria-pressed="false">' . icon('eye', 19) . '</button>' : '';
    $phonePrefix = $isPhone ? '<span class="phone-prefix" aria-hidden="true">+63</span><span class="phone-divider" aria-hidden="true"></span>' : '';
    $phoneData = $isPhone ? ' data-ph-phone' : '';
    $passwordExtras = $isPassword ? '<small class="caps-warning" hidden>' . icon('alert-circle', 14) . ' Caps Lock is on</small>' . ($isStrength ? '<span class="password-strength" aria-live="polite"><span class="strength-track"><span class="strength-fill"></span></span><span class="strength-label">Password strength</span></span>' : '') : '';
    $fixedLabel = $isPhone || in_array($type, ['date', 'time', 'datetime-local', 'month', 'week'], true) ? ' is-fixed-label' : '';
    return '<div class="f form-field' . ($isPassword ? ' password-field' : '') . $fixedLabel . '" data-field-name="' . e($name) . '"' . $phoneData . '><div class="field-control' . ($isPassword ? ' pwd-wrap' : '') . ($isPhone ? ' phone-control' : '') . '">' . form_field_label($label, $required, $id) . $phonePrefix . icon(form_field_icon($name), 17) . $control . '<span class="field-valid" aria-hidden="true">' . icon('check-circle', 17) . '</span>' . $toggle . '</div><small class="field-error" id="' . e($id) . '-error" role="alert" aria-live="polite">' . ($error !== '' ? icon('alert-circle', 15) . '<span>' . e($error) . '</span>' : '') . '</small>' . $passwordExtras . '</div>';
}

function select_field(string $label, string $name, array $options, $selected = '', string $attr = '', bool $req = false, string $error = ''): string
{
    static $sequence = 0;
    $sequence++;
    $id = 'cura-field-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name) . '-' . $sequence;
    if (preg_match('/\bid="([^"]+)"/i', $attr, $idMatch)) {
        $id = $idMatch[1];
        $attr = preg_replace('/\s*\bid="[^"]+"/i', '', $attr, 1);
    }
    $required = $req || (bool) preg_match('/\brequired\b/i', $attr);
    $control = '<select class="form-control" id="' . e($id) . '" name="' . e($name) . '" aria-invalid="false" aria-describedby="' . e($id) . '-error" data-form-control ' . trim($attr) . '>';
    foreach ($options as $key => $value) {
        $control .= '<option value="' . e($key) . '"' . ((string) $key === (string) $selected ? ' selected' : '') . '>' . e($value) . '</option>';
    }
    $control .= '</select>';
    $serverError = $error !== '' ? ' data-server-error="' . e($error) . '"' : '';
    $segmented = $name === 'sex' ? ' data-segmented="sex"' : '';
    return '<div class="f form-field is-fixed-label" data-field-name="' . e($name) . '"' . $serverError . $segmented . '><div class="field-control">' . form_field_label($label, $required, $id) . icon(form_field_icon($name), 17) . $control . '<span class="field-valid" aria-hidden="true">' . icon('check-circle', 17) . '</span></div><small class="field-error" id="' . e($id) . '-error" role="alert" aria-live="polite">' . ($error !== '' ? icon('alert-circle', 15) . '<span>' . e($error) . '</span>' : '') . '</small></div>';
}

function purok_options(): array
{
    static $options = null;
    if ($options !== null) { return $options; }
    $options = ['' => 'Choose your purok'];
    foreach (rows("SELECT DISTINCT purok FROM patients WHERE purok IS NOT NULL AND purok <> '' ORDER BY purok") as $entry) {
        $options[$entry['purok']] = $entry['purok'];
    }
    if (count($options) === 1) {
        for ($number = 1; $number <= 10; $number++) { $options['Purok ' . $number] = 'Purok ' . $number; }
    }
    $options['__other__'] = 'Other / not listed';
    return $options;
}

function medicine_label(array $medicine): string
{
    $name = trim((string) ($medicine['name'] ?? ''));
    $details = [];
    $strength = trim((string) ($medicine['strength'] ?? ''));
    $form = trim((string) ($medicine['form'] ?? ''));
    if ($strength !== '') { $details[] = $strength; }
    if ($form !== '' && strcasecmp($form, 'Other') !== 0) { $details[] = $form; }
    return trim($name . ($details ? ' ' . implode(' · ', $details) : ''));
}

function textarea_field(string $label, string $name, $value = '', int $rows = 3, string $attr = '', string $error = ''): string
{
    static $sequence = 0;
    $sequence++;
    $id = 'cura-field-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name) . '-' . $sequence;
    if (preg_match('/\bid="([^"]+)"/i', $attr, $idMatch)) {
        $id = $idMatch[1];
        $attr = preg_replace('/\s*\bid="[^"]+"/i', '', $attr, 1);
    }
    $required = (bool) preg_match('/\brequired\b/i', $attr);
    $serverError = $error !== '' ? ' data-server-error="' . e($error) . '"' : '';
    return '<div class="f form-field' . (trim((string) $value) !== '' ? ' is-floating' : '') . '"' . $serverError . '><div class="field-control textarea-control">' . form_field_label($label, $required, $id) . icon(form_field_icon($name), 17) . '<textarea class="form-control" id="' . e($id) . '" name="' . e($name) . '" rows="' . max(2, $rows) . '" placeholder=" " aria-invalid="false" aria-describedby="' . e($id) . '-error" data-form-control ' . trim($attr) . '>' . e($value) . '</textarea><span class="field-valid" aria-hidden="true">' . icon('check-circle', 17) . '</span></div><small class="field-error" id="' . e($id) . '-error" role="alert" aria-live="polite">' . ($error !== '' ? icon('alert-circle', 15) . '<span>' . e($error) . '</span>' : '') . '</small></div>';
}

function empty_row(int $columns, string $message = 'No health records found.'): string
{
    return '<tr><td colspan="' . $columns . '" class="center muted" style="padding: 32px;">' . e($message) . '</td></tr>';
}
