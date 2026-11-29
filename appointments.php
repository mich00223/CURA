<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('appointments.view');
$manage = can('appointments.manage');
if (is_post()) {
    $id = (int) p('id');
    $a = row('SELECT a.*, s.name AS service, s.assigned_user_id AS svc_staff FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.id = ?', [$id]);
    $act = p('action');
    if (!$a) { flash('error', 'Appointment not found.'); }
    elseif ($act === 'checkin' && can('queue.checkin')) {
        [$ok, $msg] = check_in($id, p('urgent') ? 'urgent' : 'normal');
        flash($ok ? 'success' : 'error', $msg);
    } elseif (!$manage) {
        flash('error', 'You are not allowed to do that.');
    } elseif ($act === 'confirm' && $a['status'] === 'pending') {
        q('UPDATE appointments SET assigned_user_id = ?, resched_requested = 0 WHERE id = ?', [$a['svc_staff'] ?: $u['id'], $id]);
        if (!set_status($id, 'confirmed', 'Confirmed by staff')) { flash('error', 'That status transition is not allowed.'); redirect('appointments.php'); }
        notify_patient((int) $a['patient_id'], 'Appointment confirmed', 'Your ' . $a['service'] . ' appointment on ' . fmt_date($a['appt_date']) . ' at ' . fmt_time($a['appt_time']) . ' is confirmed.', 'my_appointments.php', true);
        audit('appointment_confirmed', 'appointment', $id, $a['appt_code']);
        flash('success', 'Appointment confirmed.');
    } elseif ($act === 'cancel' && in_array($a['status'], ['pending', 'confirmed'], true)) {
        $reason = p('reason');
        if ($reason === '') { flash('error', 'A cancellation reason is required.'); }
        else {
            set_status($id, 'cancelled', 'Cancelled by staff', $reason);
            notify_patient((int) $a['patient_id'], 'Appointment cancelled', 'Your appointment on ' . fmt_date($a['appt_date']) . ' was cancelled by the health center. Reason: ' . $reason, 'my_appointments.php', true);
            audit('appointment_cancelled', 'appointment', $id, 'By staff: ' . $reason);
            flash('success', 'Appointment cancelled.');
        }
    } elseif ($act === 'noshow' && in_array($a['status'], ['pending', 'confirmed'], true)) {
        set_status($id, 'no_show', 'Marked as no-show');
        audit('appointment_noshow', 'appointment', $id, $a['appt_code']);
        flash('success', 'Marked as no-show.');
    } else {
        flash('error', 'That action is not available for this appointment.');
    }
    redirect('appointments.php?' . http_build_query(array_filter(['status' => p('f_status'), 'from' => p('f_from'), 'to' => p('f_to'), 'q' => p('f_q')])));
}
$status = g('status'); $from = g('from'); $to = g('to'); $qs = g('q');
if ($from === '' && $to === '' && $status === '' && $qs === '') { $from = date('Y-m-d'); $to = date('Y-m-d', strtotime('+30 days')); }
$w = ['1=1']; $pr = [];
if ($status !== '' && isset(STATUS_LABELS[$status])) { $w[] = 'a.status = ?'; $pr[] = $status; }
if ($from !== '') { $w[] = 'a.appt_date >= ?'; $pr[] = $from; }
if ($to !== '') { $w[] = 'a.appt_date <= ?'; $pr[] = $to; }
if ($qs !== '') { $w[] = "(p.patient_code LIKE ? OR a.appt_code LIKE ? OR CONCAT(p.first_name,' ',p.last_name) LIKE ? OR p.mobile LIKE ?)"; $l = '%' . $qs . '%'; array_push($pr, $l, $l, $l, $l); }
$list = rows("SELECT a.*, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, s.name AS service, st.first_name AS st_first, st.last_name AS st_last FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN health_services s ON s.id = a.service_id LEFT JOIN users st ON st.id = a.assigned_user_id WHERE " . implode(' AND ', $w) . " ORDER BY a.appt_date, a.appt_time LIMIT 300", $pr);
page_start('Appointments');
$st = ['' => 'All statuses'] + STATUS_LABELS;
?>
<div class="card"><form class="filters" method="get">
  <?= input_field('Search', 'q', $qs, 'text', 'placeholder="Name, patient ID, mobile, APT code"') ?>
  <?= select_field('Status', 'status', $st, $status) ?>
  <?= input_field('From', 'from', $from, 'date') ?><?= input_field('To', 'to', $to, 'date') ?>
  <button class="btn"><?= icon('search', 16) ?> Filter</button><a class="btn sec" href="<?= url('appointments.php') ?>">Reset</a>
  <?php if ($manage): ?><a class="btn" style="margin-left:auto" href="<?= url('book.php') ?>"><?= icon('plus', 16) ?> Book for a patient</a><?php endif; ?>
</form>
<div class="tw"><table><thead><tr><th>ID</th><th>Patient</th><th>Service</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th><th>Assigned</th><th>Created</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $a):
    $today = $a['appt_date'] === date('Y-m-d'); $open = in_array($a['status'], ['pending', 'confirmed'], true); ?>
<tr>
  <td class="nowrap"><?= e($a['appt_code']) ?><div class="muted small"><?= e($a['source']) ?></div></td>
  <td><a href="<?= url('patient.php?id=' . $a['patient_id']) ?>"><?= e(pname($a)) ?></a><div class="muted small"><?= e($a['patient_code']) ?></div></td>
  <td><?= e($a['service']) ?></td><td class="nowrap"><?= e(fmt_date($a['appt_date'])) ?></td><td class="nowrap"><?= e(fmt_time($a['appt_time'])) ?></td>
  <td style="max-width:220px"><?= e(mb_substr($a['reason'], 0, 80)) ?></td>
  <td><?= status_badge($a['status']) ?><?php if ($a['cancel_reason']): ?><div class="muted small"><?= e($a['cancel_reason']) ?></div><?php endif; ?><?php if ($a['resched_requested']): ?><div class="badge b-warn">Resched requested</div><div class="muted small"><?= e($a['resched_note']) ?></div><?php endif; ?></td>
  <td class="small"><?= e(trim(($a['st_first'] ?? '') . ' ' . ($a['st_last'] ?? '')) ?: '—') ?></td>
  <td class="small nowrap"><?= e(fmt_dt($a['created_at'])) ?></td>
  <td><div class="actions">
  <?php $hid = csrf_field() . '<input type="hidden" name="id" value="' . $a['id'] . '"><input type="hidden" name="f_status" value="' . e($status) . '"><input type="hidden" name="f_from" value="' . e($_GET['from'] ?? '') . '"><input type="hidden" name="f_to" value="' . e($_GET['to'] ?? '') . '"><input type="hidden" name="f_q" value="' . e($qs) . '">'; ?>
  <?php if ($manage && $a['status'] === 'pending'): ?><form method="post"><?= $hid ?><input type="hidden" name="action" value="confirm"><button class="btn ok sm">Confirm</button></form><?php endif; ?>
  <?php if ($open && $today && can('queue.checkin')): ?><form method="post"><?= $hid ?><input type="hidden" name="action" value="checkin"><button class="btn sm">Check in</button></form>
     <form method="post" data-confirm="Check in as URGENT?"><?= $hid ?><input type="hidden" name="action" value="checkin"><input type="hidden" name="urgent" value="1"><button class="btn danger sm">Urgent</button></form><?php endif; ?>
  <?php if ($manage && $open): ?><a class="btn sec sm" href="<?= url('reschedule.php?id=' . $a['id']) ?>">Reschedule</a>
     <details><summary>Cancel</summary><form method="post" data-confirm="Cancel this appointment?"><?= $hid ?><input type="hidden" name="action" value="cancel"><input name="reason" placeholder="Reason (required)" required><button class="btn danger sm">Cancel</button></form></details>
     <?php if (strtotime($a['appt_date'] . ' ' . $a['appt_time']) < time()): ?><form method="post" data-confirm="Mark as no-show?"><?= $hid ?><input type="hidden" name="action" value="noshow"><button class="btn sec sm">No-show</button></form><?php endif; ?>
  <?php endif; ?>
  </div></td>
</tr>
<?php endforeach; if (!$list) { echo empty_row(10, 'No appointments match your filters.'); } ?>
</tbody></table></div></div>
<?php page_end();
