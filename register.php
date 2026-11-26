<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) { redirect('dashboard.php'); }
$err = [];
$fieldErrors = [];
$formError = '';
$v = $_POST;
if (is_post()) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    if (rate_limited('register:' . $ip, 10, 3600)) { $formError = 'Too many registration attempts from this device. Please try again later.'; }
    $name = preg_split('/\s+/u', trim(p('full_name')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $first = array_shift($name) ?? '';
    $last = implode(' ', $name);
    $dob = p('birth_date'); $sex = p('sex'); $mobile = norm_mobile(p('mobile')); $email = strtolower(p('email'));
    $purok = p('purok') === '__other__' ? p('purok_other') : p('purok');
    $pw = (string) ($_POST['password'] ?? '');
    if ($first === '' || $last === '') { $fieldErrors['full_name'] = 'Enter your full name, including your family name.'; }
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) { $fieldErrors['birth_date'] = 'Enter a valid birthdate that is not in the future.'; }
    if (!in_array($sex, ['male', 'female'], true)) { $fieldErrors['sex'] = 'Choose an option to continue.'; }
    if (!$mobile) { $fieldErrors['mobile'] = 'Enter a valid Philippine mobile number.'; }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $fieldErrors['email'] = 'Enter a valid email address.'; }
    if ($purok === '') { $fieldErrors[p('purok') === '__other__' ? 'purok_other' : 'purok'] = 'Choose your purok.'; }
    if ($m = password_problem($pw)) { $fieldErrors['password'] = $m; }
    if (empty($_POST['consent'])) { $fieldErrors['consent'] = 'Please review and accept the privacy notice to register.'; }
    if ($formError !== '') { $err[] = $formError; }
    if ($fieldErrors) { $err = array_merge($err, array_values($fieldErrors)); }
    if (!$err) {
        $ex = row('SELECT id, mobile_verified_at FROM users WHERE mobile = ?', [$mobile]);
        if ($ex && $ex['mobile_verified_at']) { $fieldErrors['mobile'] = 'This mobile number is already registered. Log in or reset your password.'; $err[] = $fieldErrors['mobile']; }
        if ($email !== '' && val('SELECT COUNT(*) FROM users WHERE email = ? AND mobile <> ?', [$email, $mobile])) { $fieldErrors['email'] = 'This email address is already in use.'; $err[] = $fieldErrors['email']; }
    }
    if (!$err) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($ex) { // an earlier, never-verified attempt: clear it so the person can safely retry
                q('DELETE FROM patients WHERE user_id = ?', [$ex['id']]);
                q('DELETE FROM users WHERE id = ? AND mobile_verified_at IS NULL', [$ex['id']]);
            }
            q('INSERT INTO users (role_id, first_name, last_name, mobile, email, password_hash, is_active) VALUES ((SELECT id FROM roles WHERE code = "resident"), ?, ?, ?, ?, ?, 0)',
                [$first, $last, $mobile, $email ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int) $pdo->lastInsertId();
            q('INSERT INTO patients (user_id, first_name, last_name, birth_date, sex, mobile, email, address, purok, barangay, consent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$uid, $first, $last, $dob, $sex, $mobile, $email ?: null, '', $purok, (string) setting('center_barangay', '')]);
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
            if ($ex2->getCode() === '23000') {
                $fieldErrors['mobile'] = 'That mobile number or email is already in use.';
                $err[] = $fieldErrors['mobile'];
            } else {
                $formError = 'Registration failed. Please try again.';
            }
        }
    }
}
public_start('Create account', true);
?>
<div class="auth-card auth-card-wide">
<h2>Create your resident <em>account</em></h2><p class="sub">Provide your details once. We will verify your mobile number with a 6-digit code (OTP).</p>
<?php if ($formError !== ''): ?><div class="alert a-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
<p class="privacy-hint"><?= icon('lock', 15) ?><span>We only collect what we need. Your information stays private.</span></p>
<form method="post" autocomplete="on">
  <?= csrf_field() ?>
  <div class="fg">
    <?= input_field('Full name', 'full_name', $v['full_name'] ?? '', 'text', 'required maxlength="160" autocomplete="name" autofocus', false, $fieldErrors['full_name'] ?? '') ?>
    <?= input_field('Birthdate', 'birth_date', $v['birth_date'] ?? '', 'date', 'required max="' . date('Y-m-d') . '" autocomplete="bday"', false, $fieldErrors['birth_date'] ?? '') ?>
    <?= select_field('Sex', 'sex', ['' => 'Choose', 'male' => 'Male', 'female' => 'Female'], $v['sex'] ?? '', 'required', false, $fieldErrors['sex'] ?? '') ?>
    <?= select_field('Purok', 'purok', purok_options(), $v['purok'] ?? '', 'required', false, $fieldErrors['purok'] ?? '') ?>
    <div data-purok-other<?= (($v['purok'] ?? '') === '__other__') ? '' : ' hidden' ?>><?= input_field('Enter your purok', 'purok_other', $v['purok_other'] ?? '', 'text', 'maxlength="80"', false, $fieldErrors['purok_other'] ?? '') ?></div>
    <?= input_field('Mobile number', 'mobile', $v['mobile'] ?? '', 'tel', 'required autocomplete="tel-national" inputmode="tel"', false, $fieldErrors['mobile'] ?? '') ?>
    <?= input_field('Email', 'email', $v['email'] ?? '', 'email', 'maxlength="150" autocomplete="email"', false, $fieldErrors['email'] ?? '') ?>
    <?= input_field('Password', 'password', '', 'password', 'required minlength="8" autocomplete="new-password"', false, $fieldErrors['password'] ?? '') ?>
  </div>
  <div class="consent-field<?= !empty($fieldErrors['consent']) ? ' has-error' : '' ?>">
    <label class="check mt"><input type="checkbox" name="consent" value="1" required aria-describedby="consent-error" aria-invalid="<?= !empty($fieldErrors['consent']) ? 'true' : 'false' ?>"<?= !empty($v['consent']) ? ' checked' : '' ?>>
      <span>I have read the <a href="<?= url('privacy.php') ?>" target="_blank" rel="noopener">Privacy Notice</a> and consent to the use of my information under the Data Privacy Act of 2012 (RA 10173).</span></label>
    <small class="field-error" id="consent-error" role="alert" aria-live="polite"><?= !empty($fieldErrors['consent']) ? icon('alert-circle', 15) . '<span>' . e($fieldErrors['consent']) . '</span>' : '' ?></small>
  </div>
  <div class="form-submit-sticky"><button class="btn lg" type="submit">Register and send OTP</button></div>
</form>
</div>
<div class="authlinks"><span>Already registered? <a href="<?= url('login.php') ?>">Log in</a></span></div>
<?php public_end();
