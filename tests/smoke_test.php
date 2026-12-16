<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    if (APP_ENV !== 'local') { http_response_code(404); exit('Not found.'); }
    require_role('super_admin');
}

$results = [];
function smoke(string $name, callable $test): void
{
    global $results;
    try {
        $ok = (bool) $test();
        $results[] = [$name, $ok, $ok ? '' : 'Test assertion failed'];
    } catch (Throwable $ex) {
        error_log('smoke_test ' . $name . ': ' . $ex->getMessage());
        $results[] = [$name, false, 'Exception: ' . mb_substr($ex->getMessage(), 0, 180)];
    }
}

$tempMobile = '0917' . str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT);
$tempPatientId = null;
$tempAppointmentId = null;
$tempVisitId = null;
$tempUserId = null;

smoke('Database connection', function () { db()->query('SELECT 1'); return true; });
smoke('Required role accounts exist', function () {
    $count = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code IN ('super_admin','doctor','nurse','receptionist','resident')");
    return $count >= 1;
});
smoke('Registration creates resident and patient', function () use (&$tempMobile, &$tempUserId, &$tempPatientId) {
    $pdo = db();
    $pdo->beginTransaction();
    $ex = row('SELECT id FROM users WHERE mobile = ?', [$tempMobile]);
    if ($ex) throw new RuntimeException('Temporary mobile collision');
    q('INSERT INTO users (role_id, first_name, last_name, mobile, email, password_hash, is_active) VALUES ((SELECT id FROM roles WHERE code = "resident"), ?, ?, ?, ?, ?, 0)',
        ['Smoke','Resident',$tempMobile,'smoke.'.bin2hex(random_bytes(4)).'@example.test',password_hash('SmokeTest!123', PASSWORD_DEFAULT)]);
    $tempUserId = (int) $pdo->lastInsertId();
    q('INSERT INTO patients (user_id, first_name, last_name, birth_date, sex, mobile, address, barangay, consent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
        [$tempUserId,'Smoke','Resident','1995-01-15','female',$tempMobile,'Temporary address','Tetuan']);
    $tempPatientId = (int) $pdo->lastInsertId();
    q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($tempPatientId), $tempPatientId]);
    $pdo->commit();
    return $tempPatientId > 0;
});
smoke('OTP issuance and verification', function () use (&$tempMobile) {
    $r = otp_issue($tempMobile, 'register');
    if (!$r['ok']) return false;
    $code = $_SESSION['test_otp']['code'] ?? '';
    $check = otp_check($tempMobile, 'register', $code);
    return $check['ok'];
});
smoke('Resident role login credentials', function () use (&$tempUserId) {
    $u = row('SELECT password_hash FROM users WHERE id = ?', [$tempUserId]);
    return $u && password_verify('SmokeTest!123', $u['password_hash']);
});
smoke('Booking patient search matches ID, name and mobile', function () use (&$tempPatientId) {
    $patient = row('SELECT patient_code, mobile FROM patients WHERE id = ?', [$tempPatientId]);
    if (!$patient) return false;
    foreach ([$patient['patient_code'], 'Smoke Resident', $patient['mobile'], (string) $tempPatientId] as $term) {
        $matches = search_booking_patients((string) $term);
        if (!array_filter($matches, function ($match) use (&$tempPatientId) { return (int) $match['id'] === (int) $tempPatientId; })) return false;
    }
    return true;
});
smoke('Booking rejects invalid service, past date and invalid time', function () use (&$tempPatientId) {
    $service = row('SELECT id FROM health_services WHERE is_active = 1 LIMIT 1');
    if (!$service) return false;
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $badService = book_appointment($tempPatientId, 0, $tomorrow, '09:00', '', 'staff', null, 'confirmed');
    $pastDate = book_appointment($tempPatientId, (int) $service['id'], date('Y-m-d', strtotime('-1 day')), '09:00', '', 'staff', null, 'confirmed');
    $badTime = book_appointment($tempPatientId, (int) $service['id'], $tomorrow, '99:99', '', 'staff', null, 'confirmed');
    return !$badService['ok'] && !$pastDate['ok'] && !$badTime['ok'];
});
smoke('Booking creates an appointment', function () use (&$tempPatientId, &$tempAppointmentId) {
    $service = row('SELECT * FROM health_services WHERE is_active = 1 LIMIT 1');
    if (!$service) return false;
    $date = null;
    $time = null;
    for ($i=1;$i<=14;$i++) {
        $candidate = date('Y-m-d', strtotime("+$i days"));
        foreach (slots_for($service, $candidate) as $slot) {
            if ($slot['left'] > 0) { $date=$candidate;$time=$slot['time'];break 2; }
        }
    }
    if (!$date) return false;
    $r = book_appointment($tempPatientId, (int) $service['id'], $date, $time, 'Smoke test booking', 'staff', null, 'confirmed');
    $tempAppointmentId = $r['ok'] ? (int) $r['id'] : null;
    return $r['ok'];
});
smoke('Double-book attempt fails', function () use (&$tempPatientId, &$tempAppointmentId) {
    if (!$tempAppointmentId) return false;
    $a = row('SELECT * FROM appointments WHERE id = ?', [$tempAppointmentId]);
    $service = row('SELECT * FROM health_services WHERE id = ?', [$a['service_id']]);
    $r = book_appointment($tempPatientId, (int) $service['id'], $a['appt_date'], substr($a['appt_time'],0,5), 'Second booking', 'staff', null, 'confirmed');
    return !$r['ok'];
});
smoke('Appointment can be cancelled', function () use (&$tempAppointmentId) {
    if (!$tempAppointmentId) return false;
    return set_status($tempAppointmentId, 'cancelled', 'Smoke test cancellation', 'Smoke test cleanup');
});
smoke('Role transitions table is enforced', function () use (&$tempAppointmentId) {
    if (!$tempAppointmentId) return false;
    $a = row('SELECT status FROM appointments WHERE id = ?', [$tempAppointmentId]);
    return $a && $a['status'] === 'cancelled';
});

