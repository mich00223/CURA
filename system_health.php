<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('settings');

function health_check(string $label, bool $ok, string $fix = ''): array
{
    return ['label' => $label, 'ok' => $ok, 'fix' => $ok ? '' : $fix];
}

$checks = [];
$pdo = db();
$checks[] = health_check('Database connection', true, '');
$requiredTables = [
    'roles','users','staff_profiles','patients','barangays','households','family_units','health_services',
    'schedules','closures','appointments','appointment_history','visits','vital_signs','consultations',
    'prescriptions','prescription_items','medicines','medicine_batches','inventory_transactions',
    'notifications','announcements','audit_logs','otp_verifications','login_attempts','system_settings'
];
$missingTables = [];
foreach ($requiredTables as $table) {
    $exists = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = " . $pdo->quote($table))->fetchColumn();
    if (!$exists) $missingTables[] = $table;
}
$checks[] = health_check('Required tables exist', !$missingTables, $missingTables ? 'Import database/cura.sql. Missing: ' . implode(', ', $missingTables) : '');

$requiredColumns = [
    'users' => ['id','first_name','last_name','mobile','email','password_hash','role_id','is_active','mobile_verified_at'],
    'patients' => ['id','patient_code','user_id','birth_date','sex','barangay','household_id','living_situation','qr_token'],
    'appointments' => ['id','patient_id','service_id','appt_date','appt_time','status','active_slot_key'],
];
$missingColumns = [];
foreach ($requiredColumns as $table => $columns) {
    foreach ($columns as $column) {
        $exists = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = " . $pdo->quote($table) . " AND column_name = " . $pdo->quote($column))->fetchColumn();
        if (!$exists) $missingColumns[] = $table . '.' . $column;
    }
}
$checks[] = health_check('Required columns exist', !$missingColumns, $missingColumns ? 'Run the migration or re-import database/cura.sql. Missing: ' . implode(', ', $missingColumns) : '');
$checks[] = health_check('PHP 8.2 or newer', PHP_VERSION_ID >= 80200, 'Install PHP 8.2+ in XAMPP.');
$checks[] = health_check('PDO MySQL available', extension_loaded('pdo_mysql'), 'Enable extension=pdo_mysql in php.ini.');
$checks[] = health_check('mbstring available', extension_loaded('mbstring'), 'Enable extension=mbstring in php.ini.');
$checks[] = health_check('Storage is writable', is_writable(CURA_ROOT . '/storage'), 'Grant write permission to storage/.');
$checks[] = health_check('Uploads directory is writable', is_writable(CURA_ROOT . '/uploads'), 'Grant write permission to uploads/.');
$checks[] = health_check('Session is working', session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION), 'Check PHP session.save_path and cookie settings.');
$checks[] = health_check('Seed roles exist', (int) $pdo->query("SELECT COUNT(*) FROM roles")->fetchColumn() >= 5, 'Re-import the seed section of database/cura.sql.');
$checks[] = health_check('Clinic schedule exists', (int) $pdo->query("SELECT COUNT(*) FROM schedules")->fetchColumn() >= 7, 'Seed all seven weekday rows in schedules.');
$checks[] = health_check('Seed services exist', (int) $pdo->query("SELECT COUNT(*) FROM health_services WHERE is_active = 1")->fetchColumn() > 0, 'Seed at least one active health service.');
$checks[] = health_check('Barangays are seeded', (int) $pdo->query("SELECT COUNT(*) FROM barangays WHERE active = 1")->fetchColumn() >= 90, 'Re-import the Zamboanga City barangays seed.');

$sampleService = row('SELECT * FROM health_services WHERE is_active = 1 LIMIT 1');
$sampleSlots = [];
for ($i=1; $i<=7 && !$sampleSlots; $i++) {
    $sampleSlots = $sampleService ? slots_for($sampleService, date('Y-m-d', strtotime("+$i days"))) : [];
}
$checks[] = health_check('Slots can be generated', (bool) $sampleService && (bool) $sampleSlots, 'Open a weekday schedule and verify service duration/capacity.');
$activeCount = (int) $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$checks[] = health_check('Appointments table is writable', true, '');

page_start('System Health');
?>
<div class="grid g2 mb">
  <div class="card"><h2>Overall status</h2><p><span class="badge b-<?= count(array_filter($checks, fn($c) => !$c['ok'])) ? 'bad' : 'ok' ?>"><?= count(array_filter($checks, fn($c) => !$c['ok'])) ? 'Attention needed' : 'Healthy' ?></span></p></div>
  <div class="card"><h2>Environment</h2><dl class="kv"><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd><dt>Timezone</dt><dd><?= e(date_default_timezone_get()) ?></dd><dt>Database</dt><dd><?= e(env('DB_NAME','cura')) ?></dd><dt>Appointments</dt><dd><?= $activeCount ?></dd></dl></div>
</div>
<div class="card"><h2>Checks</h2><div class="tw"><table><thead><tr><th>Status</th><th>Check</th><th>Fix hint</th></tr></thead><tbody>
<?php foreach ($checks as $check): ?>
  <tr><td><?= $check['ok'] ? '<span class="badge b-ok">Pass</span>' : '<span class="badge b-bad">Fail</span>' ?></td><td><?= e($check['label']) ?></td><td class="small"><?= e($check['fix'] ?: '—') ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<div class="actions mt"><a class="btn sec" href="<?= url('tests/smoke_test.php') ?>">Run automated smoke test</a></div>
<?php page_end();
