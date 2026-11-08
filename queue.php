<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('queue.view');
$role = $u['role'];
if (is_post()) {
    $vid = (int) p('visit');
    $v = row('SELECT v.*, a.status, a.id AS appt_id, a.service_id, s.requires_doctor, p.first_name, p.last_name FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN health_services s ON s.id = a.service_id JOIN patients p ON p.id = v.patient_id WHERE v.id = ?', [$vid]);
    $act = p('action');
    if (!$v) { flash('error', 'Queue entry not found.'); redirect('queue.php'); }
    $aid = (int) $v['appt_id'];
    if ($act === 'start_assessment' && $role === 'nurse' && in_array($v['status'], ['checked_in', 'waiting'], true)) {
        set_status($aid, 'in_assessment', 'Assessment started');
        q('UPDATE visits SET nurse_id = ? WHERE id = ?', [$u['id'], $vid]);
        redirect('vitals.php?visit=' . $vid);
    } elseif ($act === 'forward' && $role === 'nurse' && $v['status'] === 'in_assessment') {
        if (!$v['requires_doctor']) { flash('error', 'This service does not need a doctor. Use "Complete visit" instead.'); }
        elseif (!val('SELECT COUNT(*) FROM vital_signs WHERE visit_id = ?', [$vid])) { flash('error', 'Record the vital signs first before forwarding to the doctor.'); }
        else {
            set_status($aid, 'for_doctor', 'Forwarded to doctor');
            notify_role('doctor', 'Patient ready for consultation', 'Queue #' . $v['queue_no'] . ': ' . pname($v) . ($v['priority'] === 'urgent' ? ' (URGENT)' : ''), 'queue.php');
            flash('success', 'Patient forwarded to the doctor.');
        }
    } elseif ($act === 'complete' && $role === 'nurse' && $v['status'] === 'in_assessment' && !$v['requires_doctor']) {
        set_status($aid, 'completed', 'Visit completed by nurse');
        q('UPDATE visits SET completed_at = NOW() WHERE id = ?', [$vid]);
        notify_patient((int) $v['patient_id'], 'Visit completed', 'Your visit today has been completed. Thank you!', 'my_appointments.php');
        audit('visit_completed', 'visit', $vid, '');
        flash('success', 'Visit completed.');
    } elseif ($act === 'start_consult' && $role === 'doctor' && in_array($v['status'], ['for_doctor', 'in_consultation'], true)) {
        if ($v['status'] === 'for_doctor') { set_status($aid, 'in_consultation', 'Consultation started'); q('UPDATE visits SET doctor_id = ? WHERE id = ?', [$u['id'], $vid]); }
        redirect('consult.php?visit=' . $vid);
    } elseif ($act === 'cancel' && can('queue.checkin') && in_array($v['status'], ['checked_in', 'waiting', 'in_assessment', 'for_doctor'], true)) {
        if (p('reason') === '') { flash('error', 'A reason is required to cancel a visit.'); }
        else {
            set_status($aid, 'cancelled', 'Visit cancelled', p('reason'));
            q('UPDATE visits SET completed_at = NOW() WHERE id = ?', [$vid]);
            audit('visit_cancelled', 'visit', $vid, p('reason'));
            flash('success', 'Visit cancelled.');
        }
    } elseif ($act === 'urgent' && can('queue.checkin')) {
        $new = $v['priority'] === 'urgent' ? 'normal' : 'urgent';
        q('UPDATE visits SET priority = ? WHERE id = ?', [$new, $vid]);
        if ($new === 'urgent') { notify_role('nurse', 'URGENT patient', 'Queue #' . $v['queue_no'] . ': ' . pname($v) . ' needs immediate attention.', 'queue.php'); notify_role('doctor', 'URGENT patient', 'Queue #' . $v['queue_no'] . ': ' . pname($v) . ' flagged urgent.', 'queue.php'); }
        audit('visit_priority', 'visit', $vid, $new);
    } elseif ($act === 'waiting' && can('queue.checkin') && in_array($v['status'], ['checked_in', 'in_assessment'], true)) {
        set_status($aid, 'waiting', 'Returned to waiting area');
    } else {
        flash('error', 'That action is not available right now.');
    }
    redirect('queue.php');
}
$queue = rows("SELECT v.*, a.status, a.id AS appt_id, a.source, a.reason, s.name AS service, s.requires_doctor, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, n.first_name AS n_first, n.last_name AS n_last, d.first_name AS d_first, d.last_name AS d_last FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN health_services s ON s.id = a.service_id JOIN patients p ON p.id = v.patient_id LEFT JOIN users n ON n.id = v.nurse_id LEFT JOIN users d ON d.id = v.doctor_id WHERE v.visit_date = CURDATE() AND a.status IN ('checked_in','waiting','in_assessment','for_doctor','in_consultation') ORDER BY v.priority = 'urgent' DESC, v.queue_no");
$expected = rows("SELECT a.*, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, s.name AS service FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN health_services s ON s.id = a.service_id WHERE a.appt_date = CURDATE() AND a.status IN ('pending','confirmed') ORDER BY a.appt_time");
$done = rows("SELECT v.queue_no, a.status, p.first_name, p.middle_name, p.last_name, p.suffix, s.name AS service, v.completed_at FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN patients p ON p.id = v.patient_id JOIN health_services s ON s.id = a.service_id WHERE v.visit_date = CURDATE() AND a.status IN ('completed','cancelled') ORDER BY v.completed_at DESC LIMIT 15");
page_start('Patient Queue', ['refresh' => true]);
echo '<div class="alert a-info">Today · ' . e(date('l, F j, Y')) . ' · ' . count($queue) . ' in the active queue. Urgent cases are listed first. This page refreshes automatically.</div>';
if (can('queue.checkin')) { echo '<p><a class="btn" href="' . url('walkin.php') . '">' . icon('plus', 16) . ' Register walk-in</a></p>'; }
echo '<div class="card"><h2>Active queue</h2><div class="tw"><table><thead><tr><th>Q#</th><th>Patient</th><th>Appointment type</th><th>Arrival</th><th>Status</th><th>Nurse</th><th>Doctor</th><th>Actions</th></tr></thead><tbody>';
foreach ($queue as $r) {
    $hid = csrf_field() . '<input type="hidden" name="visit" value="' . $r['id'] . '">';
    echo '<tr class="' . ($r['priority'] === 'urgent' ? 'urgent' : '') . '"><td class="qno">' . (int) $r['queue_no'] . '</td><td><a href="' . url('patient.php?id=' . $r['patient_id']) . '">' . e(pname($r)) . '</a>' . ($r['priority'] === 'urgent' ? ' <span class="badge b-bad">URGENT</span>' : '') . '<div class="muted small">' . e($r['patient_code']) . '</div></td>';
    echo '<td>' . e($r['service']) . '<div class="muted small">' . ($r['source'] === 'walkin' ? 'Walk-in' : 'Appointment') . '</div></td><td class="nowrap">' . e(fmt_time($r['arrived_at'])) . '</td><td>' . status_badge($r['status']) . '</td>';
    echo '<td class="small">' . e(trim(($r['n_first'] ?? '') . ' ' . ($r['n_last'] ?? '')) ?: '—') . '</td><td class="small">' . e(trim(($r['d_first'] ?? '') . ' ' . ($r['d_last'] ?? '')) ?: '—') . '</td><td><div class="actions">';
    if ($role === 'nurse') {
        if (in_array($r['status'], ['checked_in', 'waiting'], true)) { echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="start_assessment"><button class="btn sm">Start assessment</button></form>'; }
        if ($r['status'] === 'in_assessment') {
            echo '<a class="btn sec sm" href="' . url('vitals.php?visit=' . $r['id']) . '">Vital signs</a>';
            if ($r['requires_doctor']) { echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="forward"><button class="btn ok sm">Forward to doctor</button></form>'; }
            else { echo '<form method="post" data-confirm="Complete this visit?">' . $hid . '<input type="hidden" name="action" value="complete"><button class="btn ok sm">Complete visit</button></form>'; }
        }
    }
    if ($role === 'doctor' && in_array($r['status'], ['for_doctor', 'in_consultation'], true)) { echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="start_consult"><button class="btn sm">' . ($r['status'] === 'for_doctor' ? 'Start consultation' : 'Continue') . '</button></form>'; }
    if ($role === 'super_admin' || $role === 'doctor') { if (in_array($r['status'], ['in_assessment', 'for_doctor', 'in_consultation'], true)) { echo '<a class="btn sec sm" href="' . url('vitals.php?visit=' . $r['id']) . '">Vitals</a>'; } }
    if (can('queue.checkin')) {
        echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="urgent"><button class="btn sec sm">' . ($r['priority'] === 'urgent' ? 'Remove urgent' : 'Flag urgent') . '</button></form>';
        if (in_array($r['status'], ['checked_in', 'in_assessment'], true)) { echo '<form method="post">' . $hid . '<input type="hidden" name="action" value="waiting"><button class="btn sec sm">Back to waiting</button></form>'; }
        if ($r['status'] !== 'in_consultation') { echo '<details><summary>Cancel</summary><form method="post" data-confirm="Cancel this visit?">' . $hid . '<input type="hidden" name="action" value="cancel"><input name="reason" placeholder="Reason" required><button class="btn danger sm">Cancel visit</button></form></details>'; }
    }
    echo '</div></td></tr>';
}
if (!$queue) { echo empty_row(8, 'No patients in the queue right now.'); }
echo '</tbody></table></div></div>';
echo '<div class="grid g2"><div class="card"><h2>Expected today (not yet arrived)</h2><div class="tw"><table><thead><tr><th>Time</th><th>Patient</th><th>Service</th><th>Status</th><th></th></tr></thead><tbody>';
foreach ($expected as $a) {
    echo '<tr><td class="nowrap">' . e(fmt_time($a['appt_time'])) . '</td><td>' . e(pname($a)) . '<div class="muted small">' . e($a['patient_code']) . '</div></td><td>' . e($a['service']) . '</td><td>' . status_badge($a['status']) . '</td><td>';
    if (can('queue.checkin')) { echo '<form method="post" action="' . url('appointments.php') . '">' . csrf_field() . '<input type="hidden" name="id" value="' . $a['id'] . '"><input type="hidden" name="action" value="checkin"><button class="btn sm">Check in</button></form>'; }
    echo '</td></tr>';
}
if (!$expected) { echo empty_row(5, 'Nobody else is expected today.'); }
echo '</tbody></table></div></div><div class="card"><h2>Finished today</h2><ul class="list">';
foreach ($done as $d) { echo '<li><span>#' . (int) $d['queue_no'] . ' ' . e(pname($d)) . ' <span class="muted small">' . e($d['service']) . '</span></span>' . status_badge($d['status']) . '</li>'; }
if (!$done) { echo '<li class="muted">No finished visits yet.</li>'; }
echo '</ul></div></div>';
page_end();
