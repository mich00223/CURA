<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$pat = $u['role'] === 'resident' ? patient_for_user((int) $u['id']) : null;
if (is_post()) {
    if (p('action') === 'password') {
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify((string) ($_POST['current'] ?? ''), $u['password_hash'])) { flash('error', 'Your current password is incorrect.'); }
        elseif ($m = password_problem($new)) { flash('error', $m); }
        elseif ($new !== (string) ($_POST['new2'] ?? '')) { flash('error', 'New passwords do not match.'); }
        elseif (password_verify($new, $u['password_hash'])) { flash('error', 'Choose a password different from the current one.'); }
        else {
            q('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            audit('password_changed', 'user', $u['id'], '');
            flash('success', 'Password changed.');
            redirect('dashboard.php');
        }
        redirect('profile.php?pw=1');
    }
    if (p('action') === 'profile') {
        $email = strtolower(p('email'));
        if (p('first_name') === '' || p('last_name') === '') { flash('error', 'Name is required.'); redirect('profile.php'); }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error', 'Email is not valid.'); redirect('profile.php'); }
        try {
            q('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ? WHERE id = ?', [p('first_name'), p('middle_name') ?: null, p('last_name'), $email ?: null, $u['id']]);
            if ($pat) {
                q('UPDATE patients SET first_name = ?, middle_name = ?, last_name = ?, email = ?, address = ?, purok = ?, barangay = ?, civil_status = ?, emergency_name = ?, emergency_mobile = ?, emergency_relation = ? WHERE id = ?',
                    [p('first_name'), p('middle_name') ?: null, p('last_name'), $email ?: null, p('address'), p('purok') ?: null, p('barangay'), p('civil_status') ?: null, p('emergency_name') ?: null, p('emergency_mobile') ?: null, p('emergency_relation') ?: null, $pat['id']]);
            }
            audit('profile_updated', 'user', $u['id'], '');
            flash('success', 'Profile updated.');
        } catch (PDOException $ex) { flash('error', 'That email is already used by another account.'); }
        redirect('profile.php');
    }
}
page_start('My Profile');
$v = $pat ?: [];
?>
<?php if ($u['must_change_password'] || g('pw')): ?><div class="alert a-warning">Please choose a new password below.</div><?php endif; ?>
<div class="card"><h2>Change password</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><div class="fg"><?= input_field('Current password', 'current', '', 'password', 'required autocomplete="current-password"') ?><?= input_field('New password', 'new', '', 'password', 'required minlength="8" autocomplete="new-password"') ?><?= input_field('Confirm new password', 'new2', '', 'password', 'required minlength="8" autocomplete="new-password"') ?></div><p class="hint">At least 8 characters with a letter and a number.</p><button class="btn mt">Change password</button></form></div>
<div class="card"><h2>My information</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
<div class="fg"><?= input_field('First name', 'first_name', $u['first_name'], 'text', 'required') ?><?= input_field('Middle name', 'middle_name', $u['middle_name']) ?><?= input_field('Last name', 'last_name', $u['last_name'], 'text', 'required') ?><?= input_field('Email', 'email', $u['email'], 'email') ?><?= input_field('Mobile number (verified — contact the health center to change)', 'm', $u['mobile'], 'text', 'disabled') ?>
<?php if ($pat): ?><?= select_field('Civil status', 'civil_status', ['' => '—', 'single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated', 'live_in' => 'Live-in'], $v['civil_status']) ?><div class="span2"><?= input_field('Address', 'address', $v['address'], 'text', 'required') ?></div><?= input_field('Purok / Sitio', 'purok', $v['purok']) ?><?= input_field('Barangay', 'barangay', $v['barangay'], 'text', 'required') ?><?= input_field('Emergency contact name', 'emergency_name', $v['emergency_name']) ?><?= input_field('Emergency contact number', 'emergency_mobile', $v['emergency_mobile']) ?><?= input_field('Relationship', 'emergency_relation', $v['emergency_relation']) ?><?php endif; ?></div>
<?php if ($pat): ?><p class="hint">Date of birth and sex can only be corrected by health center staff. Patient ID: <b><?= e($pat['patient_code']) ?></b></p><?php endif; ?>
<button class="btn mt">Save</button></form></div>
<?php page_end();
