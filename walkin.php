<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('queue.checkin');
$pat = null;
$pid = (int) (is_post() ? p('patient_id') : g('patient'));
if ($pid) { $pat = row('SELECT * FROM patients WHERE id = ? AND is_active = 1', [$pid]); }
if ($pat && is_post()) {
    [$ok, $msg] = register_walkin((int) $pat['id'], (int) p('service_id'), p('reason'), p('urgent') ? 'urgent' : 'normal');
    flash($ok ? 'success' : 'error', $ok ? pname($pat) . ' registered as a walk-in. ' . $msg : $msg);
    if ($ok) { audit('walkin', 'patient', $pat['id'], $msg); redirect('queue.php'); }
}
page_start('Walk-in Patients');
echo '<div class="alert a-warning">' . icon('alert', 16) . ' If the patient needs emergency care, flag them <b>urgent</b> and alert the nurse or doctor immediately. Do not wait for a booking.</div>';
if (!$pat) {
    $qs = g('q');
    echo '<div class="card"><h2>1. Find the patient</h2><form class="filters" method="get">' . input_field('Patient ID, name or mobile number', 'q', $qs, 'text', 'required autofocus') . '<button class="btn">' . icon('search', 16) . ' Search</button></form>';
    if ($qs !== '') {
        $like = '%' . $qs . '%';
        $list = rows("SELECT * FROM patients WHERE is_active = 1 AND (patient_code LIKE ? OR mobile LIKE ? OR CONCAT(first_name,' ',last_name) LIKE ? OR CONCAT(last_name,' ',first_name) LIKE ?) ORDER BY last_name LIMIT 20", [$like, $like, $like, $like]);
        echo '<ul class="list">';
        foreach ($list as $p) { echo '<li><span>' . e(pname($p)) . ' <span class="muted small">' . e($p['patient_code']) . ' · ' . age_of($p['birth_date']) . ' y/o · ' . e($p['mobile']) . '</span></span><a class="btn sm" href="' . url('walkin.php?patient=' . $p['id']) . '">Select</a></li>'; }
        echo '</ul>';
        if (!$list) { echo '<p class="muted">No existing record found.</p>'; }
    }
    echo '<p class="mt">Not found? <a class="btn sec sm" href="' . url('patients.php?new=1&next=walkin') . '">' . icon('plus', 14) . ' Register new patient</a></p></div>';
    page_end(); exit;
}
$services = rows('SELECT id, name FROM health_services WHERE is_active = 1 ORDER BY name');
?>
<div class="card"><h2>2. Walk-in details for <?= e(pname($pat)) ?> <span class="pill"><?= e($pat['patient_code']) ?></span></h2>
<p class="hint">We only collect what we need to serve you. Your information stays private.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="patient_id" value="<?= $pat['id'] ?>">
  <div class="fg"><?php $serviceOptions = ['' => 'Select a service…']; foreach ($services as $service) { $serviceOptions[$service['id']] = $service['name']; } ?>
  <?= select_field('Service', 'service_id', $serviceOptions, p('service_id'), 'required') ?></div>
  <?= textarea_field('Reason for visit', 'reason', p('reason'), 3) ?>
  <label class="check mt"><input type="checkbox" name="urgent" value="1"> <span><b>Urgent</b> — needs immediate staff attention</span></label>
  <div class="actions mt"><button class="btn lg">Add to queue</button><a class="btn sec lg" href="<?= url('walkin.php') ?>">Choose another patient</a></div>
</form></div>
<?php page_end();
