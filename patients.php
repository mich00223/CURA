<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('patients.view');
$canEdit = can('patients.edit');
$showNew = $canEdit && g('new') === '1';
$err = [];
if ($canEdit && is_post() && p('action') === 'create') {
    $first = p('first_name'); $last = p('last_name'); $dob = p('birth_date'); $sex = p('sex'); $mobile = p('mobile') !== '' ? norm_mobile(p('mobile')) : null;
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if ($first === '' || $last === '') { $err[] = 'First and last name are required.'; }
    if (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) { $err[] = 'Enter a valid date of birth.'; }
    if (!in_array($sex, ['male', 'female'], true)) { $err[] = 'Select the sex.'; }
    if (p('mobile') !== '' && !$mobile) { $err[] = 'Mobile number is not valid.'; }
    if (p('address') === '' || p('barangay') === '') { $err[] = 'Address and barangay are required.'; }
    if (p('email') !== '' && !filter_var(p('email'), FILTER_VALIDATE_EMAIL)) { $err[] = 'Email is not valid.'; }
    if (!$err) {
        $dup = row('SELECT id, patient_code FROM patients WHERE first_name = ? AND last_name = ? AND birth_date = ? LIMIT 1', [$first, $last, $dob]);
        if ($dup && p('force') !== '1') { $err[] = 'A patient with the same name and birth date already exists (' . $dup['patient_code'] . '). Please open the existing record instead of creating a duplicate.'; $dupId = $dup['id']; }
    }
    if (!$err) {
        q('INSERT INTO patients (first_name, middle_name, last_name, suffix, birth_date, sex, mobile, email, address, purok, barangay, civil_status, emergency_name, emergency_mobile, emergency_relation, consent_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
            [$first, p('middle_name') ?: null, $last, p('suffix') ?: null, $dob, $sex, $mobile, p('email') ?: null, p('address'), p('purok') ?: null, p('barangay'), p('civil_status') ?: null, p('emergency_name') ?: null, preg_replace('/[^0-9+]/', '', p('emergency_mobile')) ?: null, p('emergency_relation') ?: null, $u['id']]);
        $pid = (int) db()->lastInsertId();
        q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($pid), $pid]);
        audit('patient_created', 'patient', $pid, 'Staff-registered (walk-in/assisted); consent obtained at the counter');
        flash('success', 'Patient registered with ID ' . new_patient_code($pid) . '.');
        redirect(g('next') === 'walkin' ? 'walkin.php?patient=' . $pid : 'patient.php?id=' . $pid);
    }
    $showNew = true;
}
$qs = g('q');
$w = ['p.is_active = 1']; $pr = [];
if ($qs !== '') { $l = '%' . $qs . '%'; $w[] = "(p.patient_code LIKE ? OR p.mobile LIKE ? OR CONCAT(p.first_name,' ',p.last_name) LIKE ? OR CONCAT(p.last_name,' ',p.first_name) LIKE ?)"; array_push($pr, $l, $l, $l, $l); }
$list = rows("SELECT p.*, (SELECT MAX(appt_date) FROM appointments a WHERE a.patient_id = p.id AND a.status = 'completed') AS last_visit FROM patients p WHERE " . implode(' AND ', $w) . ' ORDER BY p.last_name, p.first_name LIMIT 100', $pr);
page_start('Patients');
foreach ($err as $m) { echo '<div class="alert a-error">' . e($m) . (isset($dupId) ? ' <a href="' . url('patient.php?id=' . $dupId) . '">Open existing record</a>' : '') . '</div>'; }
if ($showNew):
    $v = $_POST; ?>
