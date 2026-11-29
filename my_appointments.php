<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('resident');
$pat = patient_for_user((int) $u['id']);
if (!$pat) { redirect('dashboard.php'); }
if (is_post()) {
    $a = row('SELECT * FROM appointments WHERE id = ? AND patient_id = ?', [(int) p('id'), $pat['id']]);   // can only touch own appointments
    if (!$a) { flash('error', 'Appointment not found.'); redirect('my_appointments.php'); }
    $hours = (int) setting('cancel_hours_before', 2);
    $ok = strtotime($a['appt_date'] . ' ' . $a['appt_time']) - time() >= $hours * 3600;
    if (p('action') === 'cancel') {
        if (!in_array($a['status'], ['pending', 'confirmed'], true)) { flash('error', 'This appointment can no longer be cancelled.'); }
        elseif (!$ok) { flash('error', 'Appointments can only be cancelled at least ' . $hours . ' hour(s) before the scheduled time. Please call the health center.'); }
        else {
            $reason = p('reason') ?: 'Cancelled by resident';
            if (!set_status((int) $a['id'], 'cancelled', 'Cancelled by resident', $reason, (int) $u['id'])) {
                flash('error', 'This appointment can no longer be cancelled.');
                redirect('my_appointments.php');
            }
            notify_role('receptionist', 'Appointment cancelled', pname($pat) . ' cancelled ' . $a['appt_code'], 'appointments.php');
            audit('appointment_cancelled', 'appointment', $a['id'], 'By resident: ' . $reason);
            flash('success', 'Your appointment was cancelled.');
        }
    } elseif (p('action') === 'resched') {
        if (!in_array($a['status'], ['pending', 'confirmed'], true)) { flash('error', 'Rescheduling cannot be requested for this appointment.'); }
        else {
            q('UPDATE appointments SET resched_requested = 1, resched_note = ? WHERE id = ?', [mb_substr(p('note'), 0, 250) ?: 'Resident requests a new schedule', $a['id']]);
            notify_role('receptionist', 'Reschedule requested', pname($pat) . ' asked to reschedule ' . $a['appt_code'], 'appointments.php');
            flash('success', 'Reschedule request sent. The health center will contact you with a new schedule.');
        }
    }
    redirect('my_appointments.php');
}
$list = rows('SELECT a.*, s.name AS service FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.patient_id = ? ORDER BY a.appt_date DESC, a.appt_time DESC', [$pat['id']]);
page_start('My Appointments');
echo '<div class="card"><h2>Appointment history <a class="btn sm" href="' . url('book.php') . '">' . icon('plus', 14) . ' Book new</a></h2><div class="tw"><table><thead><tr><th>ID</th><th>Service</th><th>Date</th><th>Time</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
foreach ($list as $a) {
    echo '<tr><td class="nowrap">' . e($a['appt_code']) . '</td><td>' . e($a['service']) . '<div class="muted small">' . e(mb_substr($a['reason'], 0, 60)) . '</div></td><td class="nowrap">' . e(fmt_date($a['appt_date'])) . '</td><td class="nowrap">' . e(fmt_time($a['appt_time'])) . '</td><td>' . status_badge($a['status']) . ($a['cancel_reason'] ? '<div class="muted small">' . e($a['cancel_reason']) . '</div>' : '') . ($a['resched_requested'] ? '<div class="small">Reschedule requested</div>' : '') . '</td><td><div class="actions">';
    if (in_array($a['status'], ['pending', 'confirmed'], true)) {
        echo '<details><summary>Cancel</summary><form method="post" data-confirm="Cancel this appointment?">' . csrf_field() . '<input type="hidden" name="id" value="' . $a['id'] . '"><input type="hidden" name="action" value="cancel"><input name="reason" placeholder="Reason" required><button class="btn danger sm">Cancel</button></form></details>';
        if (!$a['resched_requested']) { echo '<details><summary>Request reschedule</summary><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . $a['id'] . '"><input type="hidden" name="action" value="resched"><input name="note" placeholder="Preferred day/time" required><button class="btn sm">Send</button></form></details>'; }
    }
    echo '</div></td></tr>';
}
if (!$list) { echo empty_row(6, 'You have no appointments yet.'); }
echo '</tbody></table></div></div>';
page_end();
