<?php
require __DIR__ . '/includes/bootstrap.php';
$mobile = $_SESSION['reset_mobile'] ?? '';
if (!$mobile) { redirect('forgot.php'); }
if (is_post()) {
    $pw = (string) ($_POST['password'] ?? '');
    if (rate_limited('reset:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 20, 900)) { flash('error', 'Too many attempts. Please wait a few minutes.'); }
    elseif ($m = password_problem($pw)) { flash('error', $m); }
    elseif ($pw !== (string) ($_POST['password2'] ?? '')) { flash('error', 'Passwords do not match.'); }
    else {
        $r = otp_check($mobile, 'reset', preg_replace('/\D/', '', p('code')));
        $u = row('SELECT id FROM users WHERE mobile = ? AND is_active = 1', [$mobile]);
        if ($r['ok'] && $u) {
            q('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL, must_change_password = 0 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
            notify((int) $u['id'], 'Password changed', 'Your password was changed using a reset code.', 'profile.php');
            audit('password_reset', 'user', $u['id'], 'Password reset via OTP', (int) $u['id']);
            unset($_SESSION['reset_mobile']);
            flash('success', 'Your password has been changed. Please log in.');
            redirect('login.php');
        }
        flash('error', $r['ok'] ? 'Could not reset the password for this number.' : $r['msg']);
    }
    redirect('reset.php');
}
$test = $_SESSION['test_otp'] ?? null;
public_start('Reset password');
?>
<div class="auth-card">
<h2>Set a new password</h2><p class="sub">Enter the 6-digit code we sent and choose a new password.</p>
<?php if ($test && $test['mobile'] === $mobile && APP_ENV === 'local' && env('SMS_DRIVER') === 'test'): ?>
  <div class="alert a-warning test"><b>TEST MODE — no SMS was sent.</b><br>Your code is <b><?= e($test['code']) ?></b></div>
<?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <div class="fg" style="grid-template-columns:1fr">
    <?= input_field('6-digit code', 'code', '', 'text', 'required inputmode="numeric" maxlength="6" pattern="\d{6}" autofocus') ?>
    <?= input_field('New password', 'password', '', 'password', 'required minlength="8" autocomplete="new-password"') ?>
    <?= input_field('Confirm new password', 'password2', '', 'password', 'required minlength="8" autocomplete="new-password"') ?>
  </div>
  <button class="btn lg mt" style="width:100%;justify-content:center">Change password</button>
</form>
</div>
<div class="authlinks"><a href="<?= url('forgot.php') ?>">Send a new code</a><a href="<?= url('login.php') ?>">Back to login</a></div>
<?php public_end();