<div class="card"><h2>Register a patient (assisted / walk-in)</h2>
<p class="muted small">Use this only after searching and confirming the person has no record. Residents with a phone can register themselves online; their record will be linked automatically if the name and birth date match.</p>
<form method="post" action="<?= url('patients.php?new=1' . (g('next') ? '&next=' . urlencode(g('next')) : '')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="create">
<div class="fg">
<?= input_field('First name *', 'first_name', $v['first_name'] ?? '', 'text', 'required') ?><?= input_field('Middle name', 'middle_name', $v['middle_name'] ?? '') ?><?= input_field('Last name *', 'last_name', $v['last_name'] ?? '', 'text', 'required') ?><?= input_field('Suffix', 'suffix', $v['suffix'] ?? '', 'text', 'maxlength="10"') ?>
<?= input_field('Date of birth *', 'birth_date', $v['birth_date'] ?? '', 'date', 'required max="' . date('Y-m-d') . '"') ?><?= select_field('Sex *', 'sex', ['' => 'Select…', 'male' => 'Male', 'female' => 'Female'], $v['sex'] ?? '', 'required') ?>
<?= select_field('Civil status', 'civil_status', ['' => '—', 'single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated', 'live_in' => 'Live-in'], $v['civil_status'] ?? '') ?>
<?= input_field('Mobile number', 'mobile', $v['mobile'] ?? '', 'tel') ?><?= input_field('Email', 'email', $v['email'] ?? '', 'email') ?>
<div class="span2"><?= input_field('Address *', 'address', $v['address'] ?? '', 'text', 'required') ?></div><?= input_field('Purok / Sitio', 'purok', $v['purok'] ?? '') ?><?= input_field('Barangay *', 'barangay', $v['barangay'] ?? setting('center_barangay', ''), 'text', 'required') ?>
<?= input_field('Emergency contact name', 'emergency_name', $v['emergency_name'] ?? '') ?><?= input_field('Emergency contact number', 'emergency_mobile', $v['emergency_mobile'] ?? '') ?><?= input_field('Relationship', 'emergency_relation', $v['emergency_relation'] ?? '') ?>
</div><div class="actions mt"><button class="btn">Save patient</button><a class="btn sec" href="<?= url('patients.php') ?>">Cancel</a></div></form></div>
<?php endif; ?>
<div class="card"><form class="filters" method="get"><?= input_field('Search by patient ID, full name or mobile number', 'q', $qs, 'text', 'autofocus') ?><button class="btn"><?= icon('search', 16) ?> Search</button>
<?php if ($canEdit): ?><a class="btn sec" style="margin-left:auto" href="<?= url('patients.php?new=1') ?>"><?= icon('plus', 16) ?> Register new patient</a><?php endif; ?></form>
<div class="tw"><table><thead><tr><th>Patient ID</th><th>Name</th><th>Age / Sex</th><th>Mobile</th><th>Address</th><th>Account</th><th>Last visit</th><th></th></tr></thead><tbody>
<?php foreach ($list as $p): ?><tr><td class="nowrap"><b><?= e($p['patient_code']) ?></b></td><td><?= e(pname($p)) ?></td><td><?= age_of($p['birth_date']) ?> / <?= e(ucfirst($p['sex'])) ?></td><td><?= e($p['mobile'] ?: '—') ?></td><td class="small"><?= e(trim(($p['purok'] ? $p['purok'] . ', ' : '') . $p['barangay'])) ?></td><td><?= $p['user_id'] ? '<span class="badge b-ok">Online</span>' : '<span class="badge b-muted">Walk-in</span>' ?></td><td class="nowrap"><?= e(fmt_date($p['last_visit'])) ?></td>
<td><div class="actions"><a class="btn sm" href="<?= url('patient.php?id=' . $p['id']) ?>">Open</a><?php if (can('appointments.manage')): ?><a class="btn sec sm" href="<?= url('book.php?patient=' . $p['id']) ?>">Book</a><?php endif; ?><?php if (can('queue.checkin')): ?><a class="btn sec sm" href="<?= url('walkin.php?patient=' . $p['id']) ?>">Walk-in</a><?php endif; ?></div></td></tr>
<?php endforeach; if (!$list) { echo empty_row(8, $qs !== '' ? 'No patient found.' : 'No patients yet.'); } ?></tbody></table></div></div>
<?php page_end();
