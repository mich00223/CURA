<?php
require __DIR__ . '/includes/bootstrap.php';
$u = user();
if ($u) {
    redirect($u['role'] === 'resident' ? 'my_appointments.php' : 'dashboard.php');
}

$center = setting('center_name', 'Barangay Health Center');
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$today = (int) date('w');
$now = date('H:i:s');
$services = $sched = $announcements = $todayClosures = [];
$dbOk = true;
$patientCount = 0;
$queueCount = null;
try {
    $services = rows('SELECT id, name, description, duration_min, capacity_per_slot FROM health_services WHERE is_active = 1 ORDER BY name');
    $sched = rows('SELECT * FROM schedules ORDER BY FIELD(weekday,1,2,3,4,5,6,0)');
} catch (Throwable $ex) {
    $dbOk = false;
    error_log('Public service and schedule data could not be loaded: ' . $ex->getMessage());
}
try {
    $announcements = rows('SELECT id, title, body, published_at FROM announcements WHERE is_published = 1 AND published_at <= NOW() ORDER BY published_at DESC, id DESC LIMIT 3');
} catch (Throwable $ex) {
    $dbOk = false;
    error_log('Public announcements could not be loaded: ' . $ex->getMessage());
}
try {
    $todayClosures = rows('SELECT reason, start_time, end_time FROM closures WHERE closure_date = ? ORDER BY id', [date('Y-m-d')]);
} catch (Throwable $ex) {
    $dbOk = false;
    error_log('Today’s clinic closures could not be loaded: ' . $ex->getMessage());
}
try {
    $patientCount = (int) val('SELECT COUNT(*) FROM patients');
    $queueCount = (int) val('SELECT COUNT(*) FROM visits WHERE visit_date = CURDATE() AND completed_at IS NULL');
} catch (Throwable $ex) {
    $dbOk = false;
    error_log('Public clinic totals could not be loaded: ' . $ex->getMessage());
}

$todaySchedule = null;
foreach ($sched as $schedule) {
    if ((int) $schedule['weekday'] === $today) {
        $todaySchedule = $schedule;
        break;
    }
}
$isOpen = $todaySchedule && (int) $todaySchedule['is_open']
    && $now >= $todaySchedule['open_time'] && $now < $todaySchedule['close_time'];
if ($isOpen && $todaySchedule['break_start'] && $todaySchedule['break_end']
    && $now >= $todaySchedule['break_start'] && $now < $todaySchedule['break_end']) {
    $isOpen = false;
}
$todayNote = '';
foreach ($todayClosures as $closure) {
    if (!$closure['start_time'] || !$closure['end_time'] || ($now >= $closure['start_time'] && $now < $closure['end_time'])) {
        $isOpen = false;
        $todayNote = $closure['reason'];
        break;
    }
}
$todayHours = !$todaySchedule || !(int) $todaySchedule['is_open']
    ? 'Closed today'
    : fmt_time($todaySchedule['open_time']) . ' – ' . fmt_time($todaySchedule['close_time']);
$statusLabel = $isOpen ? 'Open now' : 'Closed';

