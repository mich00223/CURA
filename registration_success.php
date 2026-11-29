<?php
require __DIR__ . '/includes/bootstrap.php';
$success = $_SESSION['registration_success'] ?? null;
if (!$success) { redirect('login.php'); }
$u = row('SELECT u.*, r.code AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [(int) $success['user_id']]);
$pat = row('SELECT * FROM patients WHERE id = ? AND user_id = ?', [(int) $success['patient_id'], (int) $success['user_id']]);
if (!$u || !$pat) { unset($_SESSION['registration_success']); redirect('login.php'); }
unset($_SESSION['registration_success']);
public_start('Account created');
?>
<div class="auth-card success-card">
  <div class="success-check" aria-hidden="true"><svg viewBox="0 0 64 64"><circle cx="32" cy="32" r="30"/><path d="m19 33 9 9 18-20"/></svg></div>
  <h2>Welcome, <?= e($pat['first_name']) ?>!</h2>
  <p class="sub">Your mobile number is verified and your resident account is ready.</p>
  <div class="health-card-preview">
    <div class="health-card-head"><span>CURA</span><small><?= e($pat['patient_code']) ?></small></div>
    <div class="health-card-body">
      <div class="qr-preview" aria-label="QR Health Card preview"><?php for ($i=0;$i<81;$i++): ?><i class="<?= in_array($i,[0,1,2,9,11,18,20,21,22,27,29,38,40,42,48,54,56,63,65,66,72,74,75,76,77,78,79,80],true)?'filled':'' ?>"></i><?php endfor; ?></div>
      <div><b><?= e(pname($pat)) ?></b><small><?= e(age_of($pat['birth_date'])) ?> years old · <?= e(ucfirst($pat['sex'])) ?></small><small><?= e($pat['barangay']) ?></small></div>
    </div>
  </div>
  <div class="success-actions"><a class="btn lg" href="<?= url('login.php') ?>">Log in and book your first appointment</a><a class="btn sec lg" href="<?= url('login.php') ?>">Go to dashboard</a></div>
</div>
<?php public_end();
