<?php
// LOCAL TESTING ONLY. Creates demo accounts with random passwords (shown once). Disabled unless APP_ENV=local.
// Delete this file before putting CURA on a real server.
require __DIR__ . '/includes/bootstrap.php';
if (APP_ENV !== 'local') { http_response_code(404); exit('Not found.'); }
$u = require_role('super_admin');
$made = [];
if (is_post()) {
    $demo = [
        ['doctor', 'Demo', 'Doctor', '09170000001', 'demo.doctor@example.test'],
        ['nurse', 'Demo', 'Nurse', '09170000002', 'demo.nurse@example.test'],
        ['receptionist', 'Demo', 'Receptionist', '09170000003', 'demo.staff@example.test'],
        ['resident', 'Demo', 'Resident', '09170000004', null],
    ];
    foreach ($demo as $d) {
        if (val('SELECT id FROM users WHERE mobile = ?', [$d[3]])) { $made[] = [$d[0], $d[3], '(already exists — use Reset password in User Accounts)']; continue; }
        $pw = temp_password();
        q('INSERT INTO users (role_id, first_name, last_name, mobile, email, password_hash, is_active, mobile_verified_at, created_by) VALUES ((SELECT id FROM roles WHERE code = ?), ?, ?, ?, ?, ?, 1, NOW(), ?)', [$d[0], $d[1], $d[2], $d[3], $d[4], password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        $uid = (int) db()->lastInsertId();
        if ($d[0] === 'resident') {
            q("INSERT INTO patients (user_id, first_name, last_name, birth_date, sex, mobile, address, purok, barangay, emergency_name, emergency_mobile, emergency_relation, consent_at) VALUES (?, 'Demo', 'Resident', '1990-05-15', 'female', ?, '123 Sample Street', 'Purok 1', 'Demo Barangay', 'Demo Contact', '09170000009', 'Sibling', NOW())", [$uid, $d[3]]);
            $pid = (int) db()->lastInsertId();
            q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($pid), $pid]);
        } else {
            q('INSERT INTO staff_profiles (user_id, position) VALUES (?, ?)', [$uid, 'Demo ' . $d[0]]);
        }
        $made[] = [$d[0], $d[3] . ($d[4] ? ' / ' . $d[4] : ''), $pw];
    }
    audit('seed_demo', 'system', null, 'Demo accounts created (local testing)');
}
page_start('Demo accounts (local testing)');
?>
<div class="alert a-warning">For local testing only. Passwords are random and shown <b>once</b>. Remove demo accounts (Deactivate) and delete seed_demo.php before real use.</div>
<?php if ($made): ?><div class="card"><h2>Created — copy these now</h2><div class="tw"><table><thead><tr><th>Role</th><th>Login</th><th>Temporary password</th></tr></thead><tbody><?php foreach ($made as $m) { echo '<tr><td>' . e($m[0]) . '</td><td>' . e($m[1]) . '</td><td><code>' . e($m[2]) . '</code></td></tr>'; } ?></tbody></table></div></div><?php endif; ?>
<div class="card"><form method="post"><?= csrf_field() ?><button class="btn">Create demo doctor, nurse, receptionist and resident</button></form></div>
<?php page_end();