$serviceInfo = [
    'Blood Pressure Monitoring' => ['A quick blood pressure check to help you keep track of your health.', 'Adults', 'Adults', 'Bring your health card if you have one.', 'activity'],
    'Family Planning' => ['Talk with a health worker about family planning choices that fit you.', 'Adults', 'Adults', 'Bring your health card, if available.', 'heart'],
    'General Consultation' => ['Talk with a health worker about how you feel and what care may help.', 'Everyone', 'Adults', 'Bring your health card and a list of medicines you take.', 'clipboard'],
    'Immunization' => ['Get recommended vaccines for babies, children, and adults.', 'Children & adults', 'Children', 'Bring the child’s health or vaccination card.', 'shield'],
    'Laboratory Referral' => ['Get help arranging a lab test when one is needed for your care.', 'By referral', 'Adults', 'Bring your health card and any clinic request slip.', 'file'],
    'Maternal and Child Health' => ['Get support for a mother’s health and a child’s growth.', 'Mothers & children', 'Mothers and babies', 'Bring your health card and your child’s card, if available.', 'users'],
    'Medical Certificate Request' => ['Ask the clinic about a medical certificate after an assessment.', 'By request', 'Requests', 'Bring a valid ID and any papers the clinic gave you.', 'file'],
    'Nutrition Services' => ['Get friendly food and growth guidance for you or your child.', 'Everyone', 'Children', 'Bring your child’s health card, if available.', 'heart'],
    'Other Barangay Health Services' => ['Ask our team about other care and support available nearby.', 'Everyone', 'Everyone', 'Bring your health card, if available.', 'plus'],
    'Postnatal Checkup' => ['Check in on your health and recovery after giving birth.', 'New mothers', 'Mothers and babies', 'Bring your health card and any discharge notes.', 'heart'],
    'Prenatal Checkup' => ['Regular visits to check on you and your baby while you’re pregnant.', 'Expecting mothers', 'Mothers and babies', 'Bring your health card and any pregnancy notes.', 'users'],
];
$serviceByName = [];
foreach ($services as $service) {
    $serviceByName[$service['name']] = $service;
}
$publicServices = [];
foreach ($serviceInfo as $name => $info) {
    if (isset($serviceByName[$name])) {
        $publicServices[] = array_merge($serviceByName[$name], [
            'plain_description' => $info[0],
            'who' => $info[1],
            'category' => $info[2],
            'bring' => $info[3],
            'icon' => $info[4],
        ]);
        unset($serviceByName[$name]);
    }
}
foreach ($serviceByName as $service) {
    $publicServices[] = array_merge($service, [
        'plain_description' => $service['description'] ?: 'Ask our health workers about this service and how to prepare.',
        'who' => 'Everyone',
        'category' => 'Everyone',
        'bring' => 'Bring your health card, if available.',
        'icon' => 'activity',
    ]);
}

$nextSlot = null;
if ($services && function_exists('slots_for')) {
    $firstService = $services[0];
    for ($offset = 0; $offset <= 30; $offset++) {
        $date = date('Y-m-d', strtotime('+' . $offset . ' days'));
        $slots = slots_for($firstService, $date);
        if ($slots) {
            $nextSlot = ['date' => $date, 'time' => $slots[0]['time']];
            break;
        }
    }
}