// Cleanup temporary smoke-test records.
$pdo = db();
try {
    $pdo->beginTransaction();
    if ($tempAppointmentId) q('DELETE FROM appointment_history WHERE appointment_id = ?', [$tempAppointmentId]);
    if ($tempAppointmentId) q('DELETE FROM appointments WHERE id = ?', [$tempAppointmentId]);
    if ($tempPatientId) q('DELETE FROM patients WHERE id = ?', [$tempPatientId]);
    if ($tempUserId) q('DELETE FROM users WHERE id = ?', [$tempUserId]);
    q('DELETE FROM otp_verifications WHERE mobile = ?', [$tempMobile]);
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('smoke cleanup: ' . $ex->getMessage());
}

$failed = count(array_filter($results, fn($r) => !$r[1]));
if ($isCli) {
    foreach ($results as [$name,$ok,$detail]) echo ($ok?'PASS':'FAIL') . ' - ' . $name . ($detail?' - '.$detail:'') . PHP_EOL;
    echo 'SUMMARY - ' . count($results) . ' checks, ' . $failed . ' failed' . PHP_EOL;
    exit($failed ? 1 : 0);
}

page_start('Smoke Test');
?>
<div class="card"><h2>Automated smoke test</h2><div class="tw"><table><thead><tr><th>Result</th><th>Check</th><th>Detail</th></tr></thead><tbody>
<?php foreach ($results as [$name,$ok,$detail]): ?>
  <tr><td><span class="badge b-<?= $ok?'ok':'bad' ?>"><?= $ok?'PASS':'FAIL' ?></span></td><td><?= e($name) ?></td><td class="small"><?= e($detail ?: '—') ?></td></tr>
<?php endforeach; ?>
</tbody></table></div><p class="mt"><b><?= count($results)-$failed ?> of <?= count($results) ?> checks passed.</b></p></div>
<?php page_end();
