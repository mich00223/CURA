<?php
// CURA core: loaded by every page.
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set((string) env('APP_TIMEZONE', 'Asia/Manila'));
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'local' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', CURA_ROOT . '/storage/error.log');

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

if (session_status() === PHP_SESSION_NONE) {
    session_name('CURASESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_PATH !== '' ? BASE_PATH . '/' : '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/* ------------------------------------------------------------------ Database */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306') . ';dbname=' . env('DB_NAME', 'cura') . ';charset=utf8mb4',
                (string) env('DB_USER', 'root'),
                (string) env('DB_PASS', ''),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $pdo->exec("SET time_zone = '" . env('DB_TZ', '+08:00') . "'");
        } catch (PDOException $ex) {
            error_log('DB connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('<h2>CURA cannot connect to the database.</h2><p>Start MySQL in XAMPP, import <code>database/cura.sql</code>, and check the DB_ values in your <code>.env</code> file. Then open <a href="' . BASE_PATH . '/check.php">check.php</a> to diagnose.</p>');
        }
    }
    return $pdo;
}
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r ?: null; }
function val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

// Adds booking integrity columns safely for installations imported before this release.
function migrate_appointment_booking_schema(): void
{
    try {
        $pdo = db();
        $column = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'active_slot_key'")->fetchColumn();
        if (!(int) $column) {
            $pdo->exec('ALTER TABLE appointments ADD COLUMN active_slot_key TINYINT UNSIGNED NULL AFTER appt_time');
        }
        $pdo->exec("UPDATE appointments SET active_slot_key = 1 WHERE status NOT IN ('cancelled','rescheduled','no_show','completed')");
        $pdo->exec("UPDATE appointments SET active_slot_key = NULL WHERE status IN ('cancelled','rescheduled','no_show','completed')");
        $index = $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND INDEX_NAME = 'uq_patient_active_slot'")->fetchColumn();
        if (!(int) $index) {
            $pdo->exec('ALTER TABLE appointments ADD UNIQUE KEY uq_patient_active_slot (patient_id, appt_date, appt_time, active_slot_key)');
        }
        q("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES ('same_day_cutoff_min','30'), ('max_active_appointments','3')");
    } catch (Throwable $ex) {
        error_log('appointment booking migration: ' . $ex->getMessage());
    }
}

migrate_appointment_booking_schema();