$notice = $_SESSION['public_notice'] ?? null;
unset($_SESSION['public_notice']);
if (is_post() && p('form_action') === 'public_contact') {
    $name = trim(p('contact_name'));
    $email = strtolower(trim(p('contact_email')));
    $phone = trim(p('contact_phone'));
    $message = trim(p('contact_message'));
    $errors = [];
    if (p('website') !== '') {
        $_SESSION['public_notice'] = ['type' => 'success', 'text' => 'Thank you. Your message has been received.'];
        redirect('index.php#contact');
    }
    if ($name === '' || mb_strlen($name) > 100) { $errors[] = 'Enter your name (up to 100 characters).'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) { $errors[] = 'Enter a valid email address.'; }
    if (mb_strlen($phone) > 30) { $errors[] = 'Phone number must be 30 characters or less.'; }
    if ($message === '' || mb_strlen($message) < 10 || mb_strlen($message) > 2000) { $errors[] = 'Write a message between 10 and 2,000 characters.'; }
    if (!$errors) {
        try {
            if (rate_limited('public-contact:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 3600)) {
                $errors[] = 'Too many messages were sent. Please try again later or call the clinic.';
            } else {
                q('INSERT INTO contact_requests (name, email, phone, message) VALUES (?, ?, ?, ?)', [$name, $email, $phone ?: null, $message]);
                $_SESSION['public_notice'] = ['type' => 'success', 'text' => 'Thank you. Your message has been sent to the health center team.'];
                redirect('index.php#contact');
            }
        } catch (Throwable $ex) {
            error_log('Public contact submission failed: ' . $ex->getMessage());
            $errors[] = 'We could not send your message right now. Please call the health center instead.';
        }
    }
    $notice = ['type' => 'error', 'text' => implode(' ', $errors)];
}

$address = trim((string) setting('center_address', ''));
$phone = trim((string) setting('center_phone', ''));
$email = trim((string) setting('center_email', ''));
$emergencyNote = trim((string) setting('emergency_note', ''));
$mapQuery = $address !== '' ? $address : $center;
$daysForDisplay = array_merge(array_slice($days, 1), ['Sunday']);
?><!DOCTYPE html>
<html lang="en">
<head>
  <script>(function(){try{var t=localStorage.getItem("cura_theme");if(!t)t=matchMedia("(prefers-color-scheme: light)").matches?"light":"dark";document.documentElement.dataset.theme=t}catch(e){}}())</script>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Find local health services, clinic hours, announcements, and online appointments with CURA at <?= e($center) ?>.">
  <meta name="theme-color" content="#0a0a1f">
  <meta property="og:title" content="<?= e($center) ?> · CURA">
  <meta property="og:description" content="Local health services, clinic hours, and online appointments for your community.">
  <title><?= e($center) ?> · Community Health Services | CURA</title>
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/images/cura-icon.svg') ?>">
  <link rel="preload" href="<?= url('assets/fonts/plus-jakarta-sans-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= url('assets/css/cura.css') ?>?v=6">
  <link rel="stylesheet" href="<?= url('assets/css/cinematic.css') ?>?v=5">
  <link rel="stylesheet" href="<?= url('assets/css/public-overview.css') ?>?v=3">
  <link rel="stylesheet" href="<?= url('assets/css/theme.css') ?>?v=3">
</head>
<body class="public-page overview-page" data-base="<?= e(BASE_PATH) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"><span></span></div>
<div class="cura-atmosphere" aria-hidden="true"><span><?= icon('plus', 48) ?></span><span><?= icon('pill', 42) ?></span><span><?= icon('heart', 54) ?></span><span><?= icon('hexagon', 52) ?></span><span><?= icon('plus', 34) ?></span></div>

<header class="public-header overview-header">
  <div class="public-container nav-shell">
    <a class="brand" href="<?= url('index.php') ?>" aria-label="CURA home">
      <img class="cura-logo cura-logo-full cura-logo-dark" src="<?= url('assets/images/cura-logo-dark.svg') ?>" width="168" height="60" alt="CURA — Community Unified Records & Appointments">
      <img class="cura-logo cura-logo-full cura-logo-light" src="<?= url('assets/images/cura-logo-light.svg') ?>" width="168" height="60" alt="">
    </a>
    <button class="mobile-menu" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="public-nav"><?= icon('menu', 22) ?></button>
    <nav id="public-nav" class="public-nav" aria-label="Main navigation">
      <a href="#home" data-section="home">Home</a>
      <a href="#services" data-section="services">Services</a>
      <a href="#how-it-works" data-section="how-it-works">How it works</a>
      <a href="#hours" data-section="hours">Clinic hours</a>
      <a href="#announcements" data-section="announcements">Announcements</a>
      <a href="#faq" data-section="faq">FAQ</a>
      <a href="#contact" data-section="contact">Contact</a>
      <?php if (APP_ENV === 'local'): ?><a href="<?= url('erd.html') ?>" target="_blank" rel="noopener">Database ERD</a><?php endif; ?>
      <div class="nav-actions">
        <label class="sr-only" for="languageToggle">Choose language</label>
        <select id="languageToggle" class="language-select" aria-label="Choose language">
          <option value="en">English</option><option value="fil">Filipino</option><option value="ceb">Bisaya</option><option value="cbk">Chavacano</option>
        </select>
        <button id="darkModeToggle" class="theme-toggle" type="button" aria-label="Switch to light theme" title="Switch theme"><?= icon('sun', 18) ?></button>
        <a class="btn sec nav-signin" href="<?= url('login.php') ?>">Sign in</a>
        <a class="btn nav-register" href="<?= url('register.php') ?>">Register</a>
      </div>
    </nav>
  </div>
</header>

<main id="main">
  <?php if (!$dbOk): ?>
    <div class="public-container"><div class="data-alert" role="status"><?= icon('alert', 18) ?> Some clinic details could not load right now. Please call us before visiting.</div></div>
  <?php endif; ?>
  <?php if ($notice): ?>
    <div class="public-container"><div class="form-notice <?= e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></div></div>
  <?php endif; ?>
  <section id="home" class="hero-section public-container">
    <div class="hero-copy reveal">
      <p class="eyebrow"><span class="eyebrow-dot"></span> <?= e(date('l, F j, Y')) ?> <span class="eyebrow-divider">/</span> COMMUNITY HEALTH</p>
      <div class="open-status <?= $isOpen ? 'is-open' : 'is-closed' ?>"><span></span><?= e($statusLabel) ?><?= $todayNote ? ' · ' . e($todayNote) : '' ?></div>
      <h1>Welcome to <span><?= e($center) ?></span></h1>
      <p class="hero-intro">Care close to home. Find a service, check clinic hours, and plan your visit online — simple lang.</p>
      <div class="hero-actions">
        <a class="btn lg" href="<?= url('login.php') ?>"><?= icon('arrow-up-right', 17) ?> Sign in to continue</a>
        <a class="btn lg sec" href="<?= url('register.php') ?>">Create account</a>
      </div>
      <div class="trust-points" aria-label="Portal benefits">
        <span><?= icon('heart', 17) ?> Free consultation</span>
        <span><?= icon('shield', 17) ?> Private records</span>
        <span><?= icon('calendar', 17) ?> Book online</span>
      </div>
    </div>
    <div class="hero-visual reveal">
      <div class="hero-orbit orbit-one" aria-hidden="true"></div><div class="hero-orbit orbit-two" aria-hidden="true"></div>
      <span class="hero-float float-cross" aria-hidden="true"><?= icon('plus', 24) ?></span>
      <span class="hero-float float-heart" aria-hidden="true"><?= icon('heart', 22) ?></span>
      <article class="today-card glass-card">
        <div class="today-card-head"><div class="today-icon"><?= icon('calendar', 21) ?></div><span class="today-caption">TODAY AT THE CLINIC</span><span class="open-status compact <?= $isOpen ? 'is-open' : 'is-closed' ?>"><span></span><?= e($statusLabel) ?></span></div>
        <h2><?= e($days[$today]) ?>, <?= e(date('F j')) ?></h2>
        <div class="today-info-row"><span><?= icon('clock', 17) ?> Clinic hours</span><strong><?= e($todayHours) ?></strong></div>
        <div class="today-info-row"><span><?= icon('users', 17) ?> Queue status</span><strong><?= $queueCount === null ? 'Updates at the clinic' : ($queueCount === 0 ? 'No wait listed' : number_format($queueCount) . ' waiting') ?></strong></div>
        <div class="next-slot-box"><span class="next-slot-icon"><?= icon('check-circle', 18) ?></span><span><small>Next available slot</small><strong><?= $nextSlot ? e(date('D, M j', strtotime($nextSlot['date'])) . ' · ' . fmt_time($nextSlot['time'])) : 'Check with the clinic' ?></strong></span></div>
        <a class="today-link" href="#hours">See clinic hours <span aria-hidden="true">→</span></a>
      </article>
    </div>
  </section>

  <section class="public-container stats-grid reveal" aria-label="Health center at a glance">
    <article class="stat-card"><?= icon('activity', 22) ?><div><strong><?= number_format(count($services)) ?></strong><span>Available services</span><small>Care and support close to home</small></div></article>
    <article class="stat-card"><?= icon('clock', 22) ?><div><strong><?= e($todayHours) ?></strong><span>Today’s clinic hours</span><small><?= e($days[$today]) ?></small></div></article>
    <article class="stat-card"><?= icon('shield', 22) ?><div><strong>Available</strong><span>Patient portal</span><small>Appointments and personal records</small></div></article>
    <article class="stat-card" data-count-up="<?= (int) $patientCount ?>"><?= icon('users', 22) ?><div><strong class="count-value"><?= number_format($patientCount) ?></strong><span>Residents served</span><small>Community members in our care</small></div></article>
  </section>

  <section id="services" class="public-section public-container">
    <div class="section-heading reveal"><div><p class="eyebrow">CARE FOR EVERY STAGE</p><h2>Healthcare services</h2><p>Browse what’s available and choose what you need. Not sure? Our team can help.</p></div><a class="text-link" href="<?= url('login.php') ?>">Sign in to book <?= icon('arrow-up-right', 16) ?></a></div>
    <div class="service-toolbar reveal">
      <div class="filter-chips" role="group" aria-label="Filter services">
        <button type="button" class="filter-chip active" data-filter="all" aria-pressed="true">All</button>
        <button type="button" class="filter-chip" data-filter="Mothers and babies" aria-pressed="false">Mothers and babies</button>
        <button type="button" class="filter-chip" data-filter="Adults" aria-pressed="false">Adults</button>
        <button type="button" class="filter-chip" data-filter="Children" aria-pressed="false">Children</button>
        <button type="button" class="filter-chip" data-filter="Requests" aria-pressed="false">Requests</button>
      </div>
      <label class="service-search"><?= icon('search', 17) ?><span class="sr-only">Search services</span><input id="serviceSearch" type="search" placeholder="Search services" autocomplete="off"></label>
    </div>
    <div class="service-grid" id="serviceGrid">
      <?php foreach ($publicServices as $service): ?>
        <article class="service-card reveal" data-service-card data-category="<?= e($service['category']) ?>" data-name="<?= e(mb_strtolower($service['name'])) ?>" data-description="<?= e($service['plain_description']) ?>" data-who="<?= e($service['who']) ?>" data-duration="<?= (int) $service['duration_min'] ?>" data-bring="<?= e($service['bring']) ?>">
          <div class="service-card-top"><span class="service-icon"><?= icon($service['icon'], 21) ?></span><span class="duration-chip"><?= icon('clock', 13) ?> <?= (int) $service['duration_min'] ?> min</span></div>
          <h3><?= e($service['name']) ?></h3>
          <p><?= e($service['plain_description']) ?></p>
          <div class="service-meta"><span class="who-tag"><?= e($service['who']) ?></span><span class="bring-line"><b>What to bring:</b> <?= e($service['bring']) ?></span></div>
          <button type="button" class="service-book" data-open-service><?= icon('calendar', 15) ?> Book this service <span aria-hidden="true">→</span></button>
        </article>
      <?php endforeach; ?>
      <p id="serviceEmpty" class="empty-search" hidden>No services match that search. Try another word or filter.</p>
    </div>
  </section>

  <section id="how-it-works" class="public-section process-section">
    <div class="public-container">
      <div class="section-heading centered reveal"><div><p class="eyebrow">A SIMPLE WAY TO GET CARE</p><h2>How it works</h2><p>Five clear steps from making an account to keeping your visit records.</p></div></div>
      <div class="steps-grid">
        <?php
        $steps = [
            ['Create an account', 'Set up your resident portal with a few basic details.', 'user'],
            ['Verify your mobile number', 'Enter the one-time code sent to your phone.', 'phone'],
            ['Pick a service and time', 'Choose what you need and see available slots.', 'calendar'],
            ['Come to the clinic', 'Arrive a little early and check in with our team.', 'map-pin'],
            ['Get your records online', 'Sign in later to see appointments and visit updates.', 'file'],
        ];
        foreach ($steps as $index => $step): ?>
          <article class="step-card reveal"><span class="step-number"><?= sprintf('%02d', $index + 1) ?></span><span class="step-icon"><?= icon($step[2], 20) ?></span><h3><?= e($step[0]) ?></h3><p><?= e($step[1]) ?></p></article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="hours" class="public-section public-container">
    <div class="section-heading reveal"><div><p class="eyebrow">PLAN YOUR VISIT</p><h2>Clinic hours & location</h2><p>Check our weekly schedule before you head over.</p></div></div>
    <div class="hours-location-grid">
      <article class="info-panel hours-panel reveal">
        <div class="panel-heading"><span class="panel-icon"><?= icon('clock', 21) ?></span><div><h3>Weekly clinic hours</h3><p>Today’s schedule is highlighted.</p></div><span class="open-status compact <?= $isOpen ? 'is-open' : 'is-closed' ?>"><span></span><?= e($statusLabel) ?></span></div>
        <div class="weekly-hours">
          <?php foreach ($daysForDisplay as $dayName): $index = (int) array_search($dayName, $days, true); $schedule = null; foreach ($sched as $entry) { if ((int) $entry['weekday'] === $index) { $schedule = $entry; break; } } ?>
            <div class="hours-row <?= $index === $today ? 'today-row' : '' ?>"><span><?= e($dayName) ?><?= $index === $today ? ' · Today' : '' ?></span><strong><?= !$schedule || !(int) $schedule['is_open'] ? 'Closed' : e(fmt_time($schedule['open_time']) . ' – ' . fmt_time($schedule['close_time'])) ?></strong></div>
          <?php endforeach; ?>
        </div>
        <p class="holiday-note"><?= icon('alert-circle', 16) ?> Hours may change on public holidays. Call ahead to confirm.</p>
        <div class="next-available"><span><?= icon('calendar', 17) ?></span><div><small>Next available appointment slot</small><strong><?= $nextSlot ? e(date('l, F j', strtotime($nextSlot['date'])) . ' at ' . fmt_time($nextSlot['time'])) : 'Please contact the clinic for the next opening.' ?></strong></div></div>
      </article>
      <article class="info-panel location-panel reveal">
        <div class="panel-heading"><span class="panel-icon"><?= icon('map-pin', 21) ?></span><div><h3>Find the health center</h3><p>We’re here to help your community.</p></div></div>
        <div class="map-placeholder" aria-label="Map preview placeholder"><div class="map-grid" aria-hidden="true"></div><span class="map-pin"><?= icon('map-pin', 24) ?></span><span class="map-label"><?= e($center) ?></span><span class="map-road road-one"></span><span class="map-road road-two"></span></div>
        <address><?= $address !== '' ? e($address) : 'Address details are being updated. Please call us for directions.' ?></address>
        <div class="location-actions"><a class="btn sec sm" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($mapQuery) ?>" target="_blank" rel="noopener noreferrer"><?= icon('map-pin', 15) ?> Get directions</a>
          <?php if ($phone): ?><a class="contact-inline" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= icon('phone', 15) ?> <?= e($phone) ?></a><?php endif; ?>
        </div>
      </article>
    </div>
  </section>

  <section id="announcements" class="public-section announcements-section">
    <div class="public-container">
      <div class="section-heading reveal"><div><p class="eyebrow">FROM YOUR HEALTH CENTER</p><h2>Announcements & health tips</h2><p>Helpful updates and simple reminders from the clinic team.</p></div><a class="text-link" href="#contact">Ask us a question <?= icon('arrow-up-right', 16) ?></a></div>
      <?php if ($announcements): ?>
        <div class="announcement-grid">
          <?php foreach ($announcements as $announcement): ?>
            <article class="announcement-card reveal"><div class="announcement-art"><?= icon('heart', 28) ?><span><?= e(date('M j', strtotime($announcement['published_at']))) ?></span></div><div class="announcement-content"><p class="announcement-date"><?= e(date('F j, Y', strtotime($announcement['published_at']))) ?></p><h3><?= e($announcement['title']) ?></h3><p><?= e(mb_strimwidth(trim(strip_tags($announcement['body'])), 0, 155, '…')) ?></p><button class="text-link announcement-read" type="button" data-announcement-title="<?= e($announcement['title']) ?>" data-announcement-body="<?= e($announcement['body']) ?>" data-announcement-date="<?= e(date('F j, Y', strtotime($announcement['published_at']))) ?>">Read more <?= icon('arrow-up-right', 15) ?></button></div></article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="announcement-empty reveal"><span><?= icon('bell', 23) ?></span><div><h3>No new announcements today</h3><p>Check back for clinic updates and health tips. For urgent questions, contact the health center directly.</p></div></div>
      <?php endif; ?>
    </div>
  </section>

  <section class="public-section public-container">
    <div class="section-heading reveal"><div><p class="eyebrow">BEFORE YOU ARRIVE</p><h2>What to expect on your visit</h2><p>A few small things can help your visit go smoothly.</p></div></div>
    <div class="expect-grid">
      <article class="expect-card reveal"><span><?= icon('clock', 20) ?></span><h3>Arrive a little early</h3><p>Try to arrive 10–15 minutes before your appointment to check in without rushing.</p></article>
      <article class="expect-card reveal"><span><?= icon('file', 20) ?></span><h3>Bring your health card</h3><p>Bring a valid ID or health card if you have one. For a child, bring their card too.</p></article>
      <article class="expect-card reveal"><span><?= icon('list', 20) ?></span><h3>We’ll guide the queue</h3><p>Our staff will give you a queue number and let you know when it’s your turn.</p></article>
      <article class="expect-card reveal"><span><?= icon('activity', 20) ?></span><h3>Visit times can vary</h3><p>Wait times depend on the day and the care you need. We’ll keep you updated.</p></article>
    </div>
  </section>

  <section class="public-section portal-section">
    <div class="public-container portal-grid">
      <div class="portal-copy reveal"><p class="eyebrow">YOUR HEALTH, IN ONE PLACE</p><h2>A helpful portal for your family</h2><p>Create an account to keep track of your care from home. Your health information is private and only available to you and your care team.</p><ul><li><?= icon('calendar', 17) ?> View upcoming appointments</li><li><?= icon('file', 17) ?> Check your visit records</li><li><?= icon('bell', 17) ?> Get appointment reminders</li></ul><a class="btn lg" href="<?= url('register.php') ?>">Create your account <?= icon('arrow-up-right', 16) ?></a></div>
      <div class="portal-mock glass-card reveal" aria-label="Preview of the resident dashboard"><div class="mock-top"><span class="mock-brand"><?= icon('heart', 17) ?> CURA <small>Resident portal</small></span><span class="mock-avatar">R</span></div><p class="mock-greeting">Good day, Resident</p><h3>Your health, at a glance</h3><div class="mock-appointment"><span class="mock-date">MON<br><b>24</b></span><span><strong>General consultation</strong><small>9:30 AM · Barangay Health Center</small></span><span class="mock-confirmed">Confirmed</span></div><div class="mock-records"><span><?= icon('file', 17) ?> Visit records</span><b>Up to date</b></div><div class="mock-reminder"><?= icon('bell', 16) ?> Your next visit is coming up</div></div>
    </div>
  </section>

  <div class="faq-contact-section">
    <section id="faq" class="public-section public-container">
      <div class="faq-layout">
        <div class="section-heading reveal"><div><p class="eyebrow">GOOD TO KNOW</p><h2>Frequently asked questions</h2><p>Quick answers to common questions. Still unsure? We’re happy to help.</p></div><a class="text-link" href="#contact">Contact the clinic <?= icon('arrow-up-right', 16) ?></a></div>
        <div class="faq-list reveal">
          <details><summary>Do I need an account to visit the clinic?<span>+</span></summary><p>No. You can visit the health center without an online account. An account makes it easier to book and view your records.</p></details>
          <details><summary>Are consultations free?<span>+</span></summary><p>Consultations provided by the barangay health center are free. Some outside tests or services may have separate costs; please ask our team first.</p></details>
          <details><summary>How do I book an appointment online?<span>+</span></summary><p>Create an account, verify your mobile number, sign in, and choose a service and available time.</p></details>
          <details><summary>What if I don’t have a health card?<span>+</span></summary><p>That’s okay. Bring a valid ID if you have one, and our staff can guide you on what to do next.</p></details>
          <details><summary>Can I change or cancel my appointment?<span>+</span></summary><p>Sign in to view your appointments. If you need help changing a booking, call or message the health center.</p></details>
          <details><summary>How is my health information kept private?<span>+</span></summary><p>Your information is used to support your care and is only available to you and authorized clinic staff. Read our <a href="<?= url('privacy.php') ?>">Privacy Notice</a>.</p></details>
          <details><summary>What should I do in an emergency?<span>+</span></summary><p>Do not wait for an appointment. Call 911 or go to the nearest hospital right away.</p></details>
        </div>
      </div>
    </section>

    <section id="contact" class="public-section contact-section">
      <div class="public-container">
        <div class="section-heading reveal"><div><p class="eyebrow">WE’RE HERE TO HELP</p><h2>Contact the health center</h2><p>Ask a general question and our team will follow up. Please don’t include private health details in this form.</p></div></div>
        <div class="contact-grid">
          <div class="contact-side reveal">
            <article class="contact-info-card"><span><?= icon('phone', 20) ?></span><div><small>Call us</small><strong><?= $phone ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $phone)) . '">' . e($phone) . '</a>' : 'Phone details coming soon' ?></strong></div></article>
            <article class="contact-info-card"><span><?= icon('mail', 20) ?></span><div><small>Email</small><strong><?= $email ? '<a href="mailto:' . e($email) . '">' . e($email) . '</a>' : 'Email details coming soon' ?></strong></div></article>
            <article class="contact-info-card"><span><?= icon('clock', 20) ?></span><div><small>Today’s hours</small><strong><?= e($todayHours) ?></strong></div></article>
            <div class="emergency-card"><span><?= icon('alert', 19) ?></span><div><strong>Need urgent help?</strong><p><?= e($emergencyNote ?: 'Do not wait for an appointment. Call 911 or go to the nearest hospital right away.') ?></p></div></div>
          </div>
          <form class="contact-form glass-card reveal" method="post" action="<?= url('index.php#contact') ?>">
            <?= csrf_field() ?><input type="hidden" name="form_action" value="public_contact">
            <div class="honeypot" aria-hidden="true"><label for="website">Leave this field empty</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <h3>Send us a message</h3><p>For general questions only. We’ll use your contact details to reply.</p>
            <label for="contact_name">Your name</label><input id="contact_name" name="contact_name" maxlength="100" required value="<?= e(is_post() ? p('contact_name') : '') ?>">
            <label for="contact_email">Email address</label><input id="contact_email" name="contact_email" type="email" maxlength="190" required value="<?= e(is_post() ? p('contact_email') : '') ?>">
            <label for="contact_phone">Phone number <span>(optional)</span></label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" value="<?= e(is_post() ? p('contact_phone') : '') ?>">
            <label for="contact_message">How can we help?</label><textarea id="contact_message" name="contact_message" rows="4" minlength="10" maxlength="2000" required><?= e(is_post() ? p('contact_message') : '') ?></textarea>
            <p class="privacy-hint"><?= icon('shield', 14) ?> By sending this form, you agree that the clinic may use your details to respond. See our <a href="<?= url('privacy.php') ?>">Data Privacy Act notice</a>.</p>
            <button class="btn lg" type="submit">Send message <?= icon('arrow-up-right', 16) ?></button>
          </form>
        </div>
      </div>
    </section>
  </div>
