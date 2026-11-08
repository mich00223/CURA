<?php
require __DIR__ . '/includes/bootstrap.php';
$dbOk = true;
try {
    $services = rows('SELECT name, description, duration_min FROM health_services WHERE is_active = 1 ORDER BY name');
    $sched = rows('SELECT * FROM schedules ORDER BY FIELD(weekday,1,2,3,4,5,6,0)');
} catch (Throwable $ex) { $dbOk = false; $services = []; $sched = []; }
$center = setting('center_name', 'Barangay Health Center');
$u = user();
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$svcIcons = ['heart', 'users', 'activity', 'clipboard', 'shield', 'file'];
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>CURA · <?= e($center) ?></title><meta name="description" content="Book appointments, get SMS-verified access and view your health records at your barangay health center.">
<link rel="icon" href="<?= url('assets/images/logo.svg') ?>"><link rel="stylesheet" href="<?= url('assets/css/cura.css') ?>?v=1"></head>
<body data-base="<?= e(BASE_PATH) ?>">
<?php if (!$dbOk): ?><div class="alert a-warning" style="margin:0;border-radius:0">The database is not ready yet. Follow the README or open <a href="<?= url('check.php') ?>">check.php</a>.</div><?php endif; ?>
<div class="lp-emerg"><?= e(setting('emergency_note', 'Emergency? Go to the nearest hospital or call 911. Do not wait for an appointment.')) ?></div>
<header class="lp-nav"><div class="in">
  <a class="brand" href="#top"><img src="<?= url('assets/images/logo.svg') ?>" width="34" height="34" alt=""><span>CURA<small><?= e($center) ?></small></span></a>
  <nav class="lp-links"><a class="hide" href="#services">Services</a><a class="hide" href="#how">How it works</a><a class="hide" href="#hours">Hours</a><a class="hide" href="#faq">FAQ</a><a class="hide" href="#contact">Contact</a>
  <?php if ($u): ?><a class="btn sm" href="<?= url('dashboard.php') ?>">Go to dashboard</a>
  <?php else: ?><a href="<?= url('login.php') ?>">Log in</a><a class="btn sm" href="<?= url('register.php') ?>">Register</a><?php endif; ?></nav>
</div></header>

<section class="sec hero" id="top">
  <div>
    <span class="eyebrow">Barangay Health Center Record and Appointment System</span>
    <h1>Skip the long wait. <span>Book your visit</span> online.</h1>
    <p class="lead">Register once, verify your mobile number, and book a consultation, checkup or immunization in minutes. Your health records stay in one safe place.</p>
    <div class="actions mt"><a class="btn lg" href="<?= url($u ? 'book.php' : 'register.php') ?>"><?= icon('plus', 20) ?> <?= $u ? 'Book appointment' : 'Create account' ?></a><a class="btn sec lg" href="#services">View services</a></div>
    <p class="hint mt"><?= icon('shield', 14) ?> Protected under the Data Privacy Act of 2012 (RA 10173).</p>
  </div>
  <div class="herocards">
    <div class="hc"><div class="kicon"><?= icon('calendar', 22) ?></div><div>Online appointments<small>Pick a service, date and time slot</small></div></div>
    <div class="hc"><div class="kicon"><?= icon('phone', 22) ?></div><div>SMS-verified accounts<small>One-time code sent to your phone</small></div></div>
    <div class="hc"><div class="kicon"><?= icon('file', 22) ?></div><div>Your health records<small>Visits, prescriptions and follow-ups</small></div></div>
  </div>
</section>

<section class="sec alt" id="how"><div class="inner">
  <span class="eyebrow">How it works</span><h2 class="big">From registration to your records</h2><p class="lead">The same simple flow for every resident.</p>
  <div class="steps">
    <div class="step"><div class="n">1</div><h3>Register</h3><p class="muted">Create an account with your mobile number and verify it with an OTP.</p></div>
    <div class="step"><div class="n">2</div><h3>Book</h3><p class="muted">Choose a service and an available time slot. Get notified when it is confirmed.</p></div>
    <div class="step"><div class="n">3</div><h3>Visit</h3><p class="muted">Show up on your schedule. The staff checks you in, the nurse takes your vitals, the doctor sees you.</p></div>
    <div class="step"><div class="n">4</div><h3>Review</h3><p class="muted">See your consultation summary, prescriptions and follow-up schedule in your account.</p></div>
  </div>