function migrate_household_registration_schema(): void
{
    try {
        $pdo = db();
        $pdo->exec("CREATE TABLE IF NOT EXISTS barangays (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          psgc_code VARCHAR(20) NULL,
          name VARCHAR(120) NOT NULL,
          city VARCHAR(120) NOT NULL DEFAULT 'Zamboanga City',
          health_center_id INT UNSIGNED NULL,
          active TINYINT(1) NOT NULL DEFAULT 1,
          UNIQUE KEY uq_barangay_city (name, city),
          KEY idx_barangay_name (name)
        ) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS households (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          household_code VARCHAR(24) NOT NULL UNIQUE,
          barangay_id INT UNSIGNED NULL,
          purok_sitio VARCHAR(80) NULL,
          address_note VARCHAR(255) NULL,
          head_resident_id INT UNSIGNED NULL,
          families_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS family_units (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          household_id INT UNSIGNED NOT NULL,
          label VARCHAR(80) NOT NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        $names = [
            'Ayala','Baliwasan','Baluno','Boalan','Bolong','Buenavista','Bunguiao','Busay','Cabaluay','Cacao','Calabasa','Calarian','Camino Nuevo','Campo Islam','Canelar','Capisan','Cawit','Culianan','Curuan','Dita','Divisoria','Dulian (Upper Bunguiao)','Dulian (Upper Pasonanca)','Guisao','Guiwan','Isla Vista','Kasanyangan','La Paz','Labuan','Lamisahan','Landang Gua','Landang Laum','Lanzones','Lapakan','Latuan','Licomo','Limaong','Lubigan','Lumayang','Lumbangan','Lunzuran','Maasin','Malagutay','Mampang','Manalipa','Mangusu','Manicahan','Mariki','Mercedes','Muti','Pamucutan','Pangapuyan','Panubigan','Pasilmogan','Pasobolong','Pasonanca','Patalon','Putik','Quiniput','Recodo','Rio Hondo','San Jose Cawa-Cawa','San Jose Gusu','San Roque','Sangali','Santa Barbara','Santa Catalina','Santa Maria','Santo Niño','Sibulao','Sinubong','Sinunuc','Tagasilay','Taguiti','Talabaan','Talisayan','Taluksangay','Tetuan','Tigbalabag','Tigtabon','Tolosa','Tugbungan','Tulungatung','Tumaga','Tumalutab','Tumba-Tutukan','Victoria','Vitali','Zambowood','Zone I','Zone II','Zone III','Zone IV'
        ];
        $insertBarangay = $pdo->prepare('INSERT IGNORE INTO barangays (name, city, active) VALUES (?, ?, 1)');
        foreach ($names as $name) { $insertBarangay->execute([$name, 'Zamboanga City']); }
        $patientColumns = [
            'household_id' => 'INT UNSIGNED NULL',
            'family_unit_id' => 'INT UNSIGNED NULL',
            'household_role' => "ENUM('head','spouse','child','relative','non_relative','boarder','other') NULL",
            'living_situation' => "ENUM('owner','renter','staying_with_other_household','boarder','temporary','other') NULL",
            'relation_to_head' => 'VARCHAR(80) NULL',
            'stay_duration' => 'VARCHAR(40) NULL',
            'household_head_name' => 'VARCHAR(120) NULL',
            'own_family_with_you' => "ENUM('yes','no') NULL",
            'own_family_count' => 'TINYINT UNSIGNED NULL',
            'place_manager' => 'VARCHAR(120) NULL',
            'other_living' => 'VARCHAR(120) NULL',
            'qr_token' => 'VARCHAR(64) NULL',
        ];
        foreach ($patientColumns as $name => $definition) {
            $exists = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients' AND COLUMN_NAME = " . $pdo->quote($name))->fetchColumn();
            if (!$exists) { $pdo->exec('ALTER TABLE patients ADD COLUMN ' . $name . ' ' . $definition); }
        }
        $qrIndex = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients' AND INDEX_NAME = 'uq_patient_qr_token'")->fetchColumn();
        if (!$qrIndex) { $pdo->exec('ALTER TABLE patients ADD UNIQUE KEY uq_patient_qr_token (qr_token)'); }
    } catch (Throwable $ex) {
        error_log('household registration migration: ' . $ex->getMessage());
    }
}

migrate_household_registration_schema();

/* ------------------------------------------------------------------ Helpers */
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $p = ''): string { return BASE_PATH . '/' . ltrim($p, '/'); }
function redirect(string $p)
{
    header('Location: ' . (preg_match('#^https?://#', $p) ? $p : url($p)));
    exit;
}
function p(string $k, string $d = ''): string { return trim((string) ($_POST[$k] ?? $d)); }
function g(string $k, string $d = ''): string { return trim((string) ($_GET[$k] ?? $d)); }
function is_post(): bool { return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['t' => $type, 'm' => $msg]; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
// Every POST request must carry a valid CSRF token.
if (is_post()) {
    $tok = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!hash_equals($_SESSION['csrf'] ?? '', $tok)) {
        http_response_code(419);
        exit('Your security token expired. Please go back, refresh the page and try again.');
    }
}

function setting(string $k, $d = '')
{
    static $c = null;
    if ($c === null) {
        $c = [];
        try {
            foreach (rows('SELECT setting_key, setting_value FROM system_settings') as $r) {
                $c[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $ex) {
        }
    }
    return $c[$k] ?? $d;
}
function set_setting(string $k, string $v): void
{
    q('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?', [$k, $v, $v]);
}

function norm_mobile(string $m): ?string
{
    $m = preg_replace('/[\s\-\(\)]/', '', $m);
    if (preg_match('/^\+?63(9\d{9})$/', $m, $x)) { return '0' . $x[1]; }
    if (preg_match('/^09\d{9}$/', $m)) { return $m; }
    return null;
}
function pname(array $r, string $pfx = ''): string
{
    $mid = trim((string) ($r[$pfx . 'middle_name'] ?? ''));
    $parts = [$r[$pfx . 'first_name'] ?? '', $mid !== '' ? mb_substr($mid, 0, 1) . '.' : '', $r[$pfx . 'last_name'] ?? '', $r[$pfx . 'suffix'] ?? ''];
    return trim(preg_replace('/\s+/', ' ', implode(' ', $parts)));
}
function age_of(?string $dob): int
{
    if (!$dob) { return 0; }
    return (int) (new DateTime($dob))->diff(new DateTime('today'))->y;
}
function fmt_date(?string $d): string { return $d ? date('M j, Y', strtotime($d)) : '—'; }
function fmt_time(?string $t): string { return $t ? date('g:i A', strtotime($t)) : '—'; }
function fmt_dt(?string $d): string { return $d ? date('M j, Y g:i A', strtotime($d)) : '—'; }

const STATUS_LABELS = [
    'pending' => 'Pending', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked In', 'waiting' => 'Waiting',
    'in_assessment' => 'In Assessment', 'for_doctor' => 'For Doctor', 'in_consultation' => 'In Consultation',
    'completed' => 'Completed', 'cancelled' => 'Cancelled', 'rescheduled' => 'Rescheduled', 'no_show' => 'No Show',
];
const STATUS_COLORS = [
    'pending' => 'warn', 'confirmed' => 'info', 'checked_in' => 'info', 'waiting' => 'warn', 'in_assessment' => 'info',
    'for_doctor' => 'primary', 'in_consultation' => 'primary', 'completed' => 'ok', 'cancelled' => 'bad',
    'rescheduled' => 'muted', 'no_show' => 'bad',
];
const ACTIVE_QUEUE = ['checked_in', 'waiting', 'in_assessment', 'for_doctor', 'in_consultation'];
function status_label(string $s): string { return STATUS_LABELS[$s] ?? $s; }
function status_badge(string $s): string
{
    return '<span class="badge b-' . (STATUS_COLORS[$s] ?? 'muted') . '">' . e(status_label($s)) . '</span>';
}

/* ------------------------------------------------------------------ Auth & permissions */
const PERMS = [
    'patients.view'      => ['super_admin', 'doctor', 'nurse', 'receptionist'],
    'patients.edit'      => ['super_admin', 'nurse', 'receptionist'],      // demographics
    'patients.medical'   => ['doctor', 'nurse'],                         // view medical data
    'patients.clinical'  => ['doctor', 'nurse'],                         // edit allergies / conditions
    'appointments.view'  => ['super_admin', 'doctor', 'nurse', 'receptionist'],
    'appointments.manage' => ['super_admin', 'receptionist'],
    'queue.view'         => ['super_admin', 'doctor', 'nurse', 'receptionist'],
    'queue.checkin'      => ['super_admin', 'nurse', 'receptionist'],
    'vitals.record'      => ['nurse'],
    'consult.view'       => ['doctor', 'nurse'],
    'consult.write'      => ['doctor'],
    'dispense'           => ['super_admin', 'nurse'],
    'inventory.view'     => ['super_admin', 'nurse', 'doctor'],
    'inventory.manage'   => ['super_admin', 'nurse'],
    'services.manage'    => ['super_admin'],
    'users.manage'       => ['super_admin'],
    'settings'           => ['super_admin'],
    'audit'              => ['super_admin'],
    'reports'            => ['super_admin', 'doctor', 'nurse', 'receptionist'],
    'reports.inventory'  => ['super_admin', 'nurse'],
    'reports.demographics' => ['super_admin'],
];

function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = row('SELECT u.*, r.code AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.is_active = 1', [$_SESSION['uid']]);
            if (!$u) { unset($_SESSION['uid']); }
        }
    }
    return $u;
}
function require_login(): array
{
    $u = user();
    if (!$u) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    $limit = ((int) setting('session_timeout_min', 30)) * 60;
    if (isset($_SESSION['last']) && (time() - $_SESSION['last']) > $limit) {
        unset($_SESSION['uid'], $_SESSION['last']);
        session_regenerate_id(true);
        flash('warning', 'Your session expired due to inactivity. Please log in again.');
        redirect('login.php');
    }
    $_SESSION['last'] = time();
    $self = basename($_SERVER['SCRIPT_NAME']);
    if ($u['must_change_password'] && !in_array($self, ['profile.php', 'logout.php'], true)) {
        flash('warning', 'For your security, please set a new password before continuing.');
        redirect('profile.php?pw=1');
    }
    return $u;
}
function can(string $perm): bool
{
    $u = user();
    return $u ? in_array($u['role'], PERMS[$perm] ?? [], true) : false;
}
function require_perm(string $perm): array
{
    $u = require_login();
    if (!can($perm)) {
        audit('access_denied', 'permission', null, $perm . ' on ' . basename($_SERVER['SCRIPT_NAME']));
        http_response_code(403);
        page_start('Access denied');
        echo '<div class="card empty"><h2>Access denied</h2><p>Your account role does not have permission to open this page.</p><a class="btn" href="' . url('dashboard.php') . '">Back to dashboard</a></div>';
        page_end();
        exit;
    }
    return $u;
}
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        audit('access_denied', 'role', null, implode(',', $roles) . ' on ' . basename($_SERVER['SCRIPT_NAME']));
        http_response_code(403);
        page_start('Access denied');
        echo '<div class="card empty"><h2>Access denied</h2><p>This page is not available for your role.</p><a class="btn" href="' . url('dashboard.php') . '">Back to dashboard</a></div>';
        page_end();
        exit;
    }
    return $u;
}
function patient_for_user(int $uid): ?array { return row('SELECT * FROM patients WHERE user_id = ?', [$uid]); }

