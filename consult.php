<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('consult.view');
$isDoctor = can('consult.write');
$vid = (int) (is_post() ? p('visit') : g('visit'));
$v = row('SELECT v.*, a.status, a.reason, a.id AS appt_id, a.service_id, s.name AS service FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN health_services s ON s.id = a.service_id WHERE v.id = ?', [$vid]);
if (!$v) { flash('error', 'Visit not found.'); redirect('queue.php'); }
$pat = row('SELECT * FROM patients WHERE id = ?', [$v['patient_id']]);
$FIELDS = ['chief_complaint' => 'Chief complaint', 'history_present_illness' => 'History of present illness', 'medical_history' => 'Relevant medical history', 'physical_exam' => 'Physical examination findings', 'observations' => 'Clinical observations', 'treatment_plan' => 'Treatment plan', 'doctor_notes' => "Doctor's notes", 'followup_instructions' => 'Follow-up instructions for the patient'];
$meds = [];
foreach (rows('SELECT * FROM medicines WHERE is_active = 1') as $m) { $meds[(int) $m['id']] = $m; }

$c = row('SELECT * FROM consultations WHERE visit_id = ?', [$vid]);
if (!$c && $isDoctor && in_array($v['status'], ['for_doctor', 'in_consultation'], true)) {
    if ($v['status'] === 'for_doctor') { set_status((int) $v['appt_id'], 'in_consultation', 'Consultation started'); }
    q('UPDATE visits SET doctor_id = ? WHERE id = ?', [$u['id'], $vid]);
    $cc = val('SELECT chief_complaint FROM vital_signs WHERE visit_id = ? ORDER BY id DESC LIMIT 1', [$vid]) ?: $v['reason'];
    q('INSERT INTO consultations (visit_id, patient_id, doctor_id, chief_complaint) VALUES (?, ?, ?, ?)', [$vid, $pat['id'], $u['id'], $cc]);
    $c = row('SELECT * FROM consultations WHERE visit_id = ?', [$vid]);
    audit('consultation_started', 'consultation', $c['id'], 'Visit ' . $vid);
}
audit('view_consultation', 'patient', $pat['id'], 'Visit ' . $vid);
$mine = $c && $isDoctor && (int) $c['doctor_id'] === (int) $u['id'];