</div></section>

<section class="sec" id="services">
  <span class="eyebrow">Services</span><h2 class="big">What the health center offers</h2><p class="lead">These are the services currently open for booking.</p>
  <div class="svcs">
  <?php foreach ($services as $i => $s): ?>
    <div class="svc"><div class="kicon"><?= icon($svcIcons[$i % count($svcIcons)], 20) ?></div><h3><?= e($s['name']) ?></h3><p><?= e($s['description']) ?></p><p class="small mt"><?= icon('clock', 14) ?> About <?= (int) $s['duration_min'] ?> minutes</p></div>
  <?php endforeach; if (!$services): ?><p class="muted">Services will appear here once the health center publishes them.</p><?php endif; ?>
  </div>
</section>

<section class="sec alt" id="hours"><div class="inner grid g2">
  <div><span class="eyebrow">Clinic hours</span><h2 class="big">When we are open</h2><p class="lead">Appointments are available only on open days and outside break times. Holidays and special closures are blocked automatically.</p></div>
  <div class="card"><table class="hours"><tbody>
  <?php foreach ($sched as $s): ?>
    <tr><td><b><?= e($days[$s['weekday']]) ?></b></td><td><?= $s['is_open'] ? e(fmt_time($s['open_time']) . ' – ' . fmt_time($s['close_time'])) . ($s['break_start'] ? '<span class="muted small"> (break ' . e(fmt_time($s['break_start']) . '–' . fmt_time($s['break_end'])) . ')</span>' : '') : '<span class="muted">Closed</span>' ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div></section>

<section class="sec faq" id="faq">
  <span class="eyebrow">FAQ</span><h2 class="big">Common questions</h2><div class="mt" style="max-width:780px">
  <details><summary>Do I need to pay to use CURA?</summary><p>CURA is the health center's appointment and records system. Ask the health center about fees for specific services.</p></details>
  <details><summary>I do not have an email. Can I still register?</summary><p>Yes. Your mobile number is all you need. Email is optional.</p></details>
  <details><summary>I forgot my password.</summary><p>Use "Forgot password" on the login page. We will text a code to your registered number.</p></details>
  <details><summary>I am a walk-in. Do I need an account?</summary><p>No. The staff can register you at the health center. You can create an account later and your record will be linked.</p></details>
  <details><summary>Who can see my medical records?</summary><p>Only you and authorized health center staff who need them for your care. Every access to medical records is logged.</p></details>
  <details><summary>Is this for emergencies?</summary><p>No. For emergencies go straight to the nearest hospital or call 911.</p></details>
  </div>
</section>

<section class="sec alt" id="contact"><div class="inner grid g2">
  <div><span class="eyebrow">Contact</span><h2 class="big">Visit or call us</h2>
    <ul class="list">
      <li><span><?= icon('pin') ?> <?= e(setting('center_address', '') ?: 'Address will be posted by the health center') ?><?= setting('center_barangay') ? ', ' . e(setting('center_barangay')) : '' ?></span></li>
      <?php if (setting('center_phone')): ?><li><span><?= icon('phone') ?> <?= e(setting('center_phone')) ?></span></li><?php endif; ?>
      <?php if (setting('center_email')): ?><li><span>✉ <?= e(setting('center_email')) ?></span></li><?php endif; ?>
    </ul></div>
  <div class="card" style="background:var(--navy);color:#fff"><h2>Ready to book?</h2><p style="color:#BFDBFE">Create your free resident account in two minutes.</p>
    <a class="btn lg" style="background:#fff;color:var(--navy);border-color:#fff" href="<?= url($u ? 'book.php' : 'register.php') ?>"><?= $u ? 'Book appointment' : 'Get started' ?></a></div>
</div></section>

<footer class="lp-foot"><div class="in"><div><b style="color:#fff;font-size:18px">CURA</b><br><?= e($center) ?><br>Barangay Health Center Record and Appointment System</div>
  <div><a href="<?= url('privacy.php') ?>">Privacy Notice</a><br><a href="<?= url('login.php') ?>">Log in</a><br><a href="<?= url('register.php') ?>">Register</a></div></div></footer>
</body></html>
