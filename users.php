<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('users.manage');
$staffRoles = ['super_admin' => 'Super Admin', 'doctor' => 'Doctor', 'nurse' => 'Nurse / Midwife', 'receptionist' => 'Barangay Health Worker / Receptionist'];
$activeAdmins = function () { return (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'super_admin' AND u.is_active = 1"); };
if (is_post()) {
    $act = p('action'); $id = (int) p('id');
    try {
        if ($act === 'create') {
            $role = p('role'); $mobile = norm_mobile(p('mobile')); $email = strtolower(p('email'));
            $name = preg_split('/\s+/u', trim(p('full_name')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $first = array_shift($name) ?? ''; $last = implode(' ', $name);
            $createErrors = [];
            if ($first === '' || $last === '') { $createErrors['full_name'] = 'Enter the staff member’s full name.'; }
            if (!isset($staffRoles[$role])) { $createErrors['role'] = 'Choose a valid role.'; }
            if (!$mobile) { $createErrors['mobile'] = 'Enter a valid Philippine mobile number.'; }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $createErrors['email'] = 'Enter a valid email address.'; }
            if ($createErrors) {
                $_SESSION['users_create_errors'] = $createErrors;
                $_SESSION['users_create_values'] = $_POST;
                redirect('users.php');
            }
            $tmp = temp_password();
            q('INSERT INTO users (role_id, first_name, middle_name, last_name, mobile, email, password_hash, is_active, mobile_verified_at, must_change_password, created_by) VALUES ((SELECT id FROM roles WHERE code = ?), ?, ?, ?, ?, ?, ?, 1, ?, 1, ?)',
                [$role, $first, null, $last, $mobile, $email, password_hash($tmp, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), $u['id']]);
            $nid = (int) db()->lastInsertId();
            q('INSERT INTO staff_profiles (user_id) VALUES (?)', [$nid]);
            audit('user_created', 'user', $nid, $role . ' account created');
            flash('success', 'Account created. Temporary password (shown once, give it to the staff member): ' . $tmp . ' — they must change it at first login.');
        } elseif ($act === 'edit') {
            $t = row('SELECT u.*, r.code AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
            if (!$t) { throw new RuntimeException('User not found.'); }
            $mobile = p('mobile') !== '' ? norm_mobile(p('mobile')) : null; $email = strtolower(p('email'));
            if (p('mobile') !== '' && !$mobile) { throw new RuntimeException('Mobile number is not valid.'); }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('Email is not valid.'); }
            if (!$mobile && $email === '') { throw new RuntimeException('An email or mobile number is required.'); }
            $role = $t['role'];
            if ($t['role'] !== 'resident') {
                $role = p('role');
                if (!isset($staffRoles[$role])) { throw new RuntimeException('Choose a valid role.'); }
                if ($t['role'] === 'super_admin' && $role !== 'super_admin' && $activeAdmins() <= 1) { throw new RuntimeException('You cannot remove the last active Super Admin.'); }
            }
            q('UPDATE users SET role_id = (SELECT id FROM roles WHERE code = ?), first_name = ?, middle_name = ?, last_name = ?, mobile = ?, email = ? WHERE id = ?', [$role, p('first_name'), p('middle_name') ?: null, p('last_name'), $mobile, $email ?: null, $id]);
            if ($t['role'] !== 'resident') { q('INSERT INTO staff_profiles (user_id, position, license_no, specialization) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE position = ?, license_no = ?, specialization = ?', [$id, p('position') ?: null, p('license_no') ?: null, p('specialization') ?: null, p('position') ?: null, p('license_no') ?: null, p('specialization') ?: null]); }
            audit('user_edited', 'user', $id, 'Role: ' . $t['role'] . ' -> ' . $role);
            flash('success', 'Account updated.');
        } elseif ($act === 'toggle') {
            $t = row('SELECT u.*, r.code AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
            if (!$t) { throw new RuntimeException('User not found.'); }
            if ($t['id'] == $u['id']) { throw new RuntimeException('You cannot deactivate your own account.'); }
            if ($t['is_active'] && $t['role'] === 'super_admin' && $activeAdmins() <= 1) { throw new RuntimeException('You cannot deactivate the last active Super Admin.'); }
            q('UPDATE users SET is_active = 1 - is_active, failed_attempts = 0, locked_until = NULL WHERE id = ?', [$id]);
            audit($t['is_active'] ? 'user_deactivated' : 'user_activated', 'user', $id, '');
            flash('success', $t['is_active'] ? 'Account deactivated. The person can no longer log in; their records are kept.' : 'Account activated.');
        } elseif ($act === 'reset') {
            $t = row('SELECT id FROM users WHERE id = ?', [$id]);
            if (!$t) { throw new RuntimeException('User not found.'); }
            $tmp = temp_password();
            q('UPDATE users SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($tmp, PASSWORD_DEFAULT), $id]);
            audit('password_reset_by_admin', 'user', $id, '');
            flash('success', 'Password reset. Temporary password (shown once): ' . $tmp . ' — the user must change it at next login.');
        }
    } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    catch (PDOException $ex) { error_log('users: ' . $ex->getMessage()); flash('error', $ex->getCode() === '23000' ? 'That mobile number or email is already used by another account.' : 'Could not save.'); }
    redirect('users.php' . (p('back') ? '?' . p('back') : ''));
}
$qs = g('q'); $rf = g('role'); $edit = (int) g('edit');
$w = ['1=1']; $pr = [];
if ($qs !== '') { $l = '%' . $qs . '%'; $w[] = "(CONCAT(u.first_name,' ',u.last_name) LIKE ? OR u.mobile LIKE ? OR u.email LIKE ?)"; array_push($pr, $l, $l, $l); }
if ($rf !== '') { $w[] = 'r.code = ?'; $pr[] = $rf; }
$list = rows('SELECT u.*, r.code AS role, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE ' . implode(' AND ', $w) . ' ORDER BY (r.code = "resident"), u.last_name LIMIT 200', $pr);
$et = $edit ? row('SELECT u.*, r.code AS role, sp.position, sp.license_no, sp.specialization FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id WHERE u.id = ?', [$edit]) : null;
$createValues = $_SESSION['users_create_values'] ?? [];
$createErrors = $_SESSION['users_create_errors'] ?? [];
unset($_SESSION['users_create_values'], $_SESSION['users_create_errors']);
page_start('User Accounts');
if (APP_ENV === 'local'): ?>
<div class="alert a-info">Need other user roles for testing? <a href="<?= url('seed_demo.php') ?>">Create demo Doctor, Nurse, Receptionist, and Resident accounts</a>.</div>
<?php endif; if ($et): ?>
<div class="card"><h2>Edit account — <?= e($et['first_name'] . ' ' . $et['last_name']) ?></h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= $et['id'] ?>">
<div class="fg"><?= input_field('First name', 'first_name', $et['first_name'], 'text', 'required') ?><?= input_field('Middle name', 'middle_name', $et['middle_name']) ?><?= input_field('Last name', 'last_name', $et['last_name'], 'text', 'required') ?><?= input_field('Mobile', 'mobile', $et['mobile'], 'tel') ?><?= input_field('Email', 'email', $et['email'], 'email') ?>
<?php if ($et['role'] !== 'resident'): ?><?= select_field('Role', 'role', $staffRoles, $et['role']) ?><?= input_field('Position', 'position', $et['position']) ?><?= input_field('License no. (doctors/nurses)', 'license_no', $et['license_no']) ?><?= input_field('Specialization', 'specialization', $et['specialization']) ?><?php endif; ?></div>
<?php if ($et['role'] === 'resident'): ?><p class="hint">Resident accounts keep the resident role. Changing a resident's mobile number here skips OTP verification — only do this after confirming identity in person.</p><?php endif; ?>
<div class="actions mt"><button class="btn">Save</button><a class="btn sec" href="<?= url('users.php') ?>">Cancel</a></div></form></div>
<?php endif; ?>
<div class="card"><h2>Create a staff account</h2><p class="muted small">Staff cannot self-register. The system generates a temporary password that the staff member must change at first login.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="fg">
<?= input_field('Full name', 'full_name', $createValues['full_name'] ?? '', 'text', 'required maxlength="160" autocomplete="name"', false, $createErrors['full_name'] ?? '') ?>
<?= select_field('Role', 'role', $staffRoles, $createValues['role'] ?? 'doctor', 'required', false, $createErrors['role'] ?? '') ?>
<?= input_field('Mobile number', 'mobile', $createValues['mobile'] ?? '', 'tel', 'required autocomplete="tel-national" inputmode="tel"', false, $createErrors['mobile'] ?? '') ?>
<?= input_field('Email', 'email', $createValues['email'] ?? '', 'email', 'required autocomplete="email"', false, $createErrors['email'] ?? '') ?>
</div><button class="btn mt">Create account</button></form></div>
<div class="card"><form class="filters" method="get"><?= input_field('Search', 'q', $qs, 'text', 'placeholder="Name, mobile or email"') ?><?= select_field('Role', 'role', ['' => 'All roles'] + $staffRoles + ['resident' => 'Resident'], $rf) ?><button class="btn"><?= icon('search', 16) ?> Filter</button></form>
<div class="tw"><table><thead><tr><th>Name</th><th>Role</th><th>Mobile</th><th>Email</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><b><?= e($r['first_name'] . ' ' . $r['last_name']) ?></b></td><td><?= e($r['role_name']) ?></td><td><?= e($r['mobile'] ?: '—') ?><?= $r['mobile'] && !$r['mobile_verified_at'] ? ' <span class="badge b-warn">unverified</span>' : '' ?></td><td class="small"><?= e($r['email'] ?: '—') ?></td><td><?= $r['is_active'] ? '<span class="badge b-ok">Active</span>' : '<span class="badge b-muted">Inactive</span>' ?></td><td class="small nowrap"><?= e(fmt_dt($r['last_login_at'])) ?></td>
<td><div class="actions"><a class="btn sec sm" href="<?= url('users.php?edit=' . $r['id']) ?>">Edit</a><a class="btn sec sm" href="<?= url('audit.php?user=' . $r['id']) ?>">Activity</a>
<form method="post" data-confirm="Reset this user's password? A new temporary password will be shown once."><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sec sm">Reset password</button></form>
<?php if ((int) $r['id'] !== (int) $u['id']): ?><form method="post" data-confirm="<?= $r['is_active'] ? 'Deactivate this account?' : 'Activate this account?' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn <?= $r['is_active'] ? 'danger' : 'ok' ?> sm"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></div></td></tr>
<?php endforeach; if (!$list) { echo empty_row(7, 'No accounts found.'); } ?></tbody></table></div></div>
<?php page_end();