function parse_children(array $meds, &$err): array
{
    $err = null; $dx = []; $rx = []; $ref = [];
    foreach (($_POST['dx_desc'] ?? []) as $i => $d) {
        $d = trim((string) $d);
        if ($d === '') { continue; }
        $dx[] = ['d' => mb_substr($d, 0, 255), 'icd' => mb_substr(trim((string) ($_POST['dx_icd'][$i] ?? '')), 0, 20), 'f' => trim((string) ($_POST['dx_find'][$i] ?? ''))];
    }
    foreach (($_POST['rx_dose'] ?? []) as $i => $dose) {
        $mid = (int) ($_POST['rx_med'][$i] ?? 0); $other = trim((string) ($_POST['rx_other'][$i] ?? ''));
        $dose = trim((string) $dose); $freq = trim((string) ($_POST['rx_freq'][$i] ?? '')); $dur = trim((string) ($_POST['rx_dur'][$i] ?? ''));
        $qty = (int) ($_POST['rx_qty'][$i] ?? 0); $inst = trim((string) ($_POST['rx_inst'][$i] ?? '')); $route = trim((string) ($_POST['rx_route'][$i] ?? 'oral'));
        if ($mid === 0 && $other === '' && $dose === '' && $freq === '' && $dur === '' && $qty === 0) { continue; }
        if (($mid === 0 && $other === '') || $dose === '' || $freq === '' || $dur === '' || $qty < 1) { $err = 'Each medicine needs a name, dosage, frequency, duration and a quantity of 1 or more.'; continue; }
        if ($mid && !isset($meds[$mid])) { $err = 'A selected medicine was not found in the inventory list.'; continue; }
        $name = $mid ? trim($meds[$mid]['name'] . ' ' . $meds[$mid]['strength'] . ' ' . $meds[$mid]['form']) : mb_substr($other, 0, 150);
        $rx[] = ['mid' => $mid ?: null, 'name' => $name, 'dose' => mb_substr($dose, 0, 60), 'freq' => mb_substr($freq, 0, 80), 'route' => mb_substr($route, 0, 40), 'dur' => mb_substr($dur, 0, 60), 'qty' => $qty, 'inst' => mb_substr($inst, 0, 255)];
    }
    foreach (($_POST['ref_dest'] ?? []) as $i => $dest) {
        $dest = trim((string) $dest);
        if ($dest === '') { continue; }
        $ref[] = ['type' => (($_POST['ref_type'][$i] ?? '') === 'laboratory') ? 'laboratory' : 'referral', 'dest' => mb_substr($dest, 0, 150), 'reason' => trim((string) ($_POST['ref_reason'][$i] ?? ''))];
    }
    return [$dx, $rx, $ref];
}
function write_children(int $cid, int $pid, int $doctor, array $dx, array $rx, array $ref, bool $full): void
{
    q('DELETE FROM diagnoses WHERE consultation_id = ?', [$cid]);
    foreach ($dx as $d) { q('INSERT INTO diagnoses (consultation_id, description, icd_code, findings) VALUES (?, ?, ?, ?)', [$cid, $d['d'], $d['icd'] ?: null, $d['f'] ?: null]); }
    if (!$full) { return; }
    q('DELETE FROM prescriptions WHERE consultation_id = ?', [$cid]);
    if ($rx) {
        q('INSERT INTO prescriptions (consultation_id, patient_id, doctor_id) VALUES (?, ?, ?)', [$cid, $pid, $doctor]);
        $rid = (int) db()->lastInsertId();
        foreach ($rx as $r) { q('INSERT INTO prescription_items (prescription_id, medicine_id, medicine_name, dosage, frequency, route, duration, quantity, instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$rid, $r['mid'], $r['name'], $r['dose'], $r['freq'], $r['route'], $r['dur'], $r['qty'], $r['inst'] ?: null]); }
    }
    q('DELETE FROM referrals WHERE consultation_id = ?', [$cid]);
    foreach ($ref as $r) { q('INSERT INTO referrals (consultation_id, patient_id, type, destination, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $pid, $r['type'], $r['dest'], $r['reason'] ?: null, $doctor]); }
}
function save_fields(int $cid, array $vals): void
{
    q('UPDATE consultations SET chief_complaint = ?, history_present_illness = ?, medical_history = ?, physical_exam = ?, observations = ?, treatment_plan = ?, doctor_notes = ?, followup_instructions = ? WHERE id = ?',
        array_merge(array_map(function ($x) { return $x === '' ? null : $x; }, array_values($vals)), [$cid]));
}

$formDx = $formRx = $formRef = null; $vals = [];
foreach ($FIELDS as $k => $l) { $vals[$k] = $c ? (string) $c[$k] : ''; }
if (is_post() && $isDoctor && $c) {
    $act = p('action');
    foreach ($FIELDS as $k => $l) { $vals[$k] = p($k); }
    if ($act === 'takeover' && $c['status'] === 'draft' && !$mine) {
        q('UPDATE consultations SET doctor_id = ? WHERE id = ?', [$u['id'], $c['id']]);
        q('UPDATE visits SET doctor_id = ? WHERE id = ?', [$u['id'], $vid]);
        audit('consultation_takeover', 'consultation', $c['id'], 'From doctor ' . $c['doctor_id']);
        flash('success', 'You are now the attending doctor for this consultation.');
        redirect('consult.php?visit=' . $vid);
    } elseif (!$mine) {
        flash('error', 'Only the attending doctor can change this consultation.');
        redirect('consult.php?visit=' . $vid);
    } elseif (in_array($act, ['save', 'finalize'], true) && $c['status'] === 'draft') {
        [$dx, $rx, $ref] = parse_children($meds, $perr);
        $fu = p('followup_date');
        $problem = $perr;
        if (!$problem && $act === 'finalize') {
            if ($vals['chief_complaint'] === '') { $problem = 'Chief complaint is required to finalize.'; }
            elseif (!$dx) { $problem = 'Enter at least one diagnosis before finalizing.'; }
        }
        if (!$problem && $fu !== '') {
            $fd = DateTime::createFromFormat('Y-m-d', $fu);
            if (!$fd || $fd->format('Y-m-d') !== $fu || $fu <= date('Y-m-d')) { $problem = 'The follow-up date must be a valid future date.'; }
        }
        if ($problem) {
            flash('error', $problem); $formDx = $dx; $formRx = $rx; $formRef = $ref;   // re-show what the doctor typed
        } else {
            $pdo = db(); $pdo->beginTransaction();
            try {
                save_fields((int) $c['id'], $vals);
                write_children((int) $c['id'], (int) $pat['id'], (int) $u['id'], $dx, $rx, $ref, true);
                if ($act === 'finalize') {
                    q("UPDATE consultations SET status = 'final', finalized_at = NOW() WHERE id = ?", [$c['id']]);
                    set_status((int) $v['appt_id'], 'completed', 'Consultation finalized');
                    q('UPDATE visits SET completed_at = NOW(), doctor_id = ? WHERE id = ?', [$u['id'], $vid]);
                    if ($fu !== '') { q('INSERT INTO follow_ups (consultation_id, patient_id, recommended_date, instructions, created_by) VALUES (?, ?, ?, ?, ?)', [$c['id'], $pat['id'], $fu, $vals['followup_instructions'] ?: null, $u['id']]); }
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('consult save: ' . $ex->getMessage());
                flash('error', 'Could not save the consultation. Please try again.');
                redirect('consult.php?visit=' . $vid);
            }
            if ($act === 'save') { audit('consultation_draft_saved', 'consultation', $c['id'], ''); flash('success', 'Draft saved. Prescriptions are not visible to dispensing until you finalize.'); redirect('consult.php?visit=' . $vid); }
            audit('consultation_finalized', 'consultation', $c['id'], count($dx) . ' diagnosis, ' . count($rx) . ' prescription item(s)');
            $msg = 'Consultation finalized and saved to the patient record.';
            $note = 'Your consultation has been completed. You can view your visit summary in your health records.';
            if ($fu !== '') {
                $fuRow = row('SELECT id FROM follow_ups WHERE consultation_id = ? ORDER BY id DESC LIMIT 1', [$c['id']]);
                $slot = null;
                foreach (slots_for(row('SELECT * FROM health_services WHERE id = ?', [$v['service_id']]), $fu) as $s) { if ($s['left'] > 0) { $slot = $s['time']; break; } }
                $bk = $slot ? book_appointment((int) $pat['id'], (int) $v['service_id'], $fu, $slot, 'Follow-up consultation', 'followup', (int) $u['id'], 'confirmed') : ['ok' => false];
                if ($bk['ok']) {
                    q('UPDATE follow_ups SET appointment_id = ? WHERE id = ?', [$bk['id'], $fuRow['id']]);
                    $msg .= ' Follow-up appointment booked on ' . fmt_date($fu) . ' at ' . fmt_time($slot) . '.';
                    notify_patient((int) $pat['id'], 'Follow-up scheduled', 'A follow-up appointment is scheduled on ' . fmt_date($fu) . ' at ' . fmt_time($slot) . '.', 'my_appointments.php', true);
                } else {
                    $msg .= ' No open time slot on ' . fmt_date($fu) . ', so the date was recorded as a recommended return date and the resident was notified to book.';
                    notify_patient((int) $pat['id'], 'Follow-up recommended', 'Please book a follow-up visit around ' . fmt_date($fu) . '.', 'book.php', true);
                }
            }
            notify_patient((int) $pat['id'], 'Consultation completed', $note, 'my_records.php', true);
            flash('success', $msg);
            redirect('consult.php?visit=' . $vid);
        }
    } elseif ($act === 'amend' && $c['status'] === 'final') {
        [$dx, $rx, $ref] = parse_children($meds, $perr);
        if (p('amend_reason') === '') { flash('error', 'A reason for the amendment is required.'); $formDx = $dx; }
        elseif (!$dx) { flash('error', 'At least one diagnosis must remain.'); }
        elseif ($vals['chief_complaint'] === '') { flash('error', 'Chief complaint is required.'); $formDx = $dx; }
        else {
            $old = ['consultation' => $c, 'diagnoses' => rows('SELECT description, icd_code, findings FROM diagnoses WHERE consultation_id = ?', [$c['id']])];
            $pdo = db(); $pdo->beginTransaction();
            try {
                q('INSERT INTO consultation_amendments (consultation_id, amended_by, reason, snapshot) VALUES (?, ?, ?, ?)', [$c['id'], $u['id'], mb_substr(p('amend_reason'), 0, 255), json_encode($old, JSON_UNESCAPED_UNICODE)]);
                save_fields((int) $c['id'], $vals);
                write_children((int) $c['id'], (int) $pat['id'], (int) $u['id'], $dx, [], [], false);
                $pdo->commit();
                audit('consultation_amended', 'consultation', $c['id'], p('amend_reason'));
                flash('success', 'Amendment saved. The original finalized record is preserved in the amendment history.');
            } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } error_log('amend: ' . $ex->getMessage()); flash('error', 'Could not save the amendment.'); }
            redirect('consult.php?visit=' . $vid);
        }
    }
}

// ---------- data for display ----------
$dxRows = $formDx ?? ($c ? array_map(function ($r) { return ['d' => $r['description'], 'icd' => (string) $r['icd_code'], 'f' => (string) $r['findings']]; }, rows('SELECT * FROM diagnoses WHERE consultation_id = ? ORDER BY id', [$c['id']])) : []);
$rxDb = $c ? rows('SELECT pi.*, p.status AS rx_status FROM prescription_items pi JOIN prescriptions p ON p.id = pi.prescription_id WHERE p.consultation_id = ? ORDER BY pi.id', [$c['id']]) : [];
$rxRows = $formRx ?? array_map(function ($r) { return ['mid' => $r['medicine_id'], 'name' => $r['medicine_name'], 'dose' => $r['dosage'], 'freq' => $r['frequency'], 'route' => $r['route'], 'dur' => $r['duration'], 'qty' => $r['quantity'], 'inst' => (string) $r['instructions']]; }, $rxDb);
$refDb = $c ? rows('SELECT * FROM referrals WHERE consultation_id = ? ORDER BY id', [$c['id']]) : [];
$refRows = $formRef ?? array_map(function ($r) { return ['type' => $r['type'], 'dest' => $r['destination'], 'reason' => (string) $r['reason']]; }, $refDb);
$fu = $c ? row('SELECT f.*, a.appt_date, a.appt_time FROM follow_ups f LEFT JOIN appointments a ON a.id = f.appointment_id WHERE f.consultation_id = ? ORDER BY f.id DESC LIMIT 1', [$c['id']]) : null;
$vitals = row('SELECT vs.*, u.first_name AS n_first, u.last_name AS n_last FROM vital_signs vs JOIN users u ON u.id = vs.recorded_by WHERE vs.visit_id = ? ORDER BY vs.id DESC LIMIT 1', [$vid]);
$past = rows("SELECT c.id, c.visit_id, c.finalized_at, (SELECT GROUP_CONCAT(description SEPARATOR '; ') FROM diagnoses d WHERE d.consultation_id = c.id) AS dx, c.treatment_plan FROM consultations c WHERE c.patient_id = ? AND c.status = 'final' AND c.visit_id <> ? ORDER BY c.finalized_at DESC LIMIT 5", [$pat['id'], $vid]);
$amends = $c ? rows('SELECT am.*, u.first_name, u.last_name FROM consultation_amendments am JOIN users u ON u.id = am.amended_by WHERE am.consultation_id = ? ORDER BY am.id DESC', [$c['id']]) : [];
$doctor = $c ? row('SELECT first_name, last_name FROM users WHERE id = ?', [$c['doctor_id']]) : null;

function dx_row(array $r = ['d' => '', 'icd' => '', 'f' => '']): string
{
    return '<div class="rep-row"><button type="button" class="rep-del">Remove</button><div class="fg"><label class="f"><span>Diagnosis *</span><input name="dx_desc[]" maxlength="255" value="' . e($r['d']) . '"></label><label class="f"><span>ICD-10 code (optional)</span><input name="dx_icd[]" maxlength="20" value="' . e($r['icd']) . '"></label></div><label class="f"><span>Clinical findings</span><textarea name="dx_find[]" rows="2">' . e($r['f']) . '</textarea></label></div>';
}
function rx_row(array $meds, array $r = []): string
{
    $r += ['mid' => null, 'name' => '', 'dose' => '', 'freq' => '', 'route' => 'oral', 'dur' => '', 'qty' => '', 'inst' => ''];
    $h = '<div class="rep-row"><button type="button" class="rep-del">Remove</button><div class="fg"><label class="f"><span>Medicine *</span><select name="rx_med[]"><option value="">Not in inventory (type name below)</option>';
    foreach ($meds as $m) { $h .= '<option value="' . $m['id'] . '"' . ((int) $r['mid'] === (int) $m['id'] ? ' selected' : '') . '>' . e($m['name'] . ' ' . $m['strength'] . ' ' . $m['form']) . '</option>'; }
    $h .= '</select></label><label class="f"><span>If not in inventory, medicine name</span><input name="rx_other[]" maxlength="150" value="' . e($r['mid'] ? '' : $r['name']) . '"></label>';
    $h .= '<label class="f"><span>Dosage *</span><input name="rx_dose[]" maxlength="60" placeholder="e.g. 500 mg" value="' . e($r['dose']) . '"></label><label class="f"><span>Frequency *</span><input name="rx_freq[]" maxlength="80" placeholder="e.g. every 6 hours" value="' . e($r['freq']) . '"></label>';
    $h .= '<label class="f"><span>Route</span><select name="rx_route[]">';
    foreach (['oral', 'topical', 'intramuscular', 'intravenous', 'subcutaneous', 'inhalation', 'sublingual', 'rectal', 'other'] as $rt) { $h .= '<option' . ($r['route'] === $rt ? ' selected' : '') . '>' . $rt . '</option>'; }
    $h .= '</select></label><label class="f"><span>Duration *</span><input name="rx_dur[]" maxlength="60" placeholder="e.g. 7 days" value="' . e($r['dur']) . '"></label><label class="f"><span>Total quantity *</span><input type="number" min="1" name="rx_qty[]" value="' . e($r['qty']) . '"></label></div>';
    return $h . '<label class="f"><span>Instructions</span><input name="rx_inst[]" maxlength="255" placeholder="e.g. take after meals" value="' . e($r['inst']) . '"></label></div>';
}
function ref_row(array $r = ['type' => 'referral', 'dest' => '', 'reason' => '']): string
{
    return '<div class="rep-row"><button type="button" class="rep-del">Remove</button><div class="fg"><label class="f"><span>Type</span><select name="ref_type[]"><option value="referral"' . ($r['type'] === 'referral' ? ' selected' : '') . '>Referral</option><option value="laboratory"' . ($r['type'] === 'laboratory' ? ' selected' : '') . '>Laboratory test</option></select></label><label class="f"><span>Referred to / test requested</span><input name="ref_dest[]" maxlength="150" value="' . e($r['dest']) . '"></label></div><label class="f"><span>Reason</span><input name="ref_reason[]" value="' . e($r['reason']) . '"></label></div>';
}

page_start('Consultation');
?>
<div class="card"><div class="card-h"><div><h2><?= e(pname($pat)) ?> <span class="pill"><?= e($pat['patient_code']) ?></span> <?= $v['priority'] === 'urgent' ? '<span class="badge b-bad">URGENT</span>' : '' ?></h2>
<div class="muted"><?= age_of($pat['birth_date']) ?> y/o · <?= e(ucfirst($pat['sex'])) ?> · Queue #<?= (int) $v['queue_no'] ?> · <?= e($v['service']) ?> · <?= status_badge($v['status']) ?><?= $doctor ? ' · Dr. ' . e($doctor['first_name'] . ' ' . $doctor['last_name']) : '' ?></div></div>
<div class="actions"><a class="btn sec sm" href="<?= url('patient.php?id=' . $pat['id']) ?>">Full record</a><a class="btn sec sm" href="<?= url('queue.php') ?>">Queue</a></div></div></div>
<div class="grid g-main">
<div>
<?php if (!$c): ?>
  <div class="card empty"><h2>Consultation not started</h2><p class="muted">The patient must be forwarded to the doctor first (status "For Doctor"). A doctor opens it from the queue.</p></div>
<?php elseif ($c['status'] === 'final' || !$mine): ?>
  <div class="card"><h2>Consultation <?= $c['status'] === 'final' ? '<span class="badge b-ok">Finalized ' . e(fmt_dt($c['finalized_at'])) . '</span>' : '<span class="badge b-warn">Draft</span>' ?></h2>
  <dl class="kv"><?php foreach ($FIELDS as $k => $l): ?><dt><?= e($l) ?></dt><dd><?= nl2br(e((string) $c[$k] ?: '—')) ?></dd><?php endforeach; ?></dl>
  <h3 class="fh">Diagnoses</h3><ul class="list"><?php foreach ($dxRows as $d): ?><li><span><b><?= e($d['d']) ?></b> <?= $d['icd'] ? '<span class="pill">' . e($d['icd']) . '</span>' : '' ?><div class="muted small"><?= e($d['f']) ?></div></span></li><?php endforeach; if (!$dxRows) { echo '<li class="muted">None recorded.</li>'; } ?></ul>
  <h3 class="fh">Prescription</h3><div class="tw"><table><thead><tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Route</th><th>Duration</th><th>Qty</th><th>Dispensed</th></tr></thead><tbody>
  <?php foreach ($rxDb as $r): ?><tr><td><?= e($r['medicine_name']) ?><div class="muted small"><?= e($r['instructions']) ?></div></td><td><?= e($r['dosage']) ?></td><td><?= e($r['frequency']) ?></td><td><?= e($r['route']) ?></td><td><?= e($r['duration']) ?></td><td><?= (int) $r['quantity'] ?></td><td><?= (int) $r['qty_dispensed'] ?></td></tr><?php endforeach; if (!$rxDb) { echo empty_row(7, 'No medicines prescribed.'); } ?></tbody></table></div>
  <?php if ($refDb): ?><h3 class="fh">Referrals and laboratory requests</h3><ul class="list"><?php foreach ($refDb as $r): ?><li><span><b><?= e(ucfirst($r['type'])) ?>:</b> <?= e($r['destination']) ?> <span class="muted small"><?= e($r['reason']) ?></span></span></li><?php endforeach; ?></ul><?php endif; ?>
  <?php if ($fu): ?><h3 class="fh">Follow-up</h3><p>Recommended return: <b><?= e(fmt_date($fu['recommended_date'])) ?></b><?= $fu['appt_date'] ? ' — appointment booked at ' . e(fmt_time($fu['appt_time'])) : ' — no appointment booked yet' ?></p><?php endif; ?>
  <?php if ($c['status'] === 'draft' && $isDoctor): ?><form method="post" class="mt" data-confirm="Take over this consultation as the attending doctor?"><?= csrf_field() ?><input type="hidden" name="visit" value="<?= $vid ?>"><input type="hidden" name="action" value="takeover"><button class="btn sec">Take over as attending doctor</button></form><?php endif; ?>
  </div>
  <?php if ($c['status'] === 'final' && $mine): ?>
  <div class="card"><h2>Amend this record</h2><p class="muted">Corrections are audited. The original finalized text is kept in the amendment history. (Prescriptions cannot be edited after finalizing.)</p>
  <details><summary>Open amendment form</summary>
  <form method="post" class="mt" data-confirm="Save this amendment?"><?= csrf_field() ?><input type="hidden" name="visit" value="<?= $vid ?>"><input type="hidden" name="action" value="amend">
    <?= input_field('Reason for amendment *', 'amend_reason', '', 'text', 'required maxlength="255"') ?>
    <?php foreach ($FIELDS as $k => $l) { echo textarea_field($l, $k, $vals[$k], 2); } ?>
    <h3 class="fh">Diagnoses</h3><div data-repeater><div class="rep-list"><?php foreach ($dxRows as $d) { echo dx_row($d); } ?></div><template><?= dx_row() ?></template><button type="button" class="btn sec sm rep-add"><?= icon('plus', 14) ?> Add diagnosis</button></div>
    <div class="actions mt"><button class="btn">Save amendment</button></div></form></details></div>
  <?php endif; ?>
<?php else: // editable draft ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="visit" value="<?= $vid ?>">
  <div class="card"><h2>Consultation <span class="badge b-warn">Draft</span></h2>
    <p class="hint">Started <?= e(fmt_dt($c['started_at'])) ?>. All clinical decisions are yours — nothing is filled in automatically.</p>
    <?php foreach ($FIELDS as $k => $l) { echo textarea_field($l, $k, $vals[$k], $k === 'chief_complaint' || $k === 'followup_instructions' ? 2 : 3); } ?>
  </div>
  <div class="card"><h2>Diagnoses</h2><div data-repeater><div class="rep-list"><?php foreach ($dxRows as $d) { echo dx_row($d); } ?></div><template><?= dx_row() ?></template><button type="button" class="btn sec sm rep-add"><?= icon('plus', 14) ?> Add diagnosis</button></div></div>
  <div class="card"><h2>Prescription</h2><p class="hint">Medicines are deducted from inventory only when staff actually dispense them.</p><div data-repeater data-min="0"><div class="rep-list"><?php foreach ($rxRows as $r) { echo rx_row($meds, $r); } ?></div><template><?= rx_row($meds) ?></template><button type="button" class="btn sec sm rep-add"><?= icon('plus', 14) ?> Add medicine</button></div></div>
  <div class="card"><h2>Laboratory requests and referrals</h2><div data-repeater data-min="0"><div class="rep-list"><?php foreach ($refRows as $r) { echo ref_row($r); } ?></div><template><?= ref_row() ?></template><button type="button" class="btn sec sm rep-add"><?= icon('plus', 14) ?> Add request / referral</button></div></div>
  <div class="card"><h2>Follow-up</h2><div class="fg"><?= input_field('Recommended return date', 'followup_date', p('followup_date'), 'date', 'min="' . date('Y-m-d', strtotime('+1 day')) . '"') ?></div><p class="hint">If a time slot is open that day, a confirmed follow-up appointment is created automatically and appears in the resident's account.</p></div>
  <div class="actions mb"><button class="btn sec lg" name="action" value="save">Save draft</button><button class="btn ok lg" name="action" value="finalize" onclick="return confirm('Finalize this consultation? It will be saved to the patient record and can only be changed through an audited amendment.')">Finalize consultation</button></div>
  </form>
<?php endif; ?>
<?php if ($amends): ?><div class="card"><h2>Amendment history</h2><ul class="list"><?php foreach ($amends as $a): ?><li><span><b><?= e($a['first_name'] . ' ' . $a['last_name']) ?></b> — <?= e($a['reason']) ?></span><span class="muted small"><?= e(fmt_dt($a['created_at'])) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
</div>
<div>
  <div class="card"><h2>Vital signs <?= $vitals ? '' : '<span class="badge b-warn">none yet</span>' ?></h2>
  <?php if ($vitals): ?><dl class="kv"><dt>Blood pressure</dt><dd><?= $vitals['bp_systolic'] ? (int) $vitals['bp_systolic'] . '/' . (int) $vitals['bp_diastolic'] . ' mmHg' : '—' ?></dd><dt>Temperature</dt><dd><?= e($vitals['temperature'] ?? '—') ?> °C</dd><dt>Pulse</dt><dd><?= e($vitals['pulse'] ?? '—') ?> bpm</dd><dt>Resp. rate</dt><dd><?= e($vitals['resp_rate'] ?? '—') ?>/min</dd><dt>SpO₂</dt><dd><?= e($vitals['spo2'] ?? '—') ?>%</dd><dt>Weight / Height</dt><dd><?= e($vitals['weight_kg'] ?? '—') ?> kg / <?= e($vitals['height_cm'] ?? '—') ?> cm</dd><dt>BMI</dt><dd><?= e($vitals['bmi'] ?? '—') ?></dd><dt>Recorded by</dt><dd><?= e($vitals['n_first'] . ' ' . $vitals['n_last']) ?>, <?= e(fmt_time($vitals['recorded_at'])) ?></dd></dl>
  <?php if ($vitals['flags']): ?><div class="flagbox"><b>Flagged for review:</b> <?= e($vitals['flags']) ?></div><?php endif; ?>
  <?php if ($vitals['nursing_notes']): ?><p class="small"><b>Nursing notes:</b> <?= e($vitals['nursing_notes']) ?></p><?php endif; ?>
  <a class="small" href="<?= url('vitals.php?visit=' . $vid) ?>">Previous readings and trends</a><?php endif; ?></div>
  <div class="card"><h2>Patient background</h2><dl class="kv"><dt>Allergies</dt><dd><?= e($pat['allergies'] ?: 'None recorded') ?></dd><dt>Conditions</dt><dd><?= e($pat['medical_conditions'] ?: 'None recorded') ?></dd><dt>Current meds</dt><dd><?= e($pat['current_medications'] ?: 'None recorded') ?></dd><dt>Reason for visit</dt><dd><?= e($v['reason']) ?></dd></dl></div>
  <div class="card"><h2>Previous consultations</h2><ul class="list"><?php foreach ($past as $pc): ?><li><span><a href="<?= url('consult.php?visit=' . $pc['visit_id']) ?>"><?= e(fmt_date($pc['finalized_at'])) ?></a><div class="muted small"><?= e(mb_substr((string) $pc['dx'], 0, 90)) ?></div></span></li><?php endforeach; if (!$past) { echo '<li class="muted">No earlier consultations.</li>'; } ?></ul></div>
</div></div>
<?php page_end();