</main>

<footer class="public-footer">
  <div class="public-container footer-grid">
    <div class="footer-about"><a class="brand" href="<?= url('index.php') ?>"><img class="cura-logo cura-logo-full cura-logo-dark" src="<?= url('assets/images/cura-logo-dark.svg') ?>" width="150" height="54" alt="CURA"><img class="cura-logo cura-logo-full cura-logo-light" src="<?= url('assets/images/cura-logo-light.svg') ?>" width="150" height="54" alt=""></a><p>Community care, made easier. Find local services, plan a visit, and keep your family’s health records together.</p><span class="footer-tagline"><?= e($center) ?></span></div>
    <div class="footer-links"><h3>Explore</h3><a href="#home">Home</a><a href="#services">Services</a><a href="#how-it-works">How it works</a><a href="#hours">Clinic hours</a><a href="#announcements">Announcements</a></div>
    <div class="footer-links"><h3>Resident portal</h3><a href="<?= url('login.php') ?>">Sign in</a><a href="<?= url('register.php') ?>">Create account</a><a href="#faq">Frequently asked questions</a><a href="#contact">Contact the clinic</a></div>
    <div class="footer-links"><h3>Contact</h3><?php if ($phone): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a><?php endif; ?><?php if ($email): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?><a href="<?= url('privacy.php') ?>">Privacy notice</a><a href="<?= url('privacy.php') ?>#terms">Terms of use</a></div>
  </div>
  <div class="public-container footer-bottom"><span>© <?= date('Y') ?> CURA · <?= e($center) ?></span><span>Built for care in the community.</span></div>
