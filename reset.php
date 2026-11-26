<?php
require __DIR__ . '/includes/bootstrap.php';
$mobile = $_SESSION['reset_mobile'] ?? '';
if (!$mobile) { redirect('forgot.php'); }
if (is_post()) {
    $pw = (string) ($_POST['password'] ?? '');
    if (rate_limited('reset:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 20, 900)) { $_SESSION['reset_errors'] = ['code' => 'Too many attempts. Please wait a few minutes.']; }
    elseif ($m = password_problem($pw)) { $_SESSION['reset_errors'] = ['password' => $m]; }
    else {
        $r = otp_check($mobile, 'reset', preg_replace('/\D/', '', p('code')));
        $u = row('SELECT id FROM users WHERE mobile = ? AND is_active = 1', [$mobile]);
        if ($pw !== (string) ($_POST['password2'] ?? '')) {
            $_SESSION['reset_errors'] = ['password2' => 'Passwords do not match.'];
        } elseif ($r['ok'] && $u) {
            q('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL, must_change_password = 0 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
            notify((int) $u['id'], 'Password changed', 'Your password was changed using a reset code.', 'profile.php');
            audit('password_reset', 'user', $u['id'], 'Password reset via OTP', (int) $u['id']);
            unset($_SESSION['reset_mobile']);
            flash('success', 'Your password has been changed. Please log in.');
            redirect('login.php');
        }
        else { $_SESSION['reset_errors'] = ['code' => $r['ok'] ? 'Could not reset the password for this number.' : $r['msg']]; }
    }
    redirect('reset.php');
}
$test = $_SESSION['test_otp'] ?? null;
$resetErrors = $_SESSION['reset_errors'] ?? [];
unset($_SESSION['reset_errors']);
public_start('Reset password');
?>
<div class="auth-card">
<h2>Set a new <em>password</em></h2><p class="sub">Enter the 6-digit code we sent and choose a new password.</p>
<?php if ($test && $test['mobile'] === $mobile && APP_ENV === 'local' && env('SMS_DRIVER') === 'test'): ?>
  <div class="alert a-warning test"><b>TEST MODE — no SMS was sent.</b><br>Your code is <b><?= e($test['code']) ?></b></div>
<?php endif; ?>
<form method="post" class="otp-form"><?= csrf_field() ?>
  <div class="fg" style="grid-template-columns:1fr">
    <label class="f form-field<?= !empty($resetErrors['code']) ? ' has-error' : '' ?>"><span class="f-label">Verification code</span><span class="field-control"><span class="otp-inputs" data-otp-inputs><?php for ($i = 0; $i < 6; $i++): ?><input class="otp-digit" type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>" aria-label="Code digit <?= $i + 1 ?>" required<?= $i === 0 ? ' autofocus' : '' ?>><?php endfor; ?></span><input type="hidden" name="code" value="<?= e($_POST['code'] ?? '') ?>" data-form-control></span><small class="field-error" id="reset-code-error" role="alert" aria-live="polite"><?= !empty($resetErrors['code']) ? icon('alert-circle', 15) . '<span>' . e($resetErrors['code']) . '</span>' : '' ?></small></label>
    <?= input_field('New password', 'password', '', 'password', 'required minlength="8" autocomplete="new-password"', false, $resetErrors['password'] ?? '') ?>
    <?= input_field('Confirm new password', 'password2', '', 'password', 'required minlength="8" autocomplete="new-password"', false, $resetErrors['password2'] ?? '') ?>
  </div>
  <button class="btn lg mt" type="submit" style="width:100%;justify-content:center">Change password</button>
</form>
</div>
<div class="authlinks"><a href="<?= url('forgot.php') ?>">Send a new code</a><a href="<?= url('login.php') ?>">Back to login</a></div>
<?php public_end();
