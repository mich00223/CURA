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
    $pat = $pid ? row('SELECT * FROM patients WHERE id = ? AND is_active = 1', [$pid]) : null;
}
$services = rows('SELECT * FROM health_services WHERE is_active = 1 ORDER BY name');

if ($pat && is_post()) {
    $res = book_appointment((int) $pat['id'], (int) p('service_id'), p('date'), p('time'), p('reason'), $isRes ? 'online' : 'staff', (int) $u['id'], $isRes ? 'pending' : 'confirmed');
    if ($res['ok']) {
        $a = row('SELECT a.*, s.name AS service FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.id = ?', [$res['id']]);
        $when = fmt_date($a['appt_date']) . ' at ' . fmt_time($a['appt_time']);
        if ($isRes) {
            notify((int) $u['id'], 'Appointment submitted', $a['service'] . ' on ' . $when . ' is waiting for confirmation.', 'my_appointments.php');
            notify_role('receptionist', 'New appointment request', pname($pat) . ' — ' . $a['service'] . ', ' . $when, 'appointments.php?status=pending');
            notify_role('super_admin', 'New appointment request', pname($pat) . ' — ' . $a['service'] . ', ' . $when, 'appointments.php?status=pending');
            flash('success', 'Your appointment request was submitted. You will be notified once the health center confirms it.');
        } else {
            notify_patient((int) $pat['id'], 'Appointment confirmed', 'Your appointment on ' . $when . ' is confirmed.', 'my_appointments.php', true);
            flash('success', 'Appointment booked and confirmed for ' . pname($pat) . '.');
        }
        audit('appointment_created', 'appointment', $res['id'], $a['appt_code'] . ' ' . $when);
        redirect($isRes ? 'my_appointments.php' : 'appointments.php');
    }
    flash('error', $res['msg']);
}
page_start('Book Appointment');
echo '<div class="alert a-warning">' . icon('alert', 16) . ' ' . e(setting('emergency_note')) . '</div>';

if (!$pat && !$isRes) {
    $qs = g('q');
    echo '<div class="card"><h2>Select a patient</h2><form class="filters" method="get">' . input_field('Search by patient ID, name or mobile', 'q', $qs, 'text', 'required autofocus') . '<button class="btn">' . icon('search', 16) . ' Search</button></form>';
    if ($qs !== '') {
        $like = '%' . $qs . '%';
        $list = rows("SELECT * FROM patients WHERE is_active = 1 AND (patient_code LIKE ? OR mobile LIKE ? OR CONCAT(first_name,' ',last_name) LIKE ? OR CONCAT(last_name,' ',first_name) LIKE ?) ORDER BY last_name LIMIT 20", [$like, $like, $like, $like]);
        echo '<ul class="list">';
        foreach ($list as $p) { echo '<li><span>' . e(pname($p)) . ' <span class="muted small">' . e($p['patient_code']) . ' · ' . e($p['mobile']) . '</span></span><a class="btn sm" href="' . url('book.php?patient=' . $p['id']) . '">Book for this patient</a></li>'; }
        if (!$list) { echo '<li class="muted">No match. <a href="' . url('patients.php?new=1') . '">Register a new patient</a></li>'; }
        echo '</ul>';
    }
    echo '</div>'; page_end(); exit;
}
if (!$pat) { echo '<div class="card empty">No patient profile found.</div>'; page_end(); exit; }
$win = (int) setting('booking_window_days', 30);
$selSvc = (int) (is_post() ? p('service_id') : g('service'));
?>
<div class="card"><h2>Book an appointment<?= !$isRes ? ' for ' . e(pname($pat)) : '' ?></h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int) $pat['id'] ?>">
  <div class="fg">
    <label class="f"><span>1. Health service *</span><select name="service_id" id="service" required><option value="">Select a service…</option>
      <?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>" <?= $selSvc === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>2. Preferred date *</span><input type="date" name="date" id="date" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime("+$win days")) ?>" value="<?= e(p('date')) ?>"><div class="hint">Up to <?= $win ?> days ahead. Closed days have no time slots.</div></label>
  </div>
  <h3 class="fh">3. Available time slots</h3>
  <div id="slots" class="slots"><span class="muted">Choose a service and a date to see available times.</span></div>
  <h3 class="fh">4. Reason for consultation</h3>
  <?= textarea_field('Briefly describe your concern *', 'reason', p('reason'), 3, 'required maxlength="500"') ?>
  <button class="btn lg mt">Submit appointment request</button>
</form></div>
<?php page_end();
