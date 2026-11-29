<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('consult.view');
$vid = (int) (is_post() ? p('visit') : g('visit'));
$v = row('SELECT v.*, a.status, a.reason, a.id AS appt_id, s.name AS service, s.requires_doctor FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN health_services s ON s.id = a.service_id WHERE v.id = ?', [$vid]);
if (!$v) { flash('error', 'Visit not found.'); redirect('queue.php'); }
$pat = row('SELECT * FROM patients WHERE id = ?', [$v['patient_id']]);
$age = age_of($pat['birth_date']);
audit('view_vitals', 'patient', $pat['id'], 'Visit ' . $vid);
$canRecord = can('vitals.record') && in_array($v['status'], ['in_assessment', 'checked_in', 'waiting'], true);

if (is_post() && can('vitals.record')) {
    $num = function ($k, $min, $max, $dec = false) {
        $raw = p($k);
        if ($raw === '') { return null; }
        if (!is_numeric($raw)) { return false; }
        $n = $dec ? round((float) $raw, 1) : (int) round((float) $raw);
        return ($n < $min || $n > $max) ? false : $n;
    };
    $f = ['bp_systolic' => $num('bp_systolic', 50, 260), 'bp_diastolic' => $num('bp_diastolic', 30, 160), 'temperature' => $num('temperature', 30, 45, true), 'weight_kg' => $num('weight_kg', 1, 400, true),
          'height_cm' => $num('height_cm', 30, 250, true), 'pulse' => $num('pulse', 20, 250), 'resp_rate' => $num('resp_rate', 4, 80), 'spo2' => $num('spo2', 50, 100)];
    $labels = ['bp_systolic' => 'Systolic BP (50–260)', 'bp_diastolic' => 'Diastolic BP (30–160)', 'temperature' => 'Temperature (30–45 °C)', 'weight_kg' => 'Weight (1–400 kg)', 'height_cm' => 'Height (30–250 cm)', 'pulse' => 'Pulse (20–250)', 'resp_rate' => 'Respiratory rate (4–80)', 'spo2' => 'Oxygen saturation (50–100%)'];
    $fieldErrors = [];
    foreach ($f as $k => $x) { if ($x === false) { $fieldErrors[$k] = 'Enter a valid ' . strtolower($labels[$k]) . '.'; } }
    foreach (['bp_systolic', 'bp_diastolic', 'temperature', 'weight_kg', 'pulse'] as $requiredKey) {
        if ($f[$requiredKey] === null && !isset($fieldErrors[$requiredKey])) { $fieldErrors[$requiredKey] = 'Please complete this field.'; }
    }
    if ($f['bp_systolic'] === null xor $f['bp_diastolic'] === null) {
        if (!isset($fieldErrors['bp_systolic'])) { $fieldErrors['bp_systolic'] = 'Enter both blood pressure values.'; }
        if (!isset($fieldErrors['bp_diastolic'])) { $fieldErrors['bp_diastolic'] = 'Enter both blood pressure values.'; }
    }
    if ($f['bp_systolic'] !== null && $f['bp_diastolic'] !== null && $f['bp_systolic'] <= $f['bp_diastolic']) {
        $fieldErrors['bp_systolic'] = 'Systolic pressure must be higher than diastolic.';
    }
    if ($fieldErrors) {
        $_SESSION['vitals_form_errors'] = $fieldErrors;
        $_SESSION['vitals_form_values'] = array_intersect_key($_POST, array_flip(['bp_systolic', 'bp_diastolic', 'temperature', 'weight_kg', 'height_cm', 'pulse', 'nursing_notes']));
    }
    else {
        $bmi = ($f['weight_kg'] && $f['height_cm']) ? round($f['weight_kg'] / pow($f['height_cm'] / 100, 2), 1) : null;
        $fl = vital_flags($f + ['bmi' => $bmi], $age);
        q('INSERT INTO vital_signs (visit_id, patient_id, bp_systolic, bp_diastolic, temperature, weight_kg, height_cm, bmi, pulse, resp_rate, spo2, chief_complaint, nursing_notes, flags, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$vid, $pat['id'], $f['bp_systolic'], $f['bp_diastolic'], $f['temperature'], $f['weight_kg'], $f['height_cm'], $bmi, $f['pulse'], $f['resp_rate'], $f['spo2'], $v['reason'], p('nursing_notes') ?: null, implode('; ', $fl['flags']) ?: null, $u['id']]);
        q('UPDATE visits SET nurse_id = ? WHERE id = ?', [$u['id'], $vid]);
        if (in_array($v['status'], ['checked_in', 'waiting'], true)) { set_status((int) $v['appt_id'], 'in_assessment', 'Assessment started (vitals recorded)'); }
        if ($fl['severe'] && $v['priority'] !== 'urgent') {
            q("UPDATE visits SET priority = 'urgent' WHERE id = ?", [$vid]);
            notify_role('doctor', 'URGENT: abnormal vital signs', 'Queue #' . $v['queue_no'] . ': ' . pname($pat) . ' flagged for immediate clinical review.', 'queue.php');
        }
        audit('vitals_recorded', 'visit', $vid, implode('; ', $fl['flags']));
        flash($fl['flags'] ? 'warning' : 'success', 'Vital signs saved.' . ($fl['flags'] ? ' Flagged for clinical review: ' . implode(', ', $fl['flags']) . '. (This is not a diagnosis.)' : ''));
    }
    redirect('vitals.php?visit=' . $vid);
}
$formErrors = $_SESSION['vitals_form_errors'] ?? [];
$formValues = $_SESSION['vitals_form_values'] ?? [];
unset($_SESSION['vitals_form_errors'], $_SESSION['vitals_form_values']);
$cur = rows('SELECT vs.*, u.first_name, u.last_name FROM vital_signs vs JOIN users u ON u.id = vs.recorded_by WHERE vs.visit_id = ? ORDER BY vs.id DESC', [$vid]);
$prev = rows('SELECT vs.*, u.first_name, u.last_name FROM vital_signs vs JOIN users u ON u.id = vs.recorded_by WHERE vs.patient_id = ? AND vs.visit_id <> ? ORDER BY vs.id DESC LIMIT 8', [$pat['id'], $vid]);
$hist = array_reverse(array_merge($cur ? [$cur[0]] : [], $prev));
$fv = $cur[0] ?? [];
page_start('Vital Signs & Assessment');
?>
<div class="card"><div class="card-h"><div><h2><?= e(pname($pat)) ?> <span class="pill"><?= e($pat['patient_code']) ?></span> <?= $v['priority'] === 'urgent' ? '<span class="badge b-bad">URGENT</span>' : '' ?></h2>
<div class="muted"><?= $age ?> y/o · <?= e(ucfirst($pat['sex'])) ?> · Queue #<?= (int) $v['queue_no'] ?> · <?= e($v['service']) ?> · <?= status_badge($v['status']) ?></div></div>
<div class="actions"><a class="btn sec sm" href="<?= url('patient.php?id=' . $pat['id']) ?>">Patient record</a><a class="btn sec sm" href="<?= url('queue.php') ?>">Back to queue</a>
<?php if (can('consult.write') && in_array($v['status'], ['for_doctor', 'in_consultation'], true)): ?><a class="btn sm" href="<?= url('consult.php?visit=' . $vid) ?>">Open consultation</a><?php endif; ?></div></div>
<dl class="kv"><dt>Reason for visit</dt><dd><?= e($v['reason']) ?></dd><dt>Allergies</dt><dd><?= e($pat['allergies'] ?: 'None recorded') ?></dd><dt>Known conditions</dt><dd><?= e($pat['medical_conditions'] ?: 'None recorded') ?></dd></dl></div>

<?php if ($cur && $cur[0]['flags']): ?><div class="flagbox <?= $v['priority'] === 'urgent' ? 'sev' : '' ?>"><b><?= icon('alert', 16) ?> Flagged for clinical review:</b> <?= e($cur[0]['flags']) ?>. <span class="muted">Automatic flags are not a diagnosis.</span></div><?php endif; ?>
<?php if ($age < 18): ?><div class="alert a-info">Patient is under 18: adult reference ranges for BP, pulse, respiratory rate and BMI are not applied. Please review against pediatric standards.</div><?php endif; ?>

<?php if ($canRecord): ?>
<div class="card"><h2>Record vital signs</h2>
<p class="hint">We only collect what we need to serve you. Your information stays private.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="visit" value="<?= $vid ?>">
<div class="fg">
  <?= input_field('Blood pressure — systolic (mmHg)', 'bp_systolic', $formValues['bp_systolic'] ?? '', 'number', 'min="50" max="260" required', false, $formErrors['bp_systolic'] ?? '') ?>
  <?= input_field('Blood pressure — diastolic (mmHg)', 'bp_diastolic', $formValues['bp_diastolic'] ?? '', 'number', 'min="30" max="160" required', false, $formErrors['bp_diastolic'] ?? '') ?>
  <?= input_field('Temperature (°C)', 'temperature', $formValues['temperature'] ?? '', 'number', 'step="0.1" min="30" max="45" required', false, $formErrors['temperature'] ?? '') ?>
  <?= input_field('Pulse rate (bpm)', 'pulse', $formValues['pulse'] ?? '', 'number', 'min="20" max="250" required', false, $formErrors['pulse'] ?? '') ?>
  <?= input_field('Weight (kg)', 'weight_kg', $formValues['weight_kg'] ?? '', 'number', 'step="0.1" min="1" max="400" required id="weight"', false, $formErrors['weight_kg'] ?? '') ?>
  <?= input_field('Height (cm)', 'height_cm', $formValues['height_cm'] ?? '', 'number', 'step="0.1" min="30" max="250" id="height"', false, $formErrors['height_cm'] ?? '') ?>
  <div class="f"><span>BMI (automatic)</span><div class="qno" id="bmiPreview">—</div></div>
</div>
<?= textarea_field('Remarks', 'nursing_notes', $formValues['nursing_notes'] ?? '', 3) ?>
<p class="hint">Assessment date and nurse responsible are saved automatically (<?= e($u['first_name'] . ' ' . $u['last_name']) ?>, <?= e(date('M j, Y g:i A')) ?>).</p>
<div class="actions mt"><button class="btn">Save vital signs</button></div></form></div>
<?php endif; ?>

<div class="grid g2 mb"><div class="card"><h2>This visit</h2><div class="tw"><table><thead><tr><th>Time</th><th>BP</th><th>Temp</th><th>Pulse</th><th>RR</th><th>SpO₂</th><th>Wt</th><th>Ht</th><th>BMI</th></tr></thead><tbody>
<?php foreach ($cur as $r): ?><tr><td class="nowrap"><?= e(fmt_time($r['recorded_at'])) ?><div class="muted small"><?= e($r['first_name']) ?></div></td><td><?= $r['bp_systolic'] ? (int) $r['bp_systolic'] . '/' . (int) $r['bp_diastolic'] : '—' ?></td><td><?= e($r['temperature'] ?? '—') ?></td><td><?= e($r['pulse'] ?? '—') ?></td><td><?= e($r['resp_rate'] ?? '—') ?></td><td><?= e($r['spo2'] ?? '—') ?></td><td><?= e($r['weight_kg'] ?? '—') ?></td><td><?= e($r['height_cm'] ?? '—') ?></td><td><?= e($r['bmi'] ?? '—') ?></td></tr>
<?php if ($r['nursing_notes'] || $r['chief_complaint']): ?><tr><td colspan="9" class="small muted"><b>Complaint:</b> <?= e($r['chief_complaint']) ?> <?= $r['nursing_notes'] ? ' · <b>Nursing notes:</b> ' . e($r['nursing_notes']) : '' ?></td></tr><?php endif; ?>
<?php endforeach; if (!$cur) { echo empty_row(9, 'No vital signs recorded for this visit yet.'); } ?></tbody></table></div></div>
<div class="card"><h2>Trends <span class="muted small">oldest → newest</span></h2><dl class="kv">
<dt>Systolic BP</dt><dd><?= spark(array_column($hist, 'bp_systolic')) ?></dd><dt>Weight (kg)</dt><dd><?= spark(array_column($hist, 'weight_kg'), '#16A34A') ?></dd><dt>Temperature</dt><dd><?= spark(array_column($hist, 'temperature'), '#F59E0B') ?></dd><dt>Pulse</dt><dd><?= spark(array_column($hist, 'pulse'), '#DC2626') ?></dd></dl></div></div>

<div class="card"><h2>Previous readings (earlier visits)</h2><div class="tw"><table><thead><tr><th>Date</th><th>BP</th><th>Temp</th><th>Pulse</th><th>RR</th><th>SpO₂</th><th>Weight</th><th>BMI</th><th>Flags</th></tr></thead><tbody>
<?php foreach ($prev as $r): ?><tr><td class="nowrap"><?= e(fmt_dt($r['recorded_at'])) ?></td><td><?= $r['bp_systolic'] ? (int) $r['bp_systolic'] . '/' . (int) $r['bp_diastolic'] : '—' ?></td><td><?= e($r['temperature'] ?? '—') ?></td><td><?= e($r['pulse'] ?? '—') ?></td><td><?= e($r['resp_rate'] ?? '—') ?></td><td><?= e($r['spo2'] ?? '—') ?></td><td><?= e($r['weight_kg'] ?? '—') ?></td><td><?= e($r['bmi'] ?? '—') ?></td><td class="small"><?= e($r['flags'] ?? '') ?></td></tr>
<?php endforeach; if (!$prev) { echo empty_row(9, 'No earlier readings.'); } ?></tbody></table></div></div>
<?php
if ($v['status'] === 'in_assessment' && $u['role'] === 'nurse') {
    echo '<form method="post" action="' . url('queue.php') . '" class="actions" data-confirm="' . ($v['requires_doctor'] ? 'Forward this patient to the doctor?' : 'Complete this visit?') . '">' . csrf_field() . '<input type="hidden" name="visit" value="' . $vid . '"><input type="hidden" name="action" value="' . ($v['requires_doctor'] ? 'forward' : 'complete') . '"><button class="btn ok lg">' . ($v['requires_doctor'] ? 'Forward to doctor' : 'Complete visit') . '</button></form>';
}
page_end();
