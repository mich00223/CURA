<?php
// Shared page layout and small UI helpers.

function icon(string $n, int $s = 18): string
{
    static $P = [
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'box' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>',
        'sliders' => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'chart' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'list' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pin' => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'alert' => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($P[$n] ?? '') . '</svg>';
}

function nav_items(string $role): array
{
    $dash = ['dashboard.php', 'Dashboard', 'home'];
    $map = [
        'resident' => [$dash, ['book.php', 'Book Appointment', 'plus'], ['my_appointments.php', 'My Appointments', 'calendar'], ['my_records.php', 'My Health Records', 'file'], ['notifications.php', 'Notifications', 'bell'], ['profile.php', 'My Profile', 'user']],
        'receptionist' => [$dash, ['appointments.php', 'Appointments', 'calendar'], ['queue.php', 'Patient Queue', 'list'], ['walkin.php', 'Walk-in Patients', 'plus'], ['patients.php', 'Patients', 'users'], ['reports.php', 'Reports', 'chart'], ['notifications.php', 'Notifications', 'bell'], ['profile.php', 'My Profile', 'user']],
        'nurse' => [$dash, ['queue.php', 'Queue & Assessment', 'list'], ['appointments.php', 'Appointments', 'calendar'], ['walkin.php', 'Walk-in Patients', 'plus'], ['patients.php', 'Patients', 'users'], ['dispense.php', 'Dispensing', 'clipboard'], ['inventory.php', 'Inventory', 'box'], ['reports.php', 'Reports', 'chart'], ['notifications.php', 'Notifications', 'bell'], ['profile.php', 'My Profile', 'user']],
        'doctor' => [$dash, ['queue.php', 'Patient Queue', 'list'], ['appointments.php', 'Appointments', 'calendar'], ['patients.php', 'Patients', 'users'], ['consultations.php', 'Consultations', 'activity'], ['inventory.php', 'Medicine List', 'box'], ['reports.php', 'Reports', 'chart'], ['notifications.php', 'Notifications', 'bell'], ['profile.php', 'My Profile', 'user']],
        'super_admin' => [$dash, ['appointments.php', 'Appointments', 'calendar'], ['queue.php', 'Patient Queue', 'list'], ['walkin.php', 'Walk-in Patients', 'plus'], ['patients.php', 'Patients', 'users'], ['consultations.php', 'Consultations', 'activity'], ['dispense.php', 'Dispensing', 'clipboard'], ['inventory.php', 'Inventory', 'box'], ['services.php', 'Services & Schedules', 'sliders'], ['reports.php', 'Reports', 'chart'], ['users.php', 'User Accounts', 'shield'], ['audit.php', 'Audit Logs', 'file'], ['settings.php', 'Settings', 'sliders'], ['notifications.php', 'Notifications', 'bell'], ['profile.php', 'My Profile', 'user']],
    ];
    return $map[$role] ?? [$dash];
}

function page_start(string $title, array $opts = []): void
{
    $u = user();
    $self = basename($_SERVER['SCRIPT_NAME']);
    $alias = ['patient.php' => 'patients.php', 'reschedule.php' => 'appointments.php', 'consult.php' => 'consultations.php', 'vitals.php' => 'queue.php'];
    $active = $alias[$self] ?? $self;
    $unread = $u ? (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
    $roleNames = ['super_admin' => 'Super Admin', 'doctor' => 'Doctor', 'nurse' => 'Nurse / Midwife', 'receptionist' => 'Health Worker', 'resident' => 'Resident'];
    $center = setting('center_name', 'Barangay Health Center');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · CURA</title><link rel="icon" href="' . url('assets/images/logo.svg') . '">';
    echo '<link rel="stylesheet" href="' . url('assets/css/cura.css') . '?v=1"></head>';
    echo '<body data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '"' . (!empty($opts['refresh']) ? ' data-autorefresh="45"' : '') . '>';
    if ($u) {
        echo '<aside class="sidebar" id="sidebar"><a class="brand" href="' . url('dashboard.php') . '"><img src="' . url('assets/images/logo.svg') . '" alt="" width="34" height="34"><span>CURA<small>' . e($center) . '</small></span></a><nav>';
        foreach (nav_items($u['role']) as $n) {
            $badge = ($n[0] === 'notifications.php' && $unread > 0) ? ' <b class="dot">' . $unread . '</b>' : '';
            echo '<a href="' . url($n[0]) . '" class="' . ($active === $n[0] ? 'on' : '') . '">' . icon($n[2]) . '<span>' . e($n[1]) . '</span>' . $badge . '</a>';
        }
        echo '</nav><a class="logout" href="' . url('logout.php') . '">' . icon('logout') . '<span>Log out</span></a></aside><div class="scrim" id="scrim"></div>';
        echo '<div class="main"><header class="topbar"><button class="iconbtn menu" id="menuBtn" aria-label="Menu">' . icon('menu', 22) . '</button><h1>' . e($title) . '</h1><div class="topright">';
        echo '<a class="iconbtn" href="' . url('notifications.php') . '" aria-label="Notifications">' . icon('bell', 20) . ($unread ? '<b class="dot">' . $unread . '</b>' : '') . '</a>';
        echo '<div class="who"><span class="avatar">' . e(mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1))) . '</span><span class="whotxt">' . e($u['first_name'] . ' ' . $u['last_name']) . '<small>' . e($roleNames[$u['role']] ?? $u['role']) . '</small></span></div></div></header><main class="content">';
    } else {
        echo '<div class="main nolayout"><main class="content">';
    }
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert a-' . e($f['t']) . '" role="alert">' . e($f['m']) . '</div>';
    }
    unset($_SESSION['flash']);
}
function page_end(): void
{
    echo '</main></div><script src="' . url('assets/js/cura.js') . '?v=1"></script></body></html>';
}

