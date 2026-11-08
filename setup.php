<?php
// One-time creation of the first Super Admin. Disabled automatically once a Super Admin exists.
require __DIR__ . '/includes/bootstrap.php';
$ready = true;
try { $has = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'super_admin'"); }
catch (Throwable $ex) { $ready = false; $has = 0; }
$key = (string) env('SETUP_KEY', '');
$err = [];
if ($ready && !$has && is_post()) {
    if (rate_limited('setup:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 10, 900)) { $err[] = 'Too many attempts. Wait 15 minutes.'; }
    elseif ($key === '' || strlen($key) < 8 || !hash_equals($key, p('setup_key'))) { $err[] = 'The setup key is incorrect.'; }
    $first = p('first_name'); $last = p('last_name'); $email = strtolower(p('email')); $mobile = p('mobile') !== '' ? norm_mobile(p('mobile')) : null;
    $pw = (string) ($_POST['password'] ?? '');
    if ($first === '' || $last === '') { $err[] = 'Name is required.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $err[] = 'A valid email is required (it is your login).'; }
    if (p('mobile') !== '' && !$mobile) { $err[] = 'Mobile number is not valid.'; }
    if ($m = password_problem($pw)) { $err[] = $m; }
    if ($pw !== (string) ($_POST['password2'] ?? '')) { $err[] = 'Passwords do not match.'; }
    if (!$err) {
        try {
            q('INSERT INTO users (role_id, first_name, last_name, mobile, email, password_hash, is_active, mobile_verified_at) VALUES ((SELECT id FROM roles WHERE code = "super_admin"), ?, ?, ?, ?, ?, 1, NOW())',
                [$first, $last, $mobile, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            $id = (int) db()->lastInsertId();
            audit('setup_super_admin', 'user', $id, 'First Super Admin created', $id);
            flash('success', 'Super Admin created. You can now log in with your email and password.');
            redirect('login.php');
        } catch (PDOException $ex) { $err[] = 'Could not create the account (email or mobile already used).'; }
    }
}
public_start('First-time setup');
?>
<h2>First-time setup</h2>
<?php if (!$ready): ?>
  <div class="alert a-error">The database tables were not found. Import <b>database/cura.sql</b> in phpMyAdmin first, then reload this page. Need help? Open <a href="<?= url('check.php') ?>">check.php</a>.</div>
<?php elseif ($has): ?>
  <div class="alert a-info">Setup is already complete — a Super Admin exists. This page is now disabled.</div><a class="btn" href="<?= url('login.php') ?>">Go to login</a>
<?php elseif ($key === '' || strlen($key) < 8): ?>
  <div class="alert a-warning">Before creating the Super Admin, open your <b>.env</b> file and set <b>SETUP_KEY=</b> to a secret phrase of at least 8 characters. Reload this page afterwards. (Copy <b>.env.example</b> to <b>.env</b> if you have not yet.)</div>
<?php else: ?>
  <p class="sub">Create the owner account of CURA. There is no default password — you choose it now.</p>
  <?php foreach ($err as $m): ?><div class="alert a-error"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="fg" style="grid-template-columns:1fr">
      <?= input_field('Setup key (from your .env file)', 'setup_key', '', 'password', 'required') ?>
      <?= input_field('First name', 'first_name', $_POST['first_name'] ?? '', 'text', 'required') ?>
      <?= input_field('Last name', 'last_name', $_POST['last_name'] ?? '', 'text', 'required') ?>
      <?= input_field('Email (used to log in)', 'email', $_POST['email'] ?? '', 'email', 'required') ?>
      <?= input_field('Mobile (optional)', 'mobile', $_POST['mobile'] ?? '', 'tel') ?>
      <?= input_field('Password', 'password', '', 'password', 'required minlength="8" autocomplete="new-password"') ?>
      <?= input_field('Confirm password', 'password2', '', 'password', 'required minlength="8" autocomplete="new-password"') ?>
    </div>
    <button class="btn lg mt" style="width:100%;justify-content:center">Create Super Admin</button>
  </form>
<?php endif; public_end();
