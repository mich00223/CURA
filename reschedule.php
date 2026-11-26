<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('appointments.manage');
$a = row('SELECT a.*, s.name AS service, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code FROM appointments a JOIN health_services s ON s.id = a.service_id JOIN patients p ON p.id = a.patient_id WHERE a.id = ?', [(int) (is_post() ? p('id') : g('id'))]);
if (!$a || !in_array($a['status'], ['pending', 'confirmed'], true)) { flash('error', 'This appointment cannot be rescheduled.'); redirect('appointments.php'); }
if (is_post()) {
    $res = book_appointment((int) $a['patient_id'], (int) $a['service_id'], p('date'), p('time'), $a['reason'], $a['source'] === 'online' ? 'online' : 'staff', (int) $u['id'], 'confirmed', (int) $a['id']);
    if ($res['ok']) {
        $new = row('SELECT * FROM appointments WHERE id = ?', [$res['id']]);
        notify_patient((int) $a['patient_id'], 'Appointment rescheduled', 'Your ' . $a['service'] . ' appointment was moved to ' . fmt_date($new['appt_date']) . ' at ' . fmt_time($new['appt_time']) . '.', 'my_appointments.php', true);
        audit('appointment_rescheduled', 'appointment', $a['id'], $a['appt_code'] . ' -> ' . $new['appt_code']);
        flash('success', 'Appointment rescheduled. A new confirmed appointment (' . $new['appt_code'] . ') was created; the old one is kept in history.');
        redirect('appointments.php');
    }
    flash('error', $res['msg']);
}
$win = (int) setting('booking_window_days', 30);
$rescheduleDate = is_post() ? p('date') : g('date', max(date('Y-m-d'), $a['appt_date']));
page_start('Reschedule Appointment');
?>
<div class="card"><h2>Reschedule <?= e($a['appt_code']) ?></h2>
<p><b><?= e(pname($a)) ?></b> · <?= e($a['service']) ?> · currently <?= e(fmt_date($a['appt_date']) . ' ' . fmt_time($a['appt_time'])) ?></p>
<?php if ($a['resched_note']): ?><p class="muted">Resident's note: <?= e($a['resched_note']) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
  <input type="hidden" id="service" value="<?= (int) $a['service_id'] ?>">
  <div class="fg"><?= input_field('New date', 'date', $rescheduleDate, 'date', 'id="date" required min="' . date('Y-m-d') . '" max="' . date('Y-m-d', strtotime("+$win days")) . '"') ?></div>
  <h3 class="fh">Available time slots</h3><div id="slots" class="slots" aria-describedby="time-slot-error"><span class="muted">Pick a date.</span></div>
  <small class="field-error" id="time-slot-error" role="alert" aria-live="polite"></small>
  <div class="actions mt"><button class="btn">Save new schedule</button><a class="btn sec" href="<?= url('appointments.php') ?>">Back</a></div>
</form></div>
<?php page_end();
