<?php
require __DIR__ . '/includes/bootstrap.php';
$u = user();
if ($u) {
    redirect($u['role'] === 'resident' ? 'my_appointments.php' : 'dashboard.php');
}

$dbOk = true;
try {
    $services = rows('SELECT name, description, duration_min FROM health_services WHERE is_active = 1 ORDER BY name');
    $sched = rows('SELECT * FROM schedules ORDER BY FIELD(weekday,1,2,3,4,5,6,0)');
} catch (Throwable $ex) { $dbOk = false; $services = []; $sched = []; }
$center = setting('center_name', 'Barangay Health Center');
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$today = (int) date('w');
$todaySchedule = null;
foreach ($sched as $schedule) {
    if ((int) $schedule['weekday'] === $today) {
        $todaySchedule = $schedule;
        break;
    }
}
$todayHours = !$todaySchedule || !$todaySchedule['is_open']
    ? 'Closed today'
    : fmt_time($todaySchedule['open_time']) . ' – ' . fmt_time($todaySchedule['close_time']);
$dashboardUrl = $u
    ? ($u['role'] === 'resident' ? 'my_appointments.php' : 'dashboard.php')
    : 'login.php';
$dashboardLabel = $u ? ($u['role'] === 'resident' ? 'My appointments' : 'Open dashboard') : 'Sign in';
$continueUrl = $u ? ($u['role'] === 'resident' ? 'book.php' : 'dashboard.php') : 'login.php';
$continueLabel = $u ? ($u['role'] === 'resident' ? 'Book an appointment' : 'Open dashboard') : 'Sign in to continue';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CURA · <?= e($center) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/cura-icon.svg') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/cura.css') ?>?v=6">
  <link rel="stylesheet" href="<?= url('assets/css/cinematic.css') ?>?v=5">
  <style>
    .public-header { position: sticky; top: 0; z-index: 40; }
    .public-header nav { align-items: center; }
    .public-header nav a.btn { color: #fff; }
    .public-dashboard { max-width: 1100px; padding-top: 32px; }
    .welcome-panel { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 28px; background: linear-gradient(120deg, var(--primary-50), #fff 75%); }
    .welcome-panel h1 { margin-bottom: 8px; color: var(--navy); font-size: clamp(1.5rem, 3vw, 2rem); }
    .welcome-panel p { max-width: 620px; color: var(--muted); }
    .welcome-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .dashboard-columns { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.8fr); gap: 18px; margin-top: 18px; }
    .service-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
    .service-card { padding: 18px; border: 1px solid var(--line); border-radius: var(--r); background: var(--card-bg); }
    .service-card h3 { margin-bottom: 8px; color: var(--navy); font-size: 1rem; }
    .schedule-list { list-style: none; }
    .schedule-list li { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--line); font-size: 0.85rem; }
    .schedule-list li:last-child { border-bottom: 0; }
    @media (max-width: 700px) {
      .welcome-panel { align-items: flex-start; flex-direction: column; }
      .dashboard-columns { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body class="public-page" data-base="<?= e(BASE_PATH) ?>">
<div class="cura-atmosphere" aria-hidden="true"><span><?= icon('plus', 48) ?></span><span><?= icon('pill', 42) ?></span><span><?= icon('heart', 54) ?></span><span><?= icon('hexagon', 52) ?></span><span><?= icon('plus', 34) ?></span></div>
<header class="public-header">
  <a class="brand" href="<?= url('index.php') ?>" aria-label="CURA home"><img class="cura-logo cura-logo-full cura-logo-dark" src="<?= url('assets/images/cura-logo-dark.svg') ?>" width="168" height="60" alt="CURA — Community Unified Records & Appointments"><img class="cura-logo cura-logo-full cura-logo-light" src="<?= url('assets/images/cura-logo-light.svg') ?>" width="168" height="60" alt="CURA — Community Unified Records & Appointments"></a>
  <nav aria-label="Main navigation">
    <a href="#services">Services</a>
    <a href="#hours">Clinic hours</a>
    <a class="btn sm" href="<?= url($dashboardUrl) ?>"><?= e($dashboardLabel) ?></a>
    <?php if (!$u): ?><a href="<?= url('register.php') ?>">Register</a><?php endif; ?>
  </nav>
</header>

<main class="content public-dashboard">
  <section id="overview" class="card welcome-panel">
    <div>
      <p class="small" style="font-weight:700;color:var(--primary);"><?= e(date('l, F j, Y')) ?> · PUBLIC OVERVIEW</p>
      <h1>Welcome to <?= e($center) ?></h1>
      <p>Find clinic services and regular operating hours. Sign in when you're ready to manage appointments or view your personal health information.</p>
    </div>
    <div class="welcome-actions">
      <a class="btn lg" href="<?= url($continueUrl) ?>"><?= e($continueLabel) ?></a>
      <?php if (!$u): ?><a class="btn lg sec" href="<?= url('register.php') ?>">Create account</a><?php endif; ?>
    </div>
  </section>

  <?php if (!$dbOk): ?>
    <div class="alert a-warning">Some dashboard information is temporarily unavailable. Please try again later.</div>
  <?php endif; ?>

  <section class="kpi-grid" aria-label="Clinic overview">
    <?= kpi('Available services', number_format(count($services)), 'activity', 'Health center services') ?>
    <?= kpi("Today's clinic hours", $todayHours, 'calendar', $days[$today]) ?>
    <?= kpi('Patient portal', 'Available', 'shield', 'Sign in for appointments and records', 'success') ?>
  </section>

  <div class="dashboard-columns">
    <section id="services" class="card">
      <h2>Healthcare services</h2>
      <p class="muted small mb">Services currently offered at your local health center.</p>
      <?php if (!$services): ?>
        <p class="muted">No services are listed right now.</p>
      <?php else: ?>
        <div class="service-grid">
          <?php foreach ($services as $s): ?>
            <article class="service-card">
              <h3><?= e($s['name']) ?></h3>
              <p class="muted small"><?= e($s['description']) ?></p>
              <p class="small mt"><strong>Duration:</strong> about <?= (int) $s['duration_min'] ?> minutes</p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section id="hours" class="card">
      <h2>Regular clinic hours</h2>
      <?php if (!$sched): ?>
        <p class="muted small">Clinic hours are not available right now.</p>
      <?php else: ?>
        <ul class="schedule-list">
          <?php foreach ($sched as $schedule): ?>
            <li>
              <span><?= e($days[(int) $schedule['weekday']] ?? 'Day') ?></span>
              <strong><?= $schedule['is_open'] ? e(fmt_time($schedule['open_time']) . ' – ' . fmt_time($schedule['close_time'])) : 'Closed' ?></strong>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p class="muted small mt">Need personal appointment details? Sign in to your account.</p>
    </section>
  </div>
</main>

<script src="<?= url('assets/js/cura.js') ?>?v=6"></script>
</body>
</html>
