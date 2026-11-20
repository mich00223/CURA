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
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CURA · <?= e($center) ?></title>
  <link rel="icon" href="<?= url('assets/images/logo.svg') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/cura.css') ?>?v=3">
  <style>
    .hero { padding: 64px 20px; background: linear-gradient(135deg, var(--light) 0%, #FFFFFF 100%); border-bottom: 1px solid var(--line); text-align: center; }
    .hero h1 { font-size: 2.5rem; max-width: 700px; margin: 0 auto 16px; color: var(--navy); }
    .hero p { font-size: 1.15rem; color: var(--muted); max-width: 600px; margin: 0 auto 28px; }
    .hero-actions { display: flex; gap: 12px; justify-content: center; }
    .section { padding: 48px 20px; max-width: 1100px; margin: 0 auto; }
    .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-top: 24px; }
    .card-service { background: var(--card-bg); border: 1px solid var(--line); border-radius: var(--r); padding: 24px; box-shadow: var(--sh-sm); }
  </style>
</head>
<body data-base="<?= e(BASE_PATH) ?>">

<header class="topbar" style="position: sticky; top: 0; z-index: 40; border-bottom: 1px solid var(--line);">
  <a class="brand" href="<?= url('index.php') ?>"><img src="<?= url('assets/images/logo.svg') ?>" width="34" height="34" alt=""><span>CURA<small><?= e($center) ?></small></span></a>
  <div class="topright">
    <?php if ($u): ?>
      <a class="btn sm" href="<?= url('dashboard.php') ?>">Dashboard</a>
    <?php else: ?>
      <a class="btn sm sec" href="<?= url('login.php') ?>">Sign In</a>
      <a class="btn sm" href="<?= url('register.php') ?>">Register</a>
    <?php endif; ?>
  </div>
</header>

<section class="hero">
  <h1>Accessible Barangay Healthcare Records & Appointments</h1>
  <p>Streamlined appointments, queue tracking, and personal medical record management for our local community.</p>
  <div class="hero-actions">
    <a class="btn lg" href="<?= $u ? url('book.php') : url('login.php') ?>">Book Appointment Now</a>
    <a class="btn lg sec" href="#services">Explore Services</a>
  </div>
</section>

<section id="services" class="section">
  <h2 class="center">Healthcare Services Offered</h2>
  <p class="center muted">Quality primary healthcare services provided at your local Barangay Center.</p>
  <div class="grid-3">
    <?php foreach ($services as $s): ?>
      <div class="card-service">
        <h3><?= e($s['name']) ?></h3>
        <p class="muted small mt"><?= e($s['description']) ?></p>
        <div class="small mt" style="font-weight: 600; color: var(--blue);">Duration: ~<?= (int)$s['duration_min'] ?> mins</div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<footer class="center muted" style="padding: 24px; border-top: 1px solid var(--line); margin-top: 40px;">
  &copy; <?= date('Y') ?> CURA Healthcare System. All rights reserved.
</footer>

<script src="<?= url('assets/js/cura.js') ?>?v=2"></script>
</body>
</html>