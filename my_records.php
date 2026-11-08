<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role('resident');
$pat = patient_for_user((int) $u['id']);   // residents can only ever see their own patient record
if (!$pat) { redirect('dashboard.php'); }
$pid = (int) $pat['id'];
$cid = (int) g('c');
page_start('My Health Records');
if ($cid) {
    $c = row("SELECT c.*, d.first_name, d.last_name FROM consultations c JOIN users d ON d.id = c.doctor_id WHERE c.id = ? AND c.patient_id = ? AND c.status = 'final'", [$cid, $pid]);
    if (!$c) { echo '<div class="card empty"><h2>Record not found</h2><a class="btn" href="' . url('my_records.php') . '">Back</a></div>'; page_end(); exit; }
    audit('resident_view_consultation', 'consultation', $cid, '');
    echo '<p><a href="' . url('my_records.php') . '">← Back to my records</a></p><div class="card"><h2>Consultation on ' . e(fmt_date($c['finalized_at'])) . ' <span class="muted small">Dr. ' . e($c['first_name'] . ' ' . $c['last_name']) . '</span></h2><dl class="kv"><dt>Reason</dt><dd>' . nl2br(e((string) $c['chief_complaint'])) . '</dd>';
    echo '<dt>Diagnosis</dt><dd>' . e(implode('; ', array_column(rows('SELECT description FROM diagnoses WHERE consultation_id = ?', [$cid]), 'description')) ?: '—') . '</dd><dt>Treatment plan</dt><dd>' . nl2br(e((string) $c['treatment_plan'] ?: '—')) . '</dd><dt>Doctor\'s instructions</dt><dd>' . nl2br(e((string) $c['followup_instructions'] ?: '—')) . '</dd></dl></div>';
    echo '<div class="card"><h2>Prescription</h2><div class="tw"><table><thead><tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th><th>Quantity</th><th>Given</th></tr></thead><tbody>';
    $rx = rows('SELECT pi.* FROM prescription_items pi JOIN prescriptions p ON p.id = pi.prescription_id WHERE p.consultation_id = ? AND p.patient_id = ?', [$cid, $pid]);
    foreach ($rx as $r) { echo '<tr><td>' . e($r['medicine_name']) . '</td><td>' . e($r['dosage']) . '</td><td>' . e($r['frequency']) . '</td><td>' . e($r['duration']) . '</td><td>' . e((string) $r['instructions']) . '</td><td>' . (int) $r['quantity'] . '</td><td>' . (int) $r['qty_dispensed'] . '</td></tr>'; }
    if (!$rx) { echo empty_row(7, 'No medicines were prescribed.'); }
    echo '</tbody></table></div></div>';
    page_end(); exit;
}
$cons = rows("SELECT c.id, c.finalized_at, d.first_name, d.last_name, (SELECT GROUP_CONCAT(description SEPARATOR '; ') FROM diagnoses x WHERE x.consultation_id = c.id) AS dx FROM consultations c JOIN users d ON d.id = c.doctor_id WHERE c.patient_id = ? AND c.status = 'final' ORDER BY c.finalized_at DESC", [$pid]);
audit('resident_view_records', 'patient', $pid, '');
echo '<div class="grid g2 mb"><div class="card"><h2>My information</h2><dl class="kv"><dt>Patient ID</dt><dd><b>' . e($pat['patient_code']) . '</b></dd><dt>Allergies</dt><dd>' . e($pat['allergies'] ?: 'None recorded') . '</dd><dt>Conditions</dt><dd>' . e($pat['medical_conditions'] ?: 'None recorded') . '</dd></dl></div>';
echo '<div class="card"><h2>Follow-up schedule</h2><ul class="list">';
foreach (rows('SELECT f.recommended_date, a.appt_date, a.appt_time, a.status FROM follow_ups f LEFT JOIN appointments a ON a.id = f.appointment_id WHERE f.patient_id = ? AND f.recommended_date >= CURDATE() ORDER BY f.recommended_date', [$pid]) as $f) { echo '<li><span>' . e(fmt_date($f['recommended_date'])) . ($f['appt_time'] ? ' at ' . e(fmt_time($f['appt_time'])) : '') . '</span>' . ($f['status'] ? status_badge($f['status']) : '<a class="btn sm" href="' . url('book.php') . '">Book</a>') . '</li>'; }
echo '</ul></div></div>';
echo '<div class="card"><h2>Consultation history</h2><div class="tw"><table><thead><tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th></th></tr></thead><tbody>';
foreach ($cons as $c) { echo '<tr><td class="nowrap">' . e(fmt_date($c['finalized_at'])) . '</td><td>Dr. ' . e($c['first_name'] . ' ' . $c['last_name']) . '</td><td>' . e((string) $c['dx'] ?: '—') . '</td><td><a class="btn sm" href="' . url('my_records.php?c=' . $c['id']) . '">View details & prescription</a></td></tr>'; }
if (!$cons) { echo empty_row(4, 'No finalized consultations yet.'); }
echo '</tbody></table></div></div>';
echo '<div class="card"><h2>Vital signs history</h2><div class="tw"><table><thead><tr><th>Date</th><th>BP</th><th>Temp</th><th>Pulse</th><th>Weight</th><th>BMI</th></tr></thead><tbody>';
$vs = rows('SELECT * FROM vital_signs WHERE patient_id = ? ORDER BY id DESC LIMIT 15', [$pid]);
foreach ($vs as $r) { echo '<tr><td class="nowrap">' . e(fmt_dt($r['recorded_at'])) . '</td><td>' . ($r['bp_systolic'] ? (int) $r['bp_systolic'] . '/' . (int) $r['bp_diastolic'] : '—') . '</td><td>' . e($r['temperature'] ?? '—') . '</td><td>' . e($r['pulse'] ?? '—') . '</td><td>' . e($r['weight_kg'] ?? '—') . '</td><td>' . e($r['bmi'] ?? '—') . '</td></tr>'; }
if (!$vs) { echo empty_row(6, 'No vital signs recorded yet.'); }
echo '</tbody></table></div></div>';
page_end();
