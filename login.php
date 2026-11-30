<?php
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/authentication.php';
if (user()) {
    redirect('dashboard.php');
}

$error = '';
$resendVerification = false;
if (is_post()) {
    $identifier = isset($_POST['identifier']) && is_scalar($_POST['identifier']) ? trim((string) $_POST['identifier']) : '';
    $password = isset($_POST['password']) && is_scalar($_POST['password']) ? (string) $_POST['password'] : '';
    if (rate_limited('login:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 30, 900)) {
        $error = 'Too many attempts from this device. Please wait 15 minutes and try again.';
    } else {
        $result = authenticate_credentials($identifier, $password);
        $account = $result['user'];
        switch ($result['status']) {
            case 'not_found':
                $error = 'No account was found. Check your email or mobile number, or create an account.';
                audit('login_failed', 'user', null, 'Login identifier not found');
                break;
            case 'locked':
                $error = 'This account is temporarily locked after too many failed attempts. Please wait 15 minutes or reset your password.';
                break;
            case 'wrong_password':
                q('UPDATE users SET locked_until = IF(failed_attempts >= 4, NOW() + INTERVAL 15 MINUTE, locked_until), failed_attempts = IF(failed_attempts >= 4, 0, failed_attempts + 1) WHERE id = ?', [$account['id']]);
                audit('login_failed', 'user', $account['id'], 'Incorrect password', (int) $account['id']);
                $error = 'That password does not match this account. Please try again.';
                break;
            case 'unverified':
                $_SESSION['otp_mobile'] = $account['mobile'];
                $resendVerification = true;
                $error = 'Please verify your mobile number before signing in.';
                break;
            case 'pending':
                $error = $account['role'] === 'resident'
                    ? 'Your account is pending approval. Please contact the health center if you need help.'
                    : 'This staff account is deactivated. Please contact the Super Admin.';
                break;
            case 'authenticated':
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $account['id'];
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
                q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$account['id']]);
                audit('login', 'user', $account['id'], 'Login success', (int) $account['id']);
                redirect('dashboard.php');
            default:
                throw new LogicException('Unexpected authentication result.');
        }
    }
}

public_start('Log in', true);
?>
<div class="auth-card">
  <h2>Welcome back</h2>
  <p class="sub">Please enter your details.</p>
  <?php if ($error !== ''): ?><div class="alert a-error login-error" role="alert"><?= icon('alert-circle', 17) ?><span><?= e($error) ?></span></div><?php endif; ?>
  <form method="post" autocomplete="on" id="loginForm">
    <?= csrf_field() ?>
    <div class="fg login-fields">
      <?= input_field('Email or mobile number', 'identifier', $_POST['identifier'] ?? '', 'text', 'required autofocus autocomplete="username" placeholder="Email or mobile number"') ?>
      <?= input_field('Password', 'password', '', 'password', 'required autocomplete="current-password"') ?>
    </div>
    <div class="auth-options">
      <label class="check"><input type="checkbox" name="remember" value="1"><span>Remember me for 30 days</span></label>
      <a class="authlink" href="<?= url('forgot.php') ?>">Forgot password?</a>
    </div>
    <button class="btn lg login-submit" type="submit"><span>Sign in</span></button>
  </form>
  <?php if ($resendVerification): ?>
    <form method="post" action="<?= e(url('verify.php')) ?>" class="resend-verification">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="resend">
      <button class="btn sec" type="submit">Resend code</button>
    </form>
  <?php endif; ?>
</div>
<div class="authlinks">
  <a class="authlink primary" href="<?= url('register.php') ?>">Don’t have an account? Create one</a>
</div>
<?php public_end();