// Public (logged-out) pages: login, register, etc.
function public_start(string $title, bool $wide = false): void
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · CURA</title><link rel="icon" href="' . url('assets/images/logo.svg') . '">';
    echo '<link rel="stylesheet" href="' . url('assets/css/cura.css') . '?v=1"></head><body data-base="' . e(BASE_PATH) . '" data-csrf="' . e(csrf_token()) . '">';
    echo '<div class="authwrap"><div class="authcard' . ($wide ? ' wide' : '') . '"><a class="authbrand" href="' . url('index.php') . '"><img src="' . url('assets/images/logo.svg') . '" alt="" width="40" height="40"><span>CURA<small>' . e(setting('center_name', 'Barangay Health Center')) . '</small></span></a>';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert a-' . e($f['t']) . '" role="alert">' . e($f['m']) . '</div>';
    }
    unset($_SESSION['flash']);
}
function public_end(): void
{
    echo '</div></div><script src="' . url('assets/js/cura.js') . '?v=1"></script></body></html>';
}

function kpi(string $label, $value, string $ic = 'activity', string $sub = '', string $tone = ''): string
{
    return '<div class="kpi ' . e($tone) . '"><div class="kicon">' . icon($ic, 20) . '</div><div><div class="kval">' . e((string) $value) . '</div><div class="klabel">' . e($label) . '</div>' . ($sub !== '' ? '<div class="ksub">' . e($sub) . '</div>' : '') . '</div></div>';
}
function bars(array $labels, array $vals): string
{
    $max = max(1, (int) max($vals ?: [0]));
    $h = '<div class="bars">';
    foreach ($labels as $i => $l) {
        $v = (int) ($vals[$i] ?? 0);
        $h .= '<div class="bar"><span class="bv">' . $v . '</span><i style="height:' . max(3, (int) round($v / $max * 100)) . '%"></i><em>' . e($l) . '</em></div>';
    }
    return $h . '</div>';
}
function hbars(array $labels, array $vals): string
{
    $max = max(1, (int) max($vals ?: [0]));
    $h = '<div class="hbars">';
    foreach ($labels as $i => $l) {
        $v = (int) ($vals[$i] ?? 0);
        $h .= '<div class="hb"><span>' . e($l) . '</span><div><i style="width:' . max(2, (int) round($v / $max * 100)) . '%"></i></div><b>' . $v . '</b></div>';
    }
    return $h . '</div>';
}
function input_field(string $label, string $name, $value = '', string $type = 'text', string $attr = ''): string
{
    return '<label class="f"><span>' . e($label) . '</span><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" ' . $attr . '></label>';
}
function select_field(string $label, string $name, array $opts, $sel = '', string $attr = ''): string
{
    $h = '<label class="f"><span>' . e($label) . '</span><select name="' . e($name) . '" ' . $attr . '>';
    foreach ($opts as $k => $v) { $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $sel ? ' selected' : '') . '>' . e($v) . '</option>'; }
    return $h . '</select></label>';
}
function textarea_field(string $label, string $name, $value = '', int $rows = 3, string $attr = ''): string
{
    return '<label class="f"><span>' . e($label) . '</span><textarea name="' . e($name) . '" rows="' . $rows . '" ' . $attr . '>' . e($value) . '</textarea></label>';
}
function empty_row(int $cols, string $msg = 'Nothing to show yet.'): string
{
    return '<tr><td colspan="' . $cols . '" class="muted center">' . e($msg) . '</td></tr>';
}
