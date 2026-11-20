<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) { redirect('dashboard.php'); }
$err = [];
$v = $_POST;
if (is_post()) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    if (rate_limited('register:' . $ip, 10, 3600)) { $err[] = 'Too many registration attempts from this device. Please try again later.'; }
    $first = p('first_name'); $mid = p('middle_name'); $last = p('last_name'); $suffix = p('suffix');
    $dob = p('birth_date'); $sex = p('sex'); $mobile = norm_mobile(p('mobile')); $email = strtolower(p('email'));
    $addr = p('address'); $purok = p('purok'); $brgy = p('barangay'); $civil = p('civil_status');
    $en = p('emergency_name'); $em = preg_replace('/[^0-9+]/', '', p('emergency_mobile')); $er = p('emergency_relation');
    $pw = (string) ($_POST['password'] ?? ''); $pw2 = (string) ($_POST['password2'] ?? '');
    if ($first === '' || $last === '') { $err[] = 'First name and last name are required.'; }
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) { $err[] = 'Please enter a valid date of birth.'; }
    elseif (age_of($dob) < 18) { $err[] = 'Online accounts are for residents aged 18 and above. Children are registered by a parent or guardian at the health center.'; }
    if (!in_array($sex, ['male', 'female'], true)) { $err[] = 'Please select your sex.'; }
    if (!$mobile) { $err[] = 'Enter a valid Philippine mobile number (e.g. 09171234567).'; }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err[] = 'The email address is not valid.'; }
    if ($addr === '' || $brgy === '') { $err[] = 'Complete address and barangay are required.'; }
    if ($en === '' || strlen($em) < 7 || $er === '') { $err[] = 'Emergency contact name, number and relationship are required.'; }
    if ($civil !== '' && !in_array($civil, ['single', 'married', 'widowed', 'separated', 'live_in'], true)) { $civil = ''; }
    if ($m = password_problem($pw)) { $err[] = $m; }
    if ($pw !== $pw2) { $err[] = 'Passwords do not match.'; }
    if (empty($_POST['consent'])) { $err[] = 'You must read and agree to the Privacy Notice to register.'; }
    if (!$err) {
        $ex = row('SELECT id, mobile_verified_at FROM users WHERE mobile = ?', [$mobile]);
        if ($ex && $ex['mobile_verified_at']) { $err[] = 'This mobile number is already registered. Please log in, or use "Forgot password".'; }
        if ($email !== '' && val('SELECT COUNT(*) FROM users WHERE email = ? AND mobile <> ?', [$email, $mobile])) { $err[] = 'This email address is already used by another account.'; }
    }
    if (!$err) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($ex) { // an earlier, never-verified attempt: clear it so the person can safely retry
                q('DELETE FROM patients WHERE user_id = ?', [$ex['id']]);
                q('DELETE FROM users WHERE id = ? AND mobile_verified_at IS NULL', [$ex['id']]);
            }
            q('INSERT INTO users (role_id, first_name, middle_name, last_name, suffix, mobile, email, password_hash, is_active) VALUES ((SELECT id FROM roles WHERE code = "resident"), ?, ?, ?, ?, ?, ?, ?, 0)',
                [$first, $mid ?: null, $last, $suffix ?: null, $mobile, $email ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int) $pdo->lastInsertId();
            q('INSERT INTO patients (user_id, first_name, middle_name, last_name, suffix, birth_date, sex, mobile, email, address, purok, barangay, civil_status, emergency_name, emergency_mobile, emergency_relation, consent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$uid, $first, $mid ?: null, $last, $suffix ?: null, $dob, $sex, $mobile, $email ?: null, $addr, $purok ?: null, $brgy, $civil ?: null, $en, $em, $er]);
            $pid = (int) $pdo->lastInsertId();
            q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($pid), $pid]);
            $pdo->commit();
            audit('register', 'user', $uid, 'Resident registration started (consent recorded)', $uid);
            $_SESSION['otp_mobile'] = $mobile;
            $r = otp_issue($mobile, 'register');
            flash($r['ok'] ? 'success' : 'error', $r['msg']);
            redirect('verify.php');
        } catch (PDOException $ex2) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('register: ' . $ex2->getMessage());
            $err[] = ($ex2->getCode() === '23000') ? 'That mobile number or email is already in use.' : 'Registration failed. Please try again.';
        }
    }
}
public_start('Create account', true);
?>
<div class="auth-card auth-card-wide">
<h2>Create your resident account</h2><p class="sub">Provide your details once. We will verify your mobile number with a 6-digit code (OTP).</p>
<?php foreach ($err as $m): ?><div class="alert a-error"><?= e($m) ?></div><?php endforeach; ?>
<form method="post" autocomplete="off">
  <?= csrf_field() ?>
  <h3 class="fh">Personal information</h3>
  <div class="fg">
    <?= input_field('First name *', 'first_name', $v['first_name'] ?? '', 'text', 'required maxlength="80"') ?>
    <?= input_field('Middle name', 'middle_name', $v['middle_name'] ?? '', 'text', 'maxlength="80"') ?>
    <?= input_field('Last name *', 'last_name', $v['last_name'] ?? '', 'text', 'required maxlength="80"') ?>
    <?= input_field('Suffix (Jr., Sr., III)', 'suffix', $v['suffix'] ?? '', 'text', 'maxlength="10"') ?>
    <?= input_field('Date of birth *', 'birth_date', $v['birth_date'] ?? '', 'date', 'required max="' . date('Y-m-d') . '"') ?>
    <?= select_field('Sex *', 'sex', ['' => 'Select…', 'male' => 'Male', 'female' => 'Female'], $v['sex'] ?? '', 'required') ?>
    <?= select_field('Civil status', 'civil_status', ['' => 'Prefer not to say', 'single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated', 'live_in' => 'Live-in'], $v['civil_status'] ?? '') ?>
  </div>
  <h3 class="fh">Contact and address</h3>
  <div class="fg">
    <?= input_field('Mobile number * (used for OTP and login)', 'mobile', $v['mobile'] ?? '', 'tel', 'required placeholder="09171234567" inputmode="numeric"') ?>
    <?= input_field('Email (optional)', 'email', $v['email'] ?? '', 'email', 'maxlength="150"') ?>
    <div class="span2"><?= input_field('Complete residential address *', 'address', $v['address'] ?? '', 'text', 'required maxlength="255" placeholder="House no., street"') ?></div>
    <?= input_field('Purok / Sitio', 'purok', $v['purok'] ?? '', 'text', 'maxlength="80"') ?>
    <?= input_field('Barangay *', 'barangay', $v['barangay'] ?? setting('center_barangay', ''), 'text', 'required maxlength="100"') ?>
  </div>
  <h3 class="fh">Emergency contact</h3>
  <div class="fg">
    <?= input_field('Contact name *', 'emergency_name', $v['emergency_name'] ?? '', 'text', 'required maxlength="120"') ?>
    <?= input_field('Contact number *', 'emergency_mobile', $v['emergency_mobile'] ?? '', 'tel', 'required') ?>
    <?= input_field('Relationship *', 'emergency_relation', $v['emergency_relation'] ?? '', 'text', 'required maxlength="60" placeholder="e.g. Spouse, Mother"') ?>
  </div>
  <h3 class="fh">Password</h3>
  <div class="fg">
    <?= input_field('Password *', 'password', '', 'password', 'required minlength="8" autocomplete="new-password"') ?>
    <?= input_field('Confirm password *', 'password2', '', 'password', 'required minlength="8" autocomplete="new-password"') ?>
  </div>
  <p class="hint">At least 8 characters with a letter and a number.</p>
  <label class="check mt"><input type="checkbox" name="consent" value="1" required>
    <span>I have read the <a href="<?= url('privacy.php') ?>" target="_blank">Privacy Notice</a> and I consent to the collection and use of my personal and health information by the health center in accordance with the Data Privacy Act of 2012 (RA 10173).</span></label>
  <button class="btn lg mt">Register and send OTP</button>
</form>
</div>
<div class="authlinks"><span>Already registered? <a href="<?= url('login.php') ?>">Log in</a></span></div>
<?php public_end();
