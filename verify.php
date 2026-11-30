<?php
require __DIR__ . '/includes/bootstrap.php';
$mobile = $_SESSION['otp_mobile'] ?? '';
if (!$mobile) { redirect('login.php'); }
$u = row('SELECT * FROM users WHERE mobile = ? AND mobile_verified_at IS NULL', [$mobile]);
if (!$u) { unset($_SESSION['otp_mobile']); flash('info', 'Nothing to verify. Please log in.'); redirect('login.php'); }

if (is_post()) {
    if (rate_limited('verify:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 30, 900)) {
        $_SESSION['otp_error'] = 'Too many attempts. Please wait a few minutes.';
    } elseif (p('action') === 'resend') {
        $r = otp_issue($mobile, 'register');
        flash($r['ok'] ? 'success' : 'error', $r['msg']);
    } else {
        $r = otp_check($mobile, 'register', preg_replace('/\D/', '', p('code')));
        if ($r['ok']) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pend = row('SELECT * FROM patients WHERE user_id = ?', [$u['id']]);
                // Existing walk-in record for the same person? Link it instead of creating a duplicate profile.
                $walk = $pend ? row('SELECT id FROM patients WHERE user_id IS NULL AND first_name = ? AND last_name = ? AND birth_date = ? ORDER BY id LIMIT 1', [$pend['first_name'], $pend['last_name'], $pend['birth_date']]) : null;
                if ($walk) {
                    q('UPDATE residents SET patient_id = ? WHERE user_id = ?', [$walk['id'], $u['id']]);
                    q('DELETE FROM patients WHERE id = ?', [$pend['id']]);
                    q('UPDATE patients SET user_id = ?, middle_name = ?, suffix = ?, mobile = ?, email = ?, address = ?, purok = ?, barangay = ?, civil_status = ?, emergency_name = ?, emergency_mobile = ?, emergency_relation = ?, household_id = ?, family_unit_id = ?, household_role = ?, living_situation = ?, relation_to_head = ?, stay_duration = ?, household_head_name = ?, own_family_with_you = ?, own_family_count = ?, place_manager = ?, other_living = ?, consent_at = ? WHERE id = ?',
                        [$u['id'], $pend['middle_name'], $pend['suffix'], $pend['mobile'], $pend['email'], $pend['address'], $pend['purok'], $pend['barangay'], $pend['civil_status'], $pend['emergency_name'], $pend['emergency_mobile'], $pend['emergency_relation'], $pend['household_id'], $pend['family_unit_id'], $pend['household_role'], $pend['living_situation'], $pend['relation_to_head'], $pend['stay_duration'], $pend['household_head_name'], $pend['own_family_with_you'], $pend['own_family_count'], $pend['place_manager'], $pend['other_living'], $pend['consent_at'], $walk['id']]);
                }
                q('UPDATE users SET is_active = 1, mobile_verified_at = NOW() WHERE id = ?', [$u['id']]);
                notify((int) $u['id'], 'Registration successful', 'Welcome to CURA! Your account is ready.', 'dashboard.php');
                notify((int) $u['id'], 'Mobile number verified', 'Your mobile number ' . $mobile . ' has been verified.', 'profile.php');
                $pdo->commit();
                audit('mobile_verified', 'user', $u['id'], $walk ? 'Linked to existing patient record' : 'New patient profile', (int) $u['id']);
                unset($_SESSION['otp_mobile']);
                $_SESSION['registration_success'] = [
                    'user_id' => (int) $u['id'],
                    'patient_id' => (int) ($walk ? $walk['id'] : $pend['id']),
                ];
                redirect('registration_success.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('verify: ' . $ex->getMessage());
                flash('error', 'Could not complete registration. Please try again.');
            }
        } else {
            $_SESSION['otp_error'] = $r['msg'];
        }
    }
    redirect('verify.php');
}
$test = $_SESSION['test_otp'] ?? null;
$otpError = $_SESSION['otp_error'] ?? '';
unset($_SESSION['otp_error']);
public_start('Verify mobile number');
?>
<div class="auth-card">
<h2>Verify your mobile <em>number</em></h2>
<p class="sub">We sent a 6-digit code to <b><?= e(substr($mobile, 0, 4) . '•••••' . substr($mobile, -2)) ?></b>. It expires in <?= (int) env('OTP_TTL_MIN', 5) ?> minutes.</p>
<?php if ($test && $test['mobile'] === $mobile && APP_ENV === 'local' && env('SMS_DRIVER') === 'test'): ?>
  <div class="alert a-warning test"><b>TEST MODE — no SMS was sent.</b><br>Your code is <b><?= e($test['code']) ?></b><br><span class="small">This appears only when APP_ENV=local and SMS_DRIVER=test.</span></div>
<?php endif; ?>
<form method="post" class="otp-form">
  <?= csrf_field() ?><input type="hidden" name="action" value="verify">
  <div class="form-field<?= $otpError !== '' ? ' has-error' : '' ?>">
    <label class="f-label" for="otp-digit-1">6-digit verification code</label>
    <div class="otp-inputs">
      <?php for ($i = 1; $i <= 6; $i++): ?><input class="otp-digit" id="otp-digit-<?= $i ?>" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>" aria-label="Code digit <?= $i ?>" required<?= $i === 1 ? ' autofocus' : '' ?>><?php endfor; ?>
    </div>
    <input type="hidden" name="code" value="" data-form-control>
    <small class="field-error" id="otp-error" role="alert" aria-live="polite"><?= $otpError !== '' ? icon('alert-circle', 15) . '<span>' . e($otpError) . '</span>' : '' ?></small>
  </div>
  <button class="btn lg mt" type="submit" style="width:100%;justify-content:center">Verify</button>
</form>
<form method="post" class="mt center">
  <?= csrf_field() ?><input type="hidden" name="action" value="resend">
  <button class="btn sec sm" type="submit" id="resendBtn">Resend code</button><span class="muted small" id="cooldown" data-left="<?= otp_cooldown_left($mobile, 'register') ?>"></span>
</form>
</div>
<div class="authlinks"><a href="<?= url('login.php') ?>">Back to login</a><a href="<?= url('register.php') ?>">Use a different number</a></div>
<?php public_end();
