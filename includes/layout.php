<?php
// Shared page layout and UI helpers.

function icon(string $name, int $size = 18): string
{
    static $paths = [
        'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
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
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function nav_items(string $role): array
{
    $items = [
        ['dashboard.php', 'Dashboard', 'home', 'queue.view'],
        ['appointments.php', 'Appointments', 'calendar', 'appointments.view'],
        ['book.php', 'Book for a Patient', 'plus', 'appointments.manage'],
        ['queue.php', 'Patient Queue', 'list', 'queue.view'],
        ['walkin.php', 'Walk-in Patients', 'plus', 'queue.checkin'],
        ['patients.php', 'Patients', 'users', 'patients.view'],
        ['vitals.php', 'Vital Signs', 'activity', 'consult.view'],
        ['consultations.php', 'Consultations', 'clipboard', 'consult.view'],
        ['inventory.php', 'Inventory', 'box', 'inventory.view'],
        ['dispense.php', 'Dispensing', 'clipboard', 'dispense'],
        ['reports.php', 'Reports', 'file', 'reports'],
        ['services.php', 'Services & Schedules', 'sliders', 'services.manage'],
        ['users.php', 'User Accounts', 'shield', 'users.manage'],
        ['audit.php', 'Audit Logs', 'file', 'audit'],
        ['settings.php', 'Settings', 'sliders', 'settings'],
    ];
    $visible = [];
    foreach ($items as $item) {
        if (in_array($role, PERMS[$item[3]] ?? [], true)) {
            $visible[] = array_slice($item, 0, 3);
        }
    }

    if ($role === 'resident') {
        $visible = [
            ['book.php', 'Book Appointment', 'plus'],
            ['my_appointments.php', 'My Appointments', 'calendar'],
            ['my_records.php', 'My Health Records', 'file'],
        ];
    }
    $visible[] = ['notifications.php', 'Notifications', 'bell'];
    $visible[] = ['profile.php', 'My Profile', 'user'];
    return $visible;
}

function page_start(string $title, array $opts = []): void
{
    $u = user();
    $self = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $unread = $u ? (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
    $center = setting('center_name', 'Barangay Health Center');
    $refresh = !empty($opts['refresh']);

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · CURA</title><link rel="icon" href="' . e(url('assets/images/logo.svg')) . '">';
    if ($refresh) {
        echo '<meta http-equiv="refresh" content="30">';
    }
    echo '<link rel="stylesheet" href="' . e(url('assets/css/cura.css')) . '?v=3"></head>';
    echo '<body data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '">';

    if ($u) {
        echo '<aside class="sidebar" id="sidebar"><a class="brand" href="' . e(url($u['role'] === 'resident' ? 'my_appointments.php' : 'dashboard.php')) . '"><img src="' . e(url('assets/images/logo.svg')) . '" alt="" width="34" height="34"><span>CURA<small>' . e($center) . '</small></span></a><nav>';
        echo '<div class="nav-group-label">Main Navigation</div>';
        foreach (nav_items($u['role']) as $item) {
            $badge = ($item[0] === 'notifications.php' && $unread > 0) ? ' <b class="dot">' . $unread . '</b>' : '';
            echo '<a href="' . e(url($item[0])) . '"' . ($self === $item[0] ? ' class="on" aria-current="page"' : '') . '>' . icon($item[2]) . '<span>' . e($item[1]) . '</span>' . $badge . '</a>';
        }
        echo '</nav><a class="logout" href="' . e(url('logout.php')) . '">' . icon('logout') . '<span>Log out</span></a></aside><div class="scrim" id="scrim"></div>';
        echo '<div class="main"><header class="topbar"><button class="iconbtn menu" id="menuBtn" aria-label="Menu">' . icon('menu', 22) . '</button><h1>' . e($title) . '</h1><div class="topright">';
        echo '<button class="iconbtn" id="darkModeToggle" aria-label="Theme">🌙</button>';
        echo '<a class="iconbtn" href="' . e(url('notifications.php')) . '" aria-label="Notifications">' . icon('bell', 20) . ($unread ? '<b class="dot"></b>' : '') . '</a>';
        echo '<a class="who" href="' . e(url('profile.php')) . '"><span class="avatar">' . e(mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1))) . '</span><span class="whotxt">' . e($u['first_name'] . ' ' . $u['last_name']) . '<small>' . e(ucwords(str_replace('_', ' ', $u['role']))) . '</small></span></a></div></header><main class="content">';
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
    echo '</main></div><script src="' . e(url('assets/js/cura.js')) . '?v=2"></script></body></html>';
}

function public_start(string $title, bool $showLinks = false): void
{
    $center = setting('center_name', 'Barangay Health Center');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · CURA</title><link rel="icon" href="' . e(url('assets/images/logo.svg')) . '"><link rel="stylesheet" href="' . e(url('assets/css/cura.css')) . '?v=3"></head>';
    echo '<body data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '"><header class="public-header"><a class="brand" href="' . e(url('index.php')) . '"><img src="' . e(url('assets/images/logo.svg')) . '" alt="" width="34" height="34"><span>CURA<small>' . e($center) . '</small></span></a>';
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
    echo '</main></div><script src="' . e(url('assets/js/cura.js')) . '?v=2"></script></body></html>';
}

function kpi(string $label, $value, string $ic = 'activity', string $sub = '', string $tone = ''): string
{
    return '<div class="kpi ' . e($tone) . '"><div class="kicon">' . icon($ic, 22) . '</div><div><div class="kval">' . e((string) $value) . '</div><div class="klabel">' . e($label) . '</div>' . ($sub !== '' ? '<div class="ksub">' . e($sub) . '</div>' : '') . '</div></div>';
}

function input_field(string $label, string $name, $value = '', string $type = 'text', string $attr = '', bool $req = false): string
{
    $requiredMark = $req ? '<span class="req">*</span>' : '';
    if ($type === 'password') {
        return '<label class="f"><span>' . e($label) . $requiredMark . '</span><div class="pwd-wrap"><input type="password" name="' . e($name) . '" value="' . e($value) . '" ' . $attr . '><button type="button" class="pwd-toggle" aria-label="Toggle password visibility">Show</button></div></label>';
    }
    return '<label class="f"><span>' . e($label) . $requiredMark . '</span><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" ' . $attr . '></label>';
}

function select_field(string $label, string $name, array $options, $selected = '', string $attr = '', bool $req = false): string
{
    $requiredMark = $req ? '<span class="req">*</span>' : '';
    $html = '<label class="f"><span>' . e($label) . $requiredMark . '</span><select name="' . e($name) . '" ' . $attr . '>';
    foreach ($options as $key => $value) {
        $html .= '<option value="' . e($key) . '"' . ((string) $key === (string) $selected ? ' selected' : '') . '>' . e($value) . '</option>';
    }
    return $html . '</select></label>';
}

function empty_row(int $columns, string $message = 'No health records found.'): string
{
    return '<tr><td colspan="' . $columns . '" class="center muted" style="padding: 32px;">' . e($message) . '</td></tr>';
}