</footer>

<dialog id="detailDialog" class="detail-dialog" aria-labelledby="dialogTitle"><button class="dialog-close" type="button" aria-label="Close dialog">×</button><div class="dialog-icon"><?= icon('heart', 22) ?></div><p class="eyebrow" id="dialogEyebrow">SERVICE DETAILS</p><h2 id="dialogTitle"></h2><p id="dialogBody" class="dialog-body"></p><div id="dialogMeta" class="dialog-meta"></div><a id="dialogBook" class="btn lg" href="<?= url('login.php') ?>">Sign in to book <?= icon('arrow-up-right', 16) ?></a></dialog>
<div class="cookie-notice" id="cookieNotice" role="region" aria-label="Privacy information" hidden><p>We use only essential site storage to remember your theme, language, and privacy choice. Your health details remain private. <a href="<?= url('privacy.php') ?>">Read our Data Privacy Act notice</a>.</p><button type="button" class="btn sm" id="cookieAccept">Understood</button></div>
<button id="backToTop" class="back-to-top" type="button" aria-label="Back to top"><?= icon('arrow-up-right', 18) ?></button>
<script src="<?= url('assets/js/cura.js') ?>?v=6"></script>
<script src="<?= url('assets/js/public-overview.js') ?>?v=1"></script>
</body>
</html>
