<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('patients.view');
$canEdit = can('patients.edit');
$showNew = $canEdit && g('new') === '1';
$err = [];
$fieldErrors = [];
if ($canEdit && is_post() && p('action') === 'create') {
    $name = preg_split('/\s+/u', trim(p('full_name')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $first = array_shift($name) ?? ''; $last = implode(' ', $name);
    $dob = p('birth_date'); $sex = p('sex'); $mobile = p('mobile') !== '' ? norm_mobile(p('mobile')) : null;
    $purok = p('purok') === '__other__' ? trim(p('purok_other')) : p('purok');
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if ($first === '' || $last === '') { $fieldErrors['full_name'] = 'Enter the patient’s full name.'; }
    if (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) { $fieldErrors['birth_date'] = 'Enter a valid date of birth.'; }
    if (!in_array($sex, ['male', 'female'], true)) { $fieldErrors['sex'] = 'Choose an option to continue.'; }
    if ($purok === '') { $fieldErrors[p('purok') === '__other__' ? 'purok_other' : 'purok'] = 'Choose or enter a purok.'; }
    if (p('mobile') !== '' && !$mobile) { $fieldErrors['mobile'] = 'Enter a valid Philippine mobile number.'; }
    if (p('consent') !== '1') { $fieldErrors['consent'] = 'Confirm that the patient has agreed to the privacy notice.'; }
    if (!$fieldErrors) {
        $dup = row('SELECT id, patient_code FROM patients WHERE first_name = ? AND last_name = ? AND birth_date = ? LIMIT 1', [$first, $last, $dob]);
        if ($dup && p('force') !== '1') { $err[] = 'A patient with the same name and birth date already exists (' . $dup['patient_code'] . '). Please open the existing record instead of creating a duplicate.'; $dupId = $dup['id']; }
    }
    if (!$err && !$fieldErrors) {
        q('INSERT INTO patients (first_name, middle_name, last_name, suffix, birth_date, sex, mobile, email, address, purok, barangay, civil_status, emergency_name, emergency_mobile, emergency_relation, consent_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            [$first, null, $last, null, $dob, $sex, $mobile, null, '', $purok, (string) setting('center_barangay', ''), null, null, null, null, $u['id']]);
        $pid = (int) db()->lastInsertId();
        q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($pid), $pid]);
        audit('patient_created', 'patient', $pid, 'Staff-registered (walk-in/assisted); consent obtained at the counter');
        flash('success', 'Patient registered with ID ' . new_patient_code($pid) . '.');
        redirect(g('next') === 'walkin' ? 'walkin.php?patient=' . $pid : 'patient.php?id=' . $pid);
    }
    $showNew = true;
}
$qs = g('q');
$w = []; $pr = [];
if ($qs !== '') { $l = '%' . $qs . '%'; $w[] = "(p.patient_code LIKE ? OR p.mobile LIKE ? OR CONCAT(p.first_name,' ',p.last_name) LIKE ? OR CONCAT(p.last_name,' ',p.first_name) LIKE ?)"; array_push($pr, $l, $l, $l, $l); }
$where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
$list = rows("SELECT p.*, (SELECT MAX(appt_date) FROM appointments a WHERE a.patient_id = p.id AND a.status = 'completed') AS last_visit FROM patients p" . $where . ' ORDER BY p.last_name, p.first_name LIMIT 100', $pr);
page_start('Patients');
foreach ($err as $m) { echo '<div class="alert a-error" role="alert">' . e($m) . (isset($dupId) ? ' <a href="' . url('patient.php?id=' . $dupId) . '">Open existing record</a>' : '') . '</div>'; }
if ($showNew):
    $v = $_POST; ?>
<div class="card"><h2>Register a patient (assisted / walk-in)</h2>
<p class="hint">Use this after searching and confirming there is no existing record. We only collect what we need to serve you. Your information stays private.</p>
<form method="post" action="<?= url('patients.php?new=1' . (g('next') ? '&next=' . urlencode(g('next')) : '')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="create">
<div class="fg">
<?= input_field('Full name', 'full_name', $v['full_name'] ?? '', 'text', 'required maxlength="160" autocomplete="name"', false, $fieldErrors['full_name'] ?? '') ?>
<?= input_field('Birthdate', 'birth_date', $v['birth_date'] ?? '', 'date', 'required max="' . date('Y-m-d') . '"', false, $fieldErrors['birth_date'] ?? '') ?>
<?= select_field('Sex', 'sex', ['' => 'Choose', 'male' => 'Male', 'female' => 'Female'], $v['sex'] ?? '', 'required', false, $fieldErrors['sex'] ?? '') ?>
<?= select_field('Purok', 'purok', purok_options(), $v['purok'] ?? '', 'required', false, $fieldErrors['purok'] ?? '') ?>
<div data-purok-other<?= (($v['purok'] ?? '') === '__other__') ? '' : ' hidden' ?>><?= input_field('Enter the purok', 'purok_other', $v['purok_other'] ?? '', 'text', 'maxlength="80"', false, $fieldErrors['purok_other'] ?? '') ?></div>
<?= input_field('Mobile number', 'mobile', $v['mobile'] ?? '', 'tel', 'autocomplete="tel-national" inputmode="tel"', false, $fieldErrors['mobile'] ?? '') ?>
</div>
<div class="consent-field<?= !empty($fieldErrors['consent']) ? ' has-error' : '' ?>">
<label class="check mt"><input type="checkbox" name="consent" value="1" required aria-describedby="walkin-consent-error" aria-invalid="<?= !empty($fieldErrors['consent']) ? 'true' : 'false' ?>"<?= !empty($v['consent']) ? ' checked' : '' ?>>
<span>The patient has reviewed the <a href="<?= url('privacy.php') ?>" target="_blank" rel="noopener">Privacy Notice</a> and agreed to the use of their information under the Data Privacy Act of 2012 (RA 10173).</span></label>
<small class="field-error" id="walkin-consent-error" role="alert" aria-live="polite"><?= !empty($fieldErrors['consent']) ? icon('alert-circle', 15) . '<span>' . e($fieldErrors['consent']) . '</span>' : '' ?></small>
</div>
<div class="actions mt"><button class="btn">Save patient</button><a class="btn sec" href="<?= url('patients.php') ?>">Cancel</a></div></form></div>
<?php endif; ?>
<div class="card"><form class="filters" method="get"><?= input_field('Search by patient ID, full name or mobile number', 'q', $qs, 'text', 'autofocus') ?><button class="btn"><?= icon('search', 16) ?> Search</button>
<?php if ($canEdit): ?><a class="btn sec" style="margin-left:auto" href="<?= url('patients.php?new=1') ?>"><?= icon('plus', 16) ?> Register new patient</a><?php endif; ?></form>
<div class="tw"><table><thead><tr><th>Patient ID</th><th>Name</th><th>Age / Sex</th><th>Mobile</th><th>Address</th><th>Account</th><th>Last visit</th><th></th></tr></thead><tbody>
<?php foreach ($list as $p): ?><tr><td class="nowrap"><b><?= e($p['patient_code']) ?></b></td><td><?= e(pname($p)) ?></td><td><?= age_of($p['birth_date']) ?> / <?= e(ucfirst($p['sex'])) ?></td><td><?= e($p['mobile'] ?: '—') ?></td><td class="small"><?= e(trim(($p['purok'] ? $p['purok'] . ', ' : '') . $p['barangay'])) ?></td><td><?= $p['user_id'] ? '<span class="badge b-ok">Online</span>' : '<span class="badge b-muted">Walk-in</span>' ?></td><td class="nowrap"><?= e(fmt_date($p['last_visit'])) ?></td>
<td><div class="actions"><a class="btn sm" href="<?= url('patient.php?id=' . $p['id']) ?>">Open</a><?php if (can('appointments.manage')): ?><a class="btn sec sm" href="<?= url('book.php?patient=' . $p['id']) ?>">Book</a><?php endif; ?><?php if (can('queue.checkin')): ?><a class="btn sec sm" href="<?= url('walkin.php?patient=' . $p['id']) ?>">Walk-in</a><?php endif; ?></div></td></tr>
<?php endforeach; if (!$list) { echo empty_row(8, $qs !== '' ? 'No patient found.' : 'No patients yet.'); } ?></tbody></table></div></div>
<?php page_end();
