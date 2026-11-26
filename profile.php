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
        $emergencyMobile = p('emergency_mobile') !== '' ? norm_mobile(p('emergency_mobile')) : null;
        if (p('first_name') === '' || p('last_name') === '') { flash('error', 'Name is required.'); redirect('profile.php'); }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error', 'Email is not valid.'); redirect('profile.php'); }
        if (p('emergency_mobile') !== '' && !$emergencyMobile) { flash('error', 'Enter a valid Philippine mobile number for the emergency contact.'); redirect('profile.php'); }
        try {
            q('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ? WHERE id = ?', [p('first_name'), p('middle_name') ?: null, p('last_name'), $email ?: null, $u['id']]);
            if ($pat) {
                q('UPDATE patients SET first_name = ?, middle_name = ?, last_name = ?, email = ?, address = ?, purok = ?, barangay = ?, civil_status = ?, emergency_name = ?, emergency_mobile = ?, emergency_relation = ?, allergies = ?, medical_conditions = ?, current_medications = ? WHERE id = ?',
                    [p('first_name'), p('middle_name') ?: null, p('last_name'), $email ?: null, p('address'), p('purok') ?: null, p('barangay'), p('civil_status') ?: null, p('emergency_name') ?: null, $emergencyMobile, p('emergency_relation') ?: null, p('allergies') ?: null, p('medical_conditions') ?: null, p('current_medications') ?: null, $pat['id']]);
            }
            audit('profile_updated', 'user', $u['id'], '');
            flash('success', 'Profile updated.');
        } catch (PDOException $ex) { flash('error', 'That email is already used by another account.'); }
        redirect('profile.php');
    }
}
page_start('My Profile');
$v = $pat ?: [];
$profileProgress = 0;
if ($pat) {
    $profileValues = [$v['address'], $v['purok'], $v['barangay'], $v['civil_status'], $v['emergency_name'], $v['emergency_mobile'], $v['emergency_relation'], $v['allergies'], $v['medical_conditions'], $v['current_medications']];
    $profileProgress = (int) round(count(array_filter($profileValues, function ($value) { return trim((string) $value) !== ''; })) / count($profileValues) * 100);
}
?>
<?php if ($u['must_change_password'] || g('pw')): ?><div class="alert a-warning">Please choose a new password below.</div><?php endif; ?>
<?php if ($pat): ?><div class="card profile-completion"><svg viewBox="0 0 40 40" role="img" aria-label="Profile <?= $profileProgress ?> percent complete"><circle class="profile-progress-track" cx="20" cy="20" r="16"></circle><circle class="profile-progress-value" cx="20" cy="20" r="16" style="stroke-dashoffset:<?= 100 - $profileProgress ?>"></circle></svg><div><h2>Complete your profile</h2><p class="muted small"><?= $profileProgress ?>% complete. These extra details are optional and help the health center care for you.</p></div></div><?php endif; ?>
<div class="card"><h2>Change password</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><div class="fg"><?= input_field('Current password', 'current', '', 'password', 'required autocomplete="current-password"') ?><?= input_field('New password', 'new', '', 'password', 'required minlength="8" autocomplete="new-password"') ?><?= input_field('Confirm new password', 'new2', '', 'password', 'required minlength="8" autocomplete="new-password"') ?></div><p class="hint">At least 8 characters with a letter and a number.</p><button class="btn mt">Change password</button></form></div>
<div class="card"><h2>My information</h2><p class="hint">We only collect what we need to serve you. Your information stays private.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
<div class="fg"><?= input_field('First name', 'first_name', $u['first_name'], 'text', 'required') ?><?= input_field('Middle name', 'middle_name', $u['middle_name']) ?><?= input_field('Last name', 'last_name', $u['last_name'], 'text', 'required') ?><?= input_field('Email', 'email', $u['email'], 'email') ?><?= input_field('Mobile number (verified — contact the health center to change)', 'm', $u['mobile'], 'text', 'disabled') ?>
<?php if ($pat): $profilePurokOptions = purok_options(); unset($profilePurokOptions['__other__']); ?><?= select_field('Civil status', 'civil_status', ['' => '—', 'single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated', 'live_in' => 'Live-in'], $v['civil_status']) ?><div class="span2"><?= input_field('Full address', 'address', $v['address'], 'text', 'autocomplete="street-address"') ?></div><?= select_field('Purok / Sitio', 'purok', $profilePurokOptions, $v['purok']) ?><?= input_field('Barangay', 'barangay', $v['barangay'], 'text', 'autocomplete="address-level3"') ?><?= input_field('Emergency contact name', 'emergency_name', $v['emergency_name']) ?><?= input_field('Emergency contact number', 'emergency_mobile', $v['emergency_mobile'], 'tel', 'autocomplete="tel-national" inputmode="tel"') ?><?= input_field('Relationship', 'emergency_relation', $v['emergency_relation']) ?><?= textarea_field('Allergies', 'allergies', $v['allergies'], 2, 'maxlength="2000"') ?><?= textarea_field('Medical conditions', 'medical_conditions', $v['medical_conditions'], 2, 'maxlength="2000"') ?><?= textarea_field('Current medications', 'current_medications', $v['current_medications'], 2, 'maxlength="2000"') ?><?php endif; ?></div>
<?php if ($pat): ?><p class="hint">Date of birth and sex can only be corrected by health center staff. Patient ID: <b><?= e($pat['patient_code']) ?></b></p><?php endif; ?>
<button class="btn mt">Save</button></form></div>
<?php page_end();