function audit(string $action, string $entity = '', $id = null, string $details = '', ?int $uid = null): void
{
    try {
        q('INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)',
            [$uid ?? (user()['id'] ?? null), $action, $entity, $id, mb_substr($details, 0, 1000), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $ex) {
        error_log('audit failed: ' . $ex->getMessage());
    }
}

function rate_limited(string $bucket, int $max, int $windowSec): bool
{
    if (random_int(1, 50) === 1) { q('DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)'); }
    $c = (int) val('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > (NOW() - INTERVAL ' . (int) $windowSec . ' SECOND)', [$bucket]);
    if ($c >= $max) { return true; }
    q('INSERT INTO rate_limits (bucket) VALUES (?)', [$bucket]);
    return false;
}

/* ------------------------------------------------------------------ Notifications */
function notify(int $userId, string $title, string $msg, string $link = ''): void
{
    q('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)', [$userId, $title, $msg, $link ?: null]);
}
function notify_role(string $role, string $title, string $msg, string $link = ''): void
{
    q('INSERT INTO notifications (user_id, title, message, link) SELECT u.id, ?, ?, ? FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = ? AND u.is_active = 1',
        [$title, $msg, $link ?: null, $role]);
}
// In-app notification for a patient who has an account; optional SMS (keep SMS text generic: never medical details).
function notify_patient(int $patientId, string $title, string $msg, string $link = '', bool $sms = false): void
{
    $p = row('SELECT user_id, mobile FROM patients WHERE id = ?', [$patientId]);
    if (!$p || !$p['user_id']) { return; }
    notify((int) $p['user_id'], $title, $msg, $link);
    if ($sms && $p['mobile']) { sms_send($p['mobile'], 'CURA: ' . $msg, 'Notification: ' . $title); }
}

/* ------------------------------------------------------------------ SMS & OTP */
function http_post(string $url, array $fields, ?string $userpwd = null): array
{
    if (!function_exists('curl_init')) { return [0, '', 'PHP cURL extension is not enabled.']; }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    if ($userpwd) { curl_setopt($ch, CURLOPT_USERPWD, $userpwd); }
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, (string) $body, $err];
}
// Returns ['ok'=>bool, 'error'=>string, 'test'=>bool]. $logAs lets us log a redacted text (never log OTP codes).
function sms_send(string $mobile, string $message, ?string $logAs = null): array
{
    $driver = strtolower((string) env('SMS_DRIVER', 'none'));
    $res = ['ok' => false, 'error' => '', 'test' => false];
    $resp = '';
    try {
        if ($driver === 'test') {
            if (APP_ENV !== 'local') { $res['error'] = 'SMS test mode is disabled when APP_ENV is not "local".'; }
            else { $res['ok'] = true; $res['test'] = true; }
        } elseif ($driver === 'semaphore') {
            $key = (string) env('SEMAPHORE_API_KEY', '');
            if ($key === '') { $res['error'] = 'SEMAPHORE_API_KEY is not set.'; }
            else {
                $f = ['apikey' => $key, 'number' => $mobile, 'message' => $message];
                if (env('SMS_SENDER_NAME')) { $f['sendername'] = env('SMS_SENDER_NAME'); }
                [$code, $body, $err] = http_post('https://api.semaphore.co/api/v4/messages', $f);
                $resp = $code . ' ' . ($err ?: $body);
                if ($code >= 200 && $code < 300) { $res['ok'] = true; } else { $res['error'] = 'SMS provider error (' . $code . ').'; }
            }
        } elseif ($driver === 'twilio') {
            $sid = (string) env('TWILIO_ACCOUNT_SID', ''); $tok = (string) env('TWILIO_AUTH_TOKEN', ''); $from = (string) env('TWILIO_FROM', '');
            if ($sid === '' || $tok === '' || $from === '') { $res['error'] = 'Twilio credentials are not set.'; }
            else {
                [$code, $body, $err] = http_post('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json',
                    ['To' => '+63' . substr($mobile, 1), 'From' => $from, 'Body' => $message], $sid . ':' . $tok);
                $resp = $code . ' ' . ($err ?: $body);
                if ($code >= 200 && $code < 300) { $res['ok'] = true; } else { $res['error'] = 'SMS provider error (' . $code . ').'; }
            }
        } else {
            $res['error'] = 'SMS is not configured. Set SMS_DRIVER in the .env file.';
        }
    } catch (Throwable $ex) {
        $res['error'] = 'SMS sending failed.';
        $resp = $ex->getMessage();
    }
    try {
        q('INSERT INTO sms_outbox (mobile, message, driver, status, response) VALUES (?, ?, ?, ?, ?)',
            [$mobile, mb_substr($logAs ?? $message, 0, 300), $driver, $res['ok'] ? ($res['test'] ? 'test' : 'sent') : 'failed', mb_substr($resp ?: $res['error'], 0, 500)]);
    } catch (Throwable $ex) {
    }
    return $res;
}
function otp_hash(string $mobile, string $purpose, string $code): string
{
    return hash_hmac('sha256', $mobile . '|' . $purpose . '|' . $code, app_key());
}
function otp_issue(string $mobile, string $purpose): array
{
    $cool = (int) env('OTP_RESEND_COOLDOWN_SEC', 60);
    $ttl = (int) env('OTP_TTL_MIN', 5);
    $since = val('SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM otp_verifications WHERE mobile = ? AND purpose = ? ORDER BY id DESC LIMIT 1', [$mobile, $purpose]);
    if ($since !== null && (int) $since < $cool) {
        return ['ok' => false, 'msg' => 'Please wait ' . ($cool - (int) $since) . ' seconds before requesting another code.'];
    }
    $n = (int) val('SELECT COUNT(*) FROM otp_verifications WHERE mobile = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$mobile]);
    if ($n >= 5) { return ['ok' => false, 'msg' => 'Too many codes requested for this number. Please try again in an hour.']; }
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    q('UPDATE otp_verifications SET consumed_at = NOW() WHERE mobile = ? AND purpose = ? AND consumed_at IS NULL', [$mobile, $purpose]);
    q('INSERT INTO otp_verifications (mobile, purpose, code_hash, expires_at, ip) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . $ttl . ' MINUTE), ?)',
        [$mobile, $purpose, otp_hash($mobile, $purpose, $code), $_SERVER['REMOTE_ADDR'] ?? '']);
    $r = sms_send($mobile, 'CURA: Your verification code is ' . $code . '. It expires in ' . $ttl . ' minutes. Never share this code.', 'OTP (' . $purpose . ') - code not logged');
    if (!$r['ok']) {
        q('UPDATE otp_verifications SET consumed_at = NOW() WHERE mobile = ? AND purpose = ? AND consumed_at IS NULL', [$mobile, $purpose]);
        return ['ok' => false, 'msg' => 'We could not send the SMS code. ' . $r['error']];
    }
    if ($r['test']) { $_SESSION['test_otp'] = ['mobile' => $mobile, 'code' => $code]; }
    return ['ok' => true, 'msg' => 'A 6-digit code was sent to your mobile number.'];
}
function otp_check(string $mobile, string $purpose, string $code): array
{
    $o = row('SELECT *, (expires_at < NOW()) AS expired FROM otp_verifications WHERE mobile = ? AND purpose = ? AND consumed_at IS NULL ORDER BY id DESC LIMIT 1', [$mobile, $purpose]);
    if (!$o) { return ['ok' => false, 'msg' => 'No active code. Please request a new one.']; }
    if ($o['expired']) { return ['ok' => false, 'msg' => 'This code has expired. Please request a new one.']; }
    if ((int) $o['attempts'] >= (int) env('OTP_MAX_ATTEMPTS', 5)) { return ['ok' => false, 'msg' => 'Too many wrong attempts. Please request a new code.']; }
    q('UPDATE otp_verifications SET attempts = attempts + 1 WHERE id = ?', [$o['id']]);
    if (!preg_match('/^\d{6}$/', $code) || !hash_equals($o['code_hash'], otp_hash($mobile, $purpose, $code))) {
        return ['ok' => false, 'msg' => 'Incorrect code. Please check and try again.'];
    }
    q('UPDATE otp_verifications SET consumed_at = NOW() WHERE id = ?', [$o['id']]);
    unset($_SESSION['test_otp']);
    return ['ok' => true, 'msg' => ''];
}
function otp_cooldown_left(string $mobile, string $purpose): int
{
    $since = val('SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM otp_verifications WHERE mobile = ? AND purpose = ? ORDER BY id DESC LIMIT 1', [$mobile, $purpose]);
    return $since === null ? 0 : max(0, (int) env('OTP_RESEND_COOLDOWN_SEC', 60) - (int) $since);
}

function new_patient_code(int $id): string { return 'P-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT); }
function temp_password(): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < 10; $i++) { $s .= $chars[random_int(0, strlen($chars) - 1)]; }
    return $s . '7';
}
function password_problem(string $pw): ?string
{
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { return 'Password must be at least 8 characters and contain a letter and a number.'; }
    return null;
}

require_once __DIR__ . '/appointments.php';
require_once __DIR__ . '/clinical.php';
require_once __DIR__ . '/layout.php';
