<?php
require __DIR__ . '/includes/bootstrap.php';
$mobile = $_SESSION['otp_mobile'] ?? '';
if (!$mobile) { redirect('login.php'); }
$u = row('SELECT * FROM users WHERE mobile = ? AND mobile_verified_at IS NULL', [$mobile]);
if (!$u) { unset($_SESSION['otp_mobile']); flash('info', 'Nothing to verify. Please log in.'); redirect('login.php'); }

if (is_post()) {
    if (rate_limited('verify:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 30, 900)) {
        flash('error', 'Too many attempts. Please wait a few minutes.');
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
                    q('DELETE FROM patients WHERE id = ?', [$pend['id']]);
                    q('UPDATE patients SET user_id = ?, middle_name = ?, suffix = ?, mobile = ?, email = ?, address = ?, purok = ?, barangay = ?, civil_status = ?, emergency_name = ?, emergency_mobile = ?, emergency_relation = ?, consent_at = ? WHERE id = ?',
                        [$u['id'], $pend['middle_name'], $pend['suffix'], $pend['mobile'], $pend['email'], $pend['address'], $pend['purok'], $pend['barangay'], $pend['civil_status'], $pend['emergency_name'], $pend['emergency_mobile'], $pend['emergency_relation'], $pend['consent_at'], $walk['id']]);
                }
                q('UPDATE users SET is_active = 1, mobile_verified_at = NOW() WHERE id = ?', [$u['id']]);
                notify((int) $u['id'], 'Registration successful', 'Welcome to CURA! Your account is ready.', 'dashboard.php');
                notify((int) $u['id'], 'Mobile number verified', 'Your mobile number ' . $mobile . ' has been verified.', 'profile.php');
                $pdo->commit();
                audit('mobile_verified', 'user', $u['id'], $walk ? 'Linked to existing patient record' : 'New patient profile', (int) $u['id']);
                unset($_SESSION['otp_mobile']);
                flash('success', 'Your mobile number is verified. You can now log in.');
                redirect('login.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('verify: ' . $ex->getMessage());
                flash('error', 'Could not complete registration. Please try again.');
            }
        } else {
            flash('error', $r['msg']);
        }
    }
    redirect('verify.php');
}
$test = $_SESSION['test_otp'] ?? null;
public_start('Verify mobile number');
?>
<div class="auth-card">
<h2>Verify your mobile number</h2>
<p class="sub">We sent a 6-digit code to <b><?= e(substr($mobile, 0, 4) . '•••••' . substr($mobile, -2)) ?></b>. It expires in <?= (int) env('OTP_TTL_MIN', 5) ?> minutes.</p>
<?php if ($test && $test['mobile'] === $mobile && APP_ENV === 'local' && env('SMS_DRIVER') === 'test'): ?>
  <div class="alert a-warning test"><b>TEST MODE — no SMS was sent.</b><br>Your code is <b><?= e($test['code']) ?></b><br><span class="small">This appears only when APP_ENV=local and SMS_DRIVER=test.</span></div>
<?php endif; ?>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="verify">
  <?= input_field('Enter 6-digit code', 'code', '', 'text', 'required inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="one-time-code" autofocus style="font-size:22px;letter-spacing:6px;text-align:center"') ?>
  <button class="btn lg mt" style="width:100%;justify-content:center">Verify</button>
</form>
<form method="post" class="mt center">
  <?= csrf_field() ?><input type="hidden" name="action" value="resend">
  <button class="btn sec sm" id="resendBtn">Resend code</button><span class="muted small" id="cooldown" data-left="<?= otp_cooldown_left($mobile, 'register') ?>"></span>
</form>
</div>
<div class="authlinks"><a href="<?= url('login.php') ?>">Back to login</a><a href="<?= url('register.php') ?>">Use a different number</a></div>
<?php public_end();
