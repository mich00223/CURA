<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$isRes = $u['role'] === 'resident';
$pat = null;
if ($isRes) {
    $pat = patient_for_user((int) $u['id']);
} else {
    require_perm('appointments.manage');
    $pid = (int) (is_post() ? p('patient_id') : g('patient'));
    $pat = $pid ? row('SELECT * FROM patients WHERE id = ?', [$pid]) : null;
}
$services = rows('SELECT * FROM health_services WHERE is_active = 1 ORDER BY name');

if ($pat && is_post()) {
    $reason = p('reason');
    $res = mb_strlen($reason) > 500
        ? ['ok' => false, 'msg' => 'The reason must be 500 characters or fewer.']
        : book_appointment((int) $pat['id'], (int) p('service_id'), p('date'), p('time'), $reason, $isRes ? 'online' : 'staff', (int) $u['id'], $isRes ? 'pending' : 'confirmed');
    if ($res['ok']) {
        $a = row('SELECT a.*, s.name AS service FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.id = ?', [$res['id']]);
        $when = fmt_date($a['appt_date']) . ' at ' . fmt_time($a['appt_time']);
        $reference = $a['appt_code'] ?: 'APT-' . str_pad((string) $a['id'], 6, '0', STR_PAD_LEFT);
        if ($isRes) {
            notify((int) $u['id'], 'Appointment submitted', $a['service'] . ' on ' . $when . ' is waiting for confirmation. Reference: ' . $reference, 'my_appointments.php');
            notify_role('receptionist', 'New appointment request', pname($pat) . ' — ' . $a['service'] . ', ' . $when, 'appointments.php?status=pending');
            notify_role('super_admin', 'New appointment request', pname($pat) . ' — ' . $a['service'] . ', ' . $when, 'appointments.php?status=pending');
            flash('success', 'Request submitted: ' . $reference . ' for ' . $a['service'] . ' on ' . $when . '. The health center will confirm it.');
        } else {
            notify_patient((int) $pat['id'], 'Appointment confirmed', 'Your ' . $a['service'] . ' appointment on ' . $when . ' is confirmed. Reference: ' . $reference, 'my_appointments.php', true);
            flash('success', 'Appointment confirmed: ' . $reference . ' for ' . pname($pat) . ' on ' . $when . '. A queue number is assigned at check-in.');
        }
        audit('appointment_created', 'appointment', $res['id'], $a['appt_code'] . ' ' . $when);
        redirect($isRes ? 'my_appointments.php' : 'appointments.php');
    }
    flash('error', $res['msg']);
}
$selectionInvalid = !$isRes && (int) (is_post() ? p('patient_id') : g('patient')) > 0 && !$pat;
if ($selectionInvalid) {
    flash('error', 'That patient profile was not found. Search again and select a patient.');
}
page_start('Book Appointment');
echo '<div class="alert a-warning">' . icon('alert', 16) . ' ' . e(setting('emergency_note')) . '</div>';

if (!$pat && !$isRes) {
    $qs = g('q');
    $list = $qs !== '' ? search_booking_patients($qs) : [];
    echo '<div class="card"><h2>Select a patient</h2><form class="filters" method="get" id="patient-search-form">' . input_field('Search by patient ID, name or mobile', 'q', $qs, 'search', 'id="patient-search-query" autocomplete="off" maxlength="100" autofocus') . '<button class="btn" type="submit"><span class="patient-search-label">Search</span> ' . icon('search', 16) . '</button></form>';
    echo '<p id="patient-search-status" class="muted small" role="status" aria-live="polite" aria-atomic="true">' . ($qs === '' ? 'Enter a patient ID, name, or mobile number to search.' : ($list ? 'Found ' . count($list) . ' matching patient' . (count($list) === 1 ? '' : 's') . '.' : 'No patients matched that search.')) . '</p>';
    echo '<div id="patient-search-results">';
    if ($qs !== '') {
        echo '<ul class="list">';
        foreach ($list as $p) { echo '<li><span>' . e(pname($p)) . ' <span class="muted small">' . e($p['patient_code'] ?: 'No patient ID') . ' · ' . e($p['mobile'] ?: 'No mobile listed') . '</span></span><a class="btn sm" href="' . e(url('book.php?patient=' . (int) $p['id'])) . '">Select patient</a></li>'; }
        if (!$list) { echo '<li class="muted">No match. <a href="' . e(url('patients.php?new=1')) . '">Register a new patient</a></li>'; }
        echo '</ul>';
    }
    echo '</div></div>'; page_end(); exit;
}
if (!$pat) { echo '<div class="card empty">No patient profile found.</div>'; page_end(); exit; }
$win = (int) setting('booking_window_days', 30);
$selSvc = (int) (is_post() ? p('service_id') : g('service'));
$selDate = is_post() ? p('date') : g('date', date('Y-m-d'));
?>
<div class="card"><h2>Book an appointment<?= !$isRes ? ' for ' . e(pname($pat)) : '' ?></h2>
<p class="hint">We only collect what we need to serve you. Your information stays private.</p>
<?php if (!$services): ?><div class="alert a-warning" role="status">No active health services are available to book right now. Please contact the health center.</div></div><?php page_end(); exit; endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int) $pat['id'] ?>">
  <div class="fg">
    <?php $serviceOptions = ['' => 'Select a service…']; foreach ($services as $service) { $serviceOptions[$service['id']] = $service['name']; } ?>
    <?= select_field('Health service', 'service_id', $serviceOptions, $selSvc, 'id="service" required') ?>
    <?= input_field('Preferred date', 'date', $selDate, 'date', 'id="date" required min="' . date('Y-m-d') . '" max="' . date('Y-m-d', strtotime("+$win days")) . '"') ?>
  </div>
  <p class="hint">Up to <?= $win ?> days ahead. Closed days have no time slots.</p>
  <h3 class="fh">Available time slots</h3>
  <div id="slots" class="slots" data-selected-time="<?= e(is_post() ? p('time') : '') ?>" aria-describedby="time-slot-error"></div>
  <p id="slot-status" class="muted small" role="status" aria-live="polite" aria-atomic="true">Choose a service and a date to see available times.</p>
  <small class="field-error" id="time-slot-error" role="alert" aria-live="polite"></small>
  <h3 class="fh">Reason for consultation</h3>
  <?= textarea_field('Briefly describe your concern', 'reason', p('reason'), 3, 'maxlength="500"') ?>
  <button class="btn lg mt">Submit appointment request</button>
</form></div>
<?php page_end();
