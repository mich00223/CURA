<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) { redirect('dashboard.php'); }
$err = '';
if (is_post()) {
    $ident = p('identifier');
    $pw = (string) ($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    if (rate_limited('login:' . $ip, 30, 900)) {
        $err = 'Too many attempts from this device. Please wait 15 minutes and try again.';
    } else {
        $mobile = norm_mobile($ident);
        $sql = 'SELECT u.*, r.code AS role, (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS locked FROM users u JOIN roles r ON r.id = u.role_id WHERE ';
        $u = $mobile ? row($sql . 'u.mobile = ?', [$mobile]) : row($sql . 'u.email = ?', [strtolower($ident)]);
        $hash = $u['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012345';
        $match = password_verify($pw, $hash) && $u;
        if ($u && $u['locked']) {
            $err = 'Too many failed attempts. This account is locked for 15 minutes. You may reset your password using "Forgot password".';
        } elseif ($match) {
            if (!$u['is_active']) {
                if ($u['role'] === 'resident' && !$u['mobile_verified_at']) {
                    $_SESSION['otp_mobile'] = $u['mobile'];
                    flash('warning', 'Please verify your mobile number to activate your account.');
                    redirect('verify.php');
                }
                $err = $u['role'] === 'resident'
                    ? 'Your resident account is pending approval. Please wait for the health center to review it.'
                    : 'This staff account is deactivated. Please contact the Super Admin.';
            } else {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $u['id'];
                $_SESSION['last'] = time();
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                if (!empty($_POST['remember'])) {
                    setcookie(session_name(), session_id(), [
                        'expires' => time() + 30 * 86400,
                        'path' => BASE_PATH !== '' ? BASE_PATH . '/' : '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                        'secure' => !empty($_SERVER['HTTPS']),
                    ]);
                }
                q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$u['id']]);
                audit('login', 'user', $u['id'], 'Login success', (int) $u['id']);
                redirect('dashboard.php');
            }
        } else {
            if ($u) {
                q('UPDATE users SET locked_until = IF(failed_attempts >= 4, NOW() + INTERVAL 15 MINUTE, locked_until), failed_attempts = IF(failed_attempts >= 4, 0, failed_attempts + 1) WHERE id = ?', [$u['id']]);
            }
            audit('login_failed', 'user', $u['id'] ?? null, 'Failed login for "' . mb_substr($ident, 0, 60) . '"', $u['id'] ?? null);
            $err = 'Invalid mobile number / email or password.';
        }
    }
}
public_start('Log in', true);
?>
<div class="auth-card">
<h2>Welcome <em>back</em></h2><p class="sub">Log in to book appointments and view your health records.</p>
<form method="post" autocomplete="on">
  <?= csrf_field() ?>
  <div class="fg" style="grid-template-columns:1fr">
    <?= input_field('Mobile number or email', 'identifier', $_POST['identifier'] ?? '', 'text', 'required autofocus autocomplete="username" placeholder="Mobile number or email"', false, $err) ?>
    <?= input_field('Password', 'password', '', 'password', 'required autocomplete="current-password"') ?>
  </div>
  <div class="auth-options"><label class="check"><input type="checkbox" name="remember" value="1"><span>Remember me for 30 days</span></label><a class="authlink" href="<?= url('forgot.php') ?>">Forgot password?</a></div>
  <button class="btn lg mt" type="submit" style="width:100%;justify-content:center">Log in</button>
</form>
</div>
<div class="authlinks">
  <a class="authlink" href="<?= url('forgot.php') ?>">Forgot password?</a>
  <span class="auth-divider" aria-hidden="true"></span>
  <a class="authlink primary" href="<?= url('register.php') ?>">Create a resident account</a>
</div>
<?php public_end();
