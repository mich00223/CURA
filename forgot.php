<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) { redirect('dashboard.php'); }
$mobileError = '';
if (is_post()) {
    $mobile = norm_mobile(p('mobile'));
    if (rate_limited('forgot:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 10, 3600)) {
        $mobileError = 'Too many requests. Please try again later.';
    } elseif (!$mobile) {
        $mobileError = 'Enter a valid Philippine mobile number.';
    } else {
        $u = row('SELECT id FROM users WHERE mobile = ? AND is_active = 1 AND mobile_verified_at IS NOT NULL', [$mobile]);
        if ($u) {
            $r = otp_issue($mobile, 'reset');
            if (!$r['ok']) { flash('error', $r['msg']); redirect('forgot.php'); }
            audit('password_reset_requested', 'user', $u['id'], '', (int) $u['id']);
        }
        $_SESSION['reset_mobile'] = $mobile;   // same response whether or not the number exists
        flash('info', 'If this number is registered, a 6-digit code has been sent.');
        redirect('reset.php');
    }
    if ($mobileError === '') { redirect('forgot.php'); }
}
public_start('Forgot password');
?>
<div class="auth-card">
<h2>Forgot your <em>password?</em></h2><p class="sub">Enter your registered mobile number. We will text you a code to set a new password.</p>
<form method="post"><?= csrf_field() ?>
  <?= input_field('Mobile number', 'mobile', $_POST['mobile'] ?? '', 'tel', 'required autocomplete="tel-national" inputmode="tel" autofocus', false, $mobileError) ?>
  <button class="btn lg mt" type="submit" style="width:100%;justify-content:center">Send code</button>
</form>
<p class="hint mt">Staff accounts without a mobile number: please ask the Super Admin to reset your password.</p>
</div>
<div class="authlinks"><a href="<?= url('login.php') ?>">Back to login</a></div>
<?php public_end();
