<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('settings');
if (is_post()) {
    if (p('action') === 'save') {
        foreach (['center_name' => 120, 'center_barangay' => 100, 'center_address' => 255, 'center_phone' => 40, 'center_email' => 120, 'emergency_note' => 300] as $k => $max) { set_setting($k, mb_substr(p($k), 0, $max)); }
        set_setting('booking_window_days', (string) max(1, min(180, (int) p('booking_window_days'))));
        set_setting('cancel_hours_before', (string) max(0, min(72, (int) p('cancel_hours_before'))));
        set_setting('session_timeout_min', (string) max(5, min(240, (int) p('session_timeout_min'))));
        set_setting('same_day_cutoff_min', (string) max(0, min(360, (int) p('same_day_cutoff_min'))));
        set_setting('max_active_appointments', (string) max(1, min(20, (int) p('max_active_appointments'))));
        audit('settings_saved', 'settings', null, '');
        flash('success', 'Settings saved.');
        redirect('settings.php');
    }
    if (p('action') === 'backup') {
        // SQL export of all tables (restore by importing the file in phpMyAdmin).
        audit('database_backup', 'system', null, 'SQL export downloaded');
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="cura-backup-' . date('Ymd-His') . '.sql"');
        $pdo = db();
        echo "-- CURA backup " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '', $t) . '`')->fetch(PDO::FETCH_NUM);
            echo 'DROP TABLE IF EXISTS `' . $t . "`;\n" . $create[1] . ";\n\n";
            $st = $pdo->query('SELECT * FROM `' . str_replace('`', '', $t) . '`');
            while ($r = $st->fetch(PDO::FETCH_NUM)) {
                echo 'INSERT INTO `' . $t . '` VALUES (' . implode(',', array_map(function ($x) use ($pdo) { return $x === null ? 'NULL' : $pdo->quote((string) $x); }, $r)) . ");\n";
            }
            echo "\n";
        }
        echo "SET FOREIGN_KEY_CHECKS=1;\n";
        exit;
    }
}
$sms = strtolower((string) env('SMS_DRIVER', 'none'));
page_start('Settings');
?>
<div class="card"><h2>Health center information</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save">
<div class="fg"><?= input_field('Health center name', 'center_name', setting('center_name')) ?><?= input_field('Barangay', 'center_barangay', setting('center_barangay')) ?><div class="span2"><?= input_field('Address', 'center_address', setting('center_address')) ?></div><?= input_field('Contact number', 'center_phone', setting('center_phone')) ?><?= input_field('Contact email', 'center_email', setting('center_email')) ?></div>
<?= textarea_field('Emergency notice (shown on the home page and booking page)', 'emergency_note', setting('emergency_note'), 2) ?>
<h3 class="fh">Appointment and security rules</h3><div class="fg"><?= input_field('Book up to how many days ahead', 'booking_window_days', setting('booking_window_days', 30), 'number', 'min="1" max="180"') ?><?= input_field('Residents may cancel until X hours before', 'cancel_hours_before', setting('cancel_hours_before', 2), 'number', 'min="0" max="72"') ?><?= input_field('Same-day cutoff (minutes)', 'same_day_cutoff_min', setting('same_day_cutoff_min', 30), 'number', 'min="0" max="360"') ?><?= input_field('Maximum active appointments', 'max_active_appointments', setting('max_active_appointments', 3), 'number', 'min="1" max="20"') ?><?= input_field('Auto log-out after X minutes idle', 'session_timeout_min', setting('session_timeout_min', 30), 'number', 'min="5" max="240"') ?></div>
<button class="btn mt">Save settings</button></form></div>
<div class="grid g2"><div class="card"><h2>SMS gateway</h2><dl class="kv"><dt>Driver</dt><dd><b><?= e($sms) ?></b></dd><dt>Environment</dt><dd><?= e(APP_ENV) ?></dd><dt>Status</dt><dd><?php
if ($sms === 'test') { echo APP_ENV === 'local' ? '<span class="badge b-warn">Test mode — no real SMS</span>' : '<span class="badge b-bad">Test mode is blocked in production</span>'; }
elseif ($sms === 'semaphore') { echo env('SEMAPHORE_API_KEY') ? '<span class="badge b-ok">Semaphore key set</span>' : '<span class="badge b-bad">API key missing</span>'; }
elseif ($sms === 'twilio') { echo (env('TWILIO_ACCOUNT_SID') && env('TWILIO_AUTH_TOKEN') && env('TWILIO_FROM')) ? '<span class="badge b-ok">Twilio credentials set</span>' : '<span class="badge b-bad">Credentials missing</span>'; }
else { echo '<span class="badge b-bad">Not configured</span>'; } ?></dd></dl><p class="hint">SMS credentials live in the server-side <b>.env</b> file only — they are never shown or stored in the database.</p></div>
<div class="card"><h2>Database backup</h2><p class="muted">Download a full SQL backup. To restore, import the file in phpMyAdmin. The file contains personal and medical data — store it securely.</p><form method="post" data-confirm="Download a full database backup?"><?= csrf_field() ?><input type="hidden" name="action" value="backup"><button class="btn sec">Download SQL backup</button></form></div></div>
<div class="card"><h2>Recent SMS log</h2><p class="hint">OTP codes are never stored in this log.</p><div class="tw"><table><thead><tr><th>When</th><th>Number</th><th>Message</th><th>Status</th></tr></thead><tbody>
<?php foreach (rows('SELECT * FROM sms_outbox ORDER BY id DESC LIMIT 15') as $s): ?><tr><td class="nowrap small"><?= e(fmt_dt($s['created_at'])) ?></td><td><?= e(substr($s['mobile'], 0, 4) . '•••••' . substr($s['mobile'], -2)) ?></td><td class="small"><?= e($s['message']) ?></td><td><span class="badge b-<?= $s['status'] === 'sent' ? 'ok' : ($s['status'] === 'test' ? 'warn' : 'bad') ?>"><?= e($s['status']) ?></span></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php page_end();
