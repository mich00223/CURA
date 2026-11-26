<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('patients.view');
$id = (int) (is_post() ? p('id') : g('id'));
$pat = row('SELECT * FROM patients WHERE id = ?', [$id]);
if (!$pat) { flash('error', 'Patient not found.'); redirect('patients.php'); }
$med = can('patients.medical');
$canEdit = can('patients.edit');
$canClin = can('patients.clinical');
if (is_post() && ($canEdit || $canClin)) {
    $err = [];
    if ($canEdit) {
        $d = DateTime::createFromFormat('Y-m-d', p('birth_date'));
        if (p('first_name') === '' || p('last_name') === '') { $err[] = 'Name is required.'; }
        if (!$d || $d->format('Y-m-d') !== p('birth_date') || p('birth_date') > date('Y-m-d')) { $err[] = 'Enter a valid date of birth.'; }
        if (!in_array(p('sex'), ['male', 'female'], true)) { $err[] = 'Select the sex.'; }
        if (p('address') === '' || p('barangay') === '') { $err[] = 'Address and barangay are required.'; }
        if (p('email') !== '' && !filter_var(p('email'), FILTER_VALIDATE_EMAIL)) { $err[] = 'Email is not valid.'; }
        $mobile = $pat['mobile'];
        if (!$pat['user_id']) { $mobile = p('mobile') !== '' ? norm_mobile(p('mobile')) : null; if (p('mobile') !== '' && !$mobile) { $err[] = 'Mobile number is not valid.'; } }
    }
    if (!$err) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            if ($canEdit) {
                q('UPDATE patients SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?, birth_date = ?, sex = ?, mobile = ?, email = ?, address = ?, purok = ?, barangay = ?, civil_status = ?, emergency_name = ?, emergency_mobile = ?, emergency_relation = ? WHERE id = ?',
                    [p('first_name'), p('middle_name') ?: null, p('last_name'), p('suffix') ?: null, p('birth_date'), p('sex'), $mobile, p('email') ?: null, p('address'), p('purok') ?: null, p('barangay'), p('civil_status') ?: null, p('emergency_name') ?: null, p('emergency_mobile') ?: null, p('emergency_relation') ?: null, $id]);
                if ($pat['user_id']) { q('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?, email = ? WHERE id = ?', [p('first_name'), p('middle_name') ?: null, p('last_name'), p('suffix') ?: null, p('email') ? strtolower(p('email')) : null, $pat['user_id']]); }
            }
            if ($canClin && isset($_POST['allergies'])) { q('UPDATE patients SET allergies = ?, medical_conditions = ?, current_medications = ? WHERE id = ?', [p('allergies') ?: null, p('medical_conditions') ?: null, p('current_medications') ?: null, $id]); }
            $pdo->commit();
            audit('patient_updated', 'patient', $id, 'Fields changed by ' . $u['role']);
            flash('success', 'Patient information updated.');
        } catch (PDOException $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } flash('error', 'That email is already used by another account.'); }
    } else { foreach ($err as $m) { flash('error', $m); } }
    redirect('patient.php?id=' . $id . '&tab=edit');
}
$tab = g('tab', 'overview');
$tabs = ['overview' => 'Overview', 'appointments' => 'Appointments'];
if ($med) { $tabs += ['consultations' => 'Consultations', 'vitals' => 'Vital signs', 'prescriptions' => 'Prescriptions', 'followups' => 'Follow-ups & referrals']; }
if ($canEdit || $canClin) { $tabs['edit'] = 'Edit'; }
if (!isset($tabs[$tab])) { $tab = 'overview'; }
if ($med) { audit('view_patient_record', 'patient', $id, 'Tab: ' . $tab); }
page_start('Patient Record');
?>
<div class="card"><div class="card-h"><div><h2><?= e(pname($pat)) ?> <span class="pill"><?= e($pat['patient_code']) ?></span></h2><div class="muted"><?= age_of($pat['birth_date']) ?> y/o · <?= e(ucfirst($pat['sex'])) ?> · <?= e($pat['mobile'] ?: 'no mobile') ?> · <?= $pat['user_id'] ? 'Online account' : 'Walk-in record (no online account)' ?></div></div>
<div class="actions"><?php if (can('appointments.manage')): ?><a class="btn sm" href="<?= url('book.php?patient=' . $id) ?>">Book appointment</a><?php endif; ?><?php if (can('queue.checkin')): ?><a class="btn sec sm" href="<?= url('walkin.php?patient=' . $id) ?>">Register walk-in</a><?php endif; ?></div></div>
<?php if ($med && ($pat['allergies'])): ?><div class="flagbox sev"><b>Allergies:</b> <?= e($pat['allergies']) ?></div><?php endif; ?></div>
<div class="tabs"><?php foreach ($tabs as $k => $l): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= url('patient.php?id=' . $id . '&tab=' . $k) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<?php
if ($tab === 'overview') {
    echo '<div class="grid g2"><div class="card"><h2>Personal information</h2><dl class="kv"><dt>Birth date</dt><dd>' . e(fmt_date($pat['birth_date'])) . '</dd><dt>Civil status</dt><dd>' . e(ucfirst(str_replace('_', '-', (string) $pat['civil_status'])) ?: '—') . '</dd><dt>Mobile</dt><dd>' . e($pat['mobile'] ?: '—') . '</dd><dt>Email</dt><dd>' . e($pat['email'] ?: '—') . '</dd><dt>Address</dt><dd>' . e($pat['address'] . ', ' . ($pat['purok'] ? $pat['purok'] . ', ' : '') . $pat['barangay']) . '</dd></dl></div>';
    echo '<div class="card"><h2>Emergency contact</h2><dl class="kv"><dt>Name</dt><dd>' . e($pat['emergency_name'] ?: '—') . '</dd><dt>Number</dt><dd>' . e($pat['emergency_mobile'] ?: '—') . '</dd><dt>Relationship</dt><dd>' . e($pat['emergency_relation'] ?: '—') . '</dd></dl></div></div>';
    if ($med) { echo '<div class="card"><h2>Medical background</h2><dl class="kv"><dt>Allergies</dt><dd>' . e($pat['allergies'] ?: 'None recorded') . '</dd><dt>Medical conditions</dt><dd>' . e($pat['medical_conditions'] ?: 'None recorded') . '</dd><dt>Current medications</dt><dd>' . e($pat['current_medications'] ?: 'None recorded') . '</dd></dl></div>'; }
    else { echo '<div class="alert a-info">Medical information is restricted to doctors, nurses and the Super Admin.</div>'; }
} elseif ($tab === 'appointments') {
    echo '<div class="card"><div class="tw"><table><thead><tr><th>ID</th><th>Service</th><th>Date</th><th>Time</th><th>Status</th><th>Source</th></tr></thead><tbody>';
    $l = rows('SELECT a.*, s.name AS service FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.patient_id = ? ORDER BY a.appt_date DESC, a.appt_time DESC', [$id]);
    foreach ($l as $a) { echo '<tr><td>' . e($a['appt_code']) . '</td><td>' . e($a['service']) . '</td><td>' . e(fmt_date($a['appt_date'])) . '</td><td>' . e(fmt_time($a['appt_time'])) . '</td><td>' . status_badge($a['status']) . '</td><td>' . e($a['source']) . '</td></tr>'; }
    if (!$l) { echo empty_row(6, 'No appointments.'); }
    echo '</tbody></table></div></div>';
} elseif ($tab === 'consultations' && $med) {
    echo '<div class="card"><div class="tw"><table><thead><tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Treatment plan</th><th></th></tr></thead><tbody>';
    $l = rows("SELECT c.*, d.first_name, d.last_name, (SELECT GROUP_CONCAT(description SEPARATOR '; ') FROM diagnoses x WHERE x.consultation_id = c.id) AS dx FROM consultations c JOIN users d ON d.id = c.doctor_id WHERE c.patient_id = ? ORDER BY c.started_at DESC", [$id]);
    foreach ($l as $c) { echo '<tr><td class="nowrap">' . e(fmt_dt($c['finalized_at'] ?: $c['started_at'])) . ($c['status'] === 'draft' ? ' <span class="badge b-warn">Draft</span>' : '') . '</td><td>Dr. ' . e($c['first_name'] . ' ' . $c['last_name']) . '</td><td>' . e((string) $c['dx'] ?: '—') . '</td><td>' . e(mb_substr((string) $c['treatment_plan'], 0, 100)) . '</td><td><a class="btn sm" href="' . url('consult.php?visit=' . $c['visit_id']) . '">Open</a></td></tr>'; }
    if (!$l) { echo empty_row(5, 'No consultations yet.'); }
    echo '</tbody></table></div></div>';
} elseif ($tab === 'vitals' && $med) {
    $l = rows('SELECT vs.*, u.first_name, u.last_name FROM vital_signs vs JOIN users u ON u.id = vs.recorded_by WHERE vs.patient_id = ? ORDER BY vs.id DESC LIMIT 30', [$id]);
    $h = array_reverse($l);
    echo '<div class="card"><h2>Trends</h2><dl class="kv"><dt>Systolic BP</dt><dd>' . spark(array_column($h, 'bp_systolic')) . '</dd><dt>Weight (kg)</dt><dd>' . spark(array_column($h, 'weight_kg'), '#16A34A') . '</dd><dt>Pulse</dt><dd>' . spark(array_column($h, 'pulse'), '#DC2626') . '</dd></dl></div>';
    echo '<div class="card"><div class="tw"><table><thead><tr><th>Date</th><th>BP</th><th>Temp</th><th>Pulse</th><th>RR</th><th>SpO₂</th><th>Wt</th><th>Ht</th><th>BMI</th><th>Flags</th><th>By</th></tr></thead><tbody>';
    foreach ($l as $r) { echo '<tr><td class="nowrap">' . e(fmt_dt($r['recorded_at'])) . '</td><td>' . ($r['bp_systolic'] ? (int) $r['bp_systolic'] . '/' . (int) $r['bp_diastolic'] : '—') . '</td><td>' . e($r['temperature'] ?? '—') . '</td><td>' . e($r['pulse'] ?? '—') . '</td><td>' . e($r['resp_rate'] ?? '—') . '</td><td>' . e($r['spo2'] ?? '—') . '</td><td>' . e($r['weight_kg'] ?? '—') . '</td><td>' . e($r['height_cm'] ?? '—') . '</td><td>' . e($r['bmi'] ?? '—') . '</td><td class="small">' . e($r['flags'] ?? '') . '</td><td class="small">' . e($r['first_name']) . '</td></tr>'; }
    if (!$l) { echo empty_row(11, 'No vital signs recorded.'); }
    echo '</tbody></table></div></div>';
} elseif ($tab === 'prescriptions' && $med) {
    $l = rows("SELECT pi.*, rx.status, rx.created_at, d.first_name, d.last_name FROM prescription_items pi JOIN prescriptions rx ON rx.id = pi.prescription_id JOIN consultations c ON c.id = rx.consultation_id JOIN users d ON d.id = rx.doctor_id WHERE rx.patient_id = ? AND c.status = 'final' ORDER BY rx.created_at DESC, pi.id", [$id]);
    echo '<div class="card"><div class="tw"><table><thead><tr><th>Date</th><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Qty</th><th>Dispensed</th><th>Doctor</th></tr></thead><tbody>';
    foreach ($l as $r) { echo '<tr><td class="nowrap">' . e(fmt_date($r['created_at'])) . '</td><td>' . e($r['medicine_name']) . '</td><td>' . e($r['dosage']) . '</td><td>' . e($r['frequency']) . '</td><td>' . e($r['duration']) . '</td><td>' . (int) $r['quantity'] . '</td><td>' . (int) $r['qty_dispensed'] . '</td><td class="small">Dr. ' . e($r['last_name']) . '</td></tr>'; }
    if (!$l) { echo empty_row(8, 'No prescriptions.'); }
    echo '</tbody></table></div></div>';
} elseif ($tab === 'followups' && $med) {
    echo '<div class="grid g2"><div class="card"><h2>Follow-ups</h2><ul class="list">';
    foreach (rows('SELECT f.*, a.appt_time, a.status FROM follow_ups f LEFT JOIN appointments a ON a.id = f.appointment_id WHERE f.patient_id = ? ORDER BY f.recommended_date DESC', [$id]) as $f) { echo '<li><span>' . e(fmt_date($f['recommended_date'])) . ($f['appt_time'] ? ' at ' . e(fmt_time($f['appt_time'])) : '') . '<div class="muted small">' . e((string) $f['instructions']) . '</div></span>' . ($f['status'] ? status_badge($f['status']) : '<span class="badge b-muted">No appointment</span>') . '</li>'; }
    echo '</ul></div><div class="card"><h2>Referrals and lab requests</h2><ul class="list">';
    foreach (rows('SELECT * FROM referrals WHERE patient_id = ? ORDER BY id DESC', [$id]) as $r) { echo '<li><span><b>' . e(ucfirst($r['type'])) . ':</b> ' . e($r['destination']) . '<div class="muted small">' . e((string) $r['reason']) . '</div></span><span class="muted small">' . e(fmt_date($r['created_at'])) . '</span></li>'; }
    echo '</ul></div></div>';
} elseif ($tab === 'edit' && ($canEdit || $canClin)) {
    $v = $pat;
    echo '<div class="card"><h2>Edit patient information</h2><p class="hint">We only collect what we need to serve you. Your information stays private.</p><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">';
    if ($canEdit) {
        echo '<div class="fg">' . input_field('First name *', 'first_name', $v['first_name'], 'text', 'required') . input_field('Middle name', 'middle_name', $v['middle_name']) . input_field('Last name *', 'last_name', $v['last_name'], 'text', 'required') . input_field('Suffix', 'suffix', $v['suffix'])
            . input_field('Date of birth *', 'birth_date', $v['birth_date'], 'date', 'required') . select_field('Sex *', 'sex', ['male' => 'Male', 'female' => 'Female'], $v['sex'])
            . select_field('Civil status', 'civil_status', ['' => '—', 'single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated', 'live_in' => 'Live-in'], $v['civil_status'])
            . input_field('Mobile' . ($v['user_id'] ? ' (verified account: cannot be changed here)' : ''), 'mobile', $v['mobile'], 'tel', $v['user_id'] ? 'disabled' : '') . input_field('Email', 'email', $v['email'], 'email')
            . '<div class="span2">' . input_field('Address *', 'address', $v['address'], 'text', 'required') . '</div>' . input_field('Purok / Sitio', 'purok', $v['purok']) . input_field('Barangay *', 'barangay', $v['barangay'], 'text', 'required')
            . input_field('Emergency contact', 'emergency_name', $v['emergency_name']) . input_field('Emergency number', 'emergency_mobile', $v['emergency_mobile']) . input_field('Relationship', 'emergency_relation', $v['emergency_relation']) . '</div>';
    }
    if ($canClin) {
        echo '<h3 class="fh">Medical background (nurses / doctors)</h3>' . textarea_field('Allergies', 'allergies', $v['allergies'], 2) . textarea_field('Medical conditions', 'medical_conditions', $v['medical_conditions'], 2) . textarea_field('Current medications', 'current_medications', $v['current_medications'], 2);
    }
    echo '<div class="actions mt"><button class="btn">Save changes</button></div></form></div>';
}
page_end();
