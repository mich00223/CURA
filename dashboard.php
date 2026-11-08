<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$role = $u['role'];
$NA = "('cancelled','rescheduled','no_show')";
$WAITING = "('checked_in','waiting','in_assessment','for_doctor')";

function appt_rows(array $list, bool $showDate = false, string $link = 'appointments.php'): void
{
    echo '<div class="tw"><table><thead><tr><th>Patient</th><th>Service</th>' . ($showDate ? '<th>Date</th>' : '') . '<th>Time</th><th>Status</th></tr></thead><tbody>';
    foreach ($list as $a) {
        echo '<tr><td>' . e(pname($a)) . '<div class="muted small">' . e($a['patient_code']) . '</div></td><td>' . e($a['service']) . '</td>'
            . ($showDate ? '<td class="nowrap">' . e(fmt_date($a['appt_date'])) . '</td>' : '') . '<td class="nowrap">' . e(fmt_time($a['appt_time'])) . '</td><td>' . status_badge($a['status']) . '</td></tr>';
    }
    if (!$list) { echo empty_row($showDate ? 5 : 4, 'No appointments.'); }
    echo '</tbody></table></div>';
}
$base = 'SELECT a.*, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, s.name AS service FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN health_services s ON s.id = a.service_id ';

page_start('Dashboard');

if ($role === 'super_admin') {
    $kResidents = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'resident' AND u.is_active = 1");
    $kToday = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status NOT IN $NA");
    $kPending = (int) val("SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND appt_date >= CURDATE()");
    $kDone = (int) val("SELECT COUNT(*) FROM consultations WHERE status = 'final' AND DATE(finalized_at) = CURDATE()");
    $kDoneAll = (int) val("SELECT COUNT(*) FROM consultations WHERE status = 'final'");
    $kWait = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status IN $WAITING");
    $kStaff = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code <> 'resident' AND u.is_active = 1");
    $stock = stock_summary();
    $kMeds = 0; $low = [];
    foreach ($stock as $m) { if ((int) $m['stock'] > 0) { $kMeds++; } if (stock_status($m) !== 'ok') { $low[] = $m; } }
    echo '<div class="kpis">' . kpi('Registered Residents', $kResidents, 'users') . kpi("Today's Appointments", $kToday, 'calendar') . kpi('Pending Requests', $kPending, 'clock', '', $kPending ? 'warn' : '')
        . kpi('Completed Consultations', $kDone, 'check', 'Today · ' . $kDoneAll . ' all time', 'ok') . kpi('Waiting Patients', $kWait, 'list') . kpi('Active Staff', $kStaff, 'shield')
        . kpi('Available Medicines', $kMeds, 'box') . kpi('Low Stock Alerts', count($low), 'alert', '', $low ? 'bad' : '') . '</div>';

    $lab = []; $val = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $lab[] = date('j', strtotime($d));
        $val[] = (int) val('SELECT COUNT(*) FROM visits WHERE visit_date = ?', [$d]);
    }
    $st = rows("SELECT status, COUNT(*) c FROM appointments WHERE appt_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY status ORDER BY c DESC");
    $top = rows("SELECT s.name, COUNT(*) c FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.appt_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND a.status NOT IN $NA GROUP BY s.id ORDER BY c DESC LIMIT 6");
    echo '<div class="grid g2 mb"><div class="card"><h2>Patient visit trend <span class="muted small">last 14 days</span></h2>' . bars($lab, $val) . '</div>';
    echo '<div class="card"><h2>Appointment statistics <span class="muted small">last 30 days</span></h2>';
    echo $st ? hbars(array_map(function ($r) { return status_label($r['status']); }, $st), array_column($st, 'c')) : '<p class="muted">No appointments yet.</p>';
    echo '</div></div>';
    echo '<div class="grid g2 mb"><div class="card"><h2>Most requested services <span class="muted small">last 30 days</span></h2>';
    echo $top ? hbars(array_column($top, 'name'), array_column($top, 'c')) : '<p class="muted">No data yet.</p>';
    echo '</div><div class="card"><h2>Queue overview <span class="muted small">today</span></h2>';
    $qo = rows("SELECT status, COUNT(*) c FROM appointments WHERE appt_date = CURDATE() AND status IN ('checked_in','waiting','in_assessment','for_doctor','in_consultation','completed') GROUP BY status");
    echo $qo ? hbars(array_map(function ($r) { return status_label($r['status']); }, $qo), array_column($qo, 'c')) : '<p class="muted">No patients in the queue today.</p>';
    echo '<a class="btn sec sm mt" href="' . url('queue.php') . '">Open queue</a></div></div>';
    echo '<div class="grid g2 mb"><div class="card"><h2>Recent appointments <a class="small" href="' . url('appointments.php') . '">View all</a></h2>';
    appt_rows(rows($base . 'ORDER BY a.created_at DESC LIMIT 8'), true);
    echo '</div><div class="card"><h2>Recent patient registrations <a class="small" href="' . url('patients.php') . '">View all</a></h2><ul class="list">';
    foreach (rows('SELECT * FROM patients ORDER BY id DESC LIMIT 6') as $p) {
        echo '<li><span><a href="' . url('patient.php?id=' . $p['id']) . '">' . e(pname($p)) . '</a><div class="muted small">' . e($p['patient_code']) . ' · ' . ($p['user_id'] ? 'Online account' : 'Walk-in record') . '</div></span><span class="muted small">' . e(fmt_date($p['created_at'])) . '</span></li>';
    }
    echo '</ul></div></div>';
    echo '<div class="grid g2"><div class="card"><h2>Recent system activity <a class="small" href="' . url('audit.php') . '">Audit log</a></h2><ul class="list">';
    foreach (rows('SELECT l.*, u.first_name, u.last_name FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 8') as $l) {
        echo '<li><span><b>' . e(str_replace('_', ' ', $l['action'])) . '</b> <span class="muted small">' . e(trim(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? '')) ?: 'system') . '</span></span><span class="muted small">' . e(fmt_dt($l['created_at'])) . '</span></li>';
    }
    echo '</ul></div><div class="card"><h2>Low medicine stock <a class="small" href="' . url('inventory.php') . '">Inventory</a></h2><ul class="list">';
    foreach (array_slice($low, 0, 8) as $m) {
        echo '<li><span>' . e($m['name'] . ' ' . $m['strength']) . '</span><span>' . stock_badge($m) . ' <b>' . (int) $m['stock'] . '</b></span></li>';
    }
    if (!$low) { echo '<li class="muted">All medicines are above their reorder level.</li>'; }
    echo '</ul></div></div>';

} elseif ($role === 'doctor') {
    $k1 = (int) val("SELECT COUNT(*) FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.appt_date = CURDATE() AND a.status NOT IN $NA AND s.requires_doctor = 1");
    $k2 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status = 'for_doctor'");
    $k3 = (int) val("SELECT COUNT(*) FROM consultations WHERE doctor_id = ? AND status = 'final' AND DATE(finalized_at) = CURDATE()", [$u['id']]);
    $k4 = (int) val('SELECT COUNT(*) FROM follow_ups WHERE recommended_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)');
    echo '<div class="kpis">' . kpi("Today's Appointments", $k1, 'calendar') . kpi('Waiting for Consultation', $k2, 'clock', '', $k2 ? 'warn' : '') . kpi('My Completed Today', $k3, 'check', '', 'ok') . kpi('Follow-ups (next 7 days)', $k4, 'activity') . '</div>';
    echo '<div class="card"><h2>Today\'s patient list <a class="small" href="' . url('queue.php') . '">Full queue</a></h2><div class="tw"><table><thead><tr><th>Q#</th><th>Patient</th><th>Service</th><th>Status</th><th></th></tr></thead><tbody>';
    $list = rows("SELECT a.*, v.id AS visit_id, v.queue_no, v.priority, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, s.name AS service FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN patients p ON p.id = a.patient_id JOIN health_services s ON s.id = a.service_id WHERE v.visit_date = CURDATE() AND a.status IN ('for_doctor','in_consultation','in_assessment','completed') AND s.requires_doctor = 1 ORDER BY FIELD(a.status,'in_consultation','for_doctor','in_assessment','completed'), v.priority = 'urgent' DESC, v.queue_no");
    foreach ($list as $a) {
        echo '<tr class="' . ($a['priority'] === 'urgent' && $a['status'] !== 'completed' ? 'urgent' : '') . '"><td class="qno">' . (int) $a['queue_no'] . '</td><td><a href="' . url('patient.php?id=' . $a['patient_id']) . '">' . e(pname($a)) . '</a>' . ($a['priority'] === 'urgent' ? ' <span class="badge b-bad">URGENT</span>' : '') . '<div class="muted small">' . e($a['patient_code']) . '</div></td><td>' . e($a['service']) . '</td><td>' . status_badge($a['status']) . '</td><td>';
        if (in_array($a['status'], ['for_doctor', 'in_consultation', 'completed'], true)) { echo '<a class="btn sm" href="' . url('consult.php?visit=' . $a['visit_id']) . '">' . ($a['status'] === 'completed' ? 'View' : 'Open consultation') . '</a>'; }
        echo '</td></tr>';
    }
    if (!$list) { echo empty_row(5, 'No patients for consultation right now.'); }
    echo '</tbody></table></div></div><div class="grid g2"><div class="card"><h2>Upcoming appointments <span class="muted small">next 7 days</span></h2>';
    appt_rows(rows($base . "WHERE a.appt_date > CURDATE() AND a.appt_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND a.status IN ('pending','confirmed') ORDER BY a.appt_date, a.appt_time LIMIT 10"), true);
    echo '</div><div class="card"><h2>Recent consultation history <a class="small" href="' . url('consultations.php') . '">View all</a></h2><ul class="list">';
    foreach (rows("SELECT c.id, c.visit_id, c.finalized_at, p.first_name, p.middle_name, p.last_name, p.suffix, (SELECT GROUP_CONCAT(description SEPARATOR '; ') FROM diagnoses d WHERE d.consultation_id = c.id) AS dx FROM consultations c JOIN patients p ON p.id = c.patient_id WHERE c.doctor_id = ? AND c.status = 'final' ORDER BY c.finalized_at DESC LIMIT 6", [$u['id']]) as $c) {
        echo '<li><span><a href="' . url('consult.php?visit=' . $c['visit_id']) . '">' . e(pname($c)) . '</a><div class="muted small">' . e(mb_substr((string) $c['dx'], 0, 60)) . '</div></span><span class="muted small">' . e(fmt_date($c['finalized_at'])) . '</span></li>';
    }
    echo '</ul></div></div>';

} elseif ($role === 'nurse') {
    $k1 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status IN ('checked_in','waiting','in_assessment')");
    $k2 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status = 'for_doctor'");
    $k3 = (int) val('SELECT COUNT(DISTINCT visit_id) FROM vital_signs WHERE recorded_by = ? AND DATE(recorded_at) = CURDATE()', [$u['id']]);
    $k4 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status NOT IN $NA");
    echo '<div class="kpis">' . kpi('Patients for Assessment', $k1, 'activity', '', $k1 ? 'warn' : '') . kpi('Waiting for Doctor', $k2, 'clock') . kpi('Assessments Done Today', $k3, 'check', '', 'ok') . kpi("Today's Appointments", $k4, 'calendar') . '</div>';
    echo '<div class="card"><h2>Daily queue <a class="small" href="' . url('queue.php') . '">Open queue board</a></h2><div class="tw"><table><thead><tr><th>Q#</th><th>Patient</th><th>Service</th><th>Arrived</th><th>Status</th><th></th></tr></thead><tbody>';
    $list = rows("SELECT a.*, v.id AS visit_id, v.queue_no, v.priority, v.arrived_at, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, s.name AS service FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN patients p ON p.id = a.patient_id JOIN health_services s ON s.id = a.service_id WHERE v.visit_date = CURDATE() AND a.status IN ('checked_in','waiting','in_assessment','for_doctor','in_consultation') ORDER BY v.priority = 'urgent' DESC, v.queue_no");
    foreach ($list as $a) {
        echo '<tr class="' . ($a['priority'] === 'urgent' ? 'urgent' : '') . '"><td class="qno">' . (int) $a['queue_no'] . '</td><td><a href="' . url('patient.php?id=' . $a['patient_id']) . '">' . e(pname($a)) . '</a>' . ($a['priority'] === 'urgent' ? ' <span class="badge b-bad">URGENT</span>' : '') . '<div class="muted small">' . e($a['patient_code']) . '</div></td><td>' . e($a['service']) . '</td><td class="nowrap">' . e(fmt_time($a['arrived_at'])) . '</td><td>' . status_badge($a['status']) . '</td><td>';
        if (in_array($a['status'], ['checked_in', 'waiting', 'in_assessment'], true)) { echo '<a class="btn sm" href="' . url('vitals.php?visit=' . $a['visit_id']) . '">Vital signs</a>'; }
        echo '</td></tr>';
    }
    if (!$list) { echo empty_row(6, 'No patients in the queue.'); }
    echo '</tbody></table></div></div>';

} elseif ($role === 'receptionist') {
    $k1 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status NOT IN $NA");
    $k2 = (int) val("SELECT COUNT(*) FROM appointments WHERE status = 'pending' AND appt_date >= CURDATE()");
    $k3 = (int) val('SELECT COUNT(*) FROM visits WHERE visit_date = CURDATE()');
    $k4 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND source = 'walkin'");
    $k5 = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status IN $WAITING");
    echo '<div class="kpis">' . kpi("Today's Appointments", $k1, 'calendar') . kpi('Pending Requests', $k2, 'clock', '', $k2 ? 'warn' : '') . kpi('Checked-in Patients', $k3, 'check', '', 'ok') . kpi('Walk-in Patients', $k4, 'users') . kpi('Waiting Queue', $k5, 'list') . '</div>';
    echo '<div class="grid g2"><div class="card"><h2>Pending requests <a class="small" href="' . url('appointments.php?status=pending') . '">Manage</a></h2>';
    appt_rows(rows($base . "WHERE a.status = 'pending' AND a.appt_date >= CURDATE() ORDER BY a.appt_date, a.appt_time LIMIT 10"), true);
    echo '</div><div class="card"><h2>Expected today <a class="small" href="' . url('queue.php') . '">Queue</a></h2>';
    appt_rows(rows($base . "WHERE a.appt_date = CURDATE() AND a.status IN ('pending','confirmed') ORDER BY a.appt_time LIMIT 10"));
    echo '</div></div>';

} else { // resident
    $pat = patient_for_user((int) $u['id']);
    if (!$pat) { echo '<div class="card empty"><h2>No patient profile found</h2><p>Please contact the health center.</p></div>'; page_end(); exit; }
    $next = row($base . "WHERE a.patient_id = ? AND a.appt_date >= CURDATE() AND a.status IN ('pending','confirmed','checked_in','waiting','in_assessment','for_doctor','in_consultation') ORDER BY a.appt_date, a.appt_time LIMIT 1", [$pat['id']]);
    echo '<div class="card" style="background:linear-gradient(135deg,var(--blue),#1E40AF);color:#fff;border:0"><h2 style="font-size:24px">Hello, ' . e($u['first_name']) . '!</h2><p style="color:#DBEAFE;margin:6px 0 16px">Patient ID: <b>' . e($pat['patient_code']) . '</b>. Need a checkup? Book your visit online.</p><a class="btn lg" style="background:#fff;color:var(--blue);border-color:#fff" href="' . url('book.php') . '">' . icon('plus', 20) . ' Book Appointment</a></div>';
    echo '<div class="grid g2 mb"><div class="card"><h2>Next appointment</h2>';
    if ($next) {
        echo '<p style="font-size:20px;font-weight:800;margin:0">' . e(fmt_date($next['appt_date'])) . ' · ' . e(fmt_time($next['appt_time'])) . '</p><p class="muted">' . e($next['service']) . '</p><p>Status: ' . status_badge($next['status']) . '</p><a class="btn sec sm" href="' . url('my_appointments.php') . '">Manage appointments</a>';
    } else { echo '<p class="muted">You have no upcoming appointments.</p>'; }
    echo '</div><div class="card"><h2>Medical record summary</h2><dl class="kv">';
    $cnt = (int) val("SELECT COUNT(*) FROM consultations WHERE patient_id = ? AND status = 'final'", [$pat['id']]);
    $last = val("SELECT MAX(finalized_at) FROM consultations WHERE patient_id = ? AND status = 'final'", [$pat['id']]);
    $vs = row('SELECT * FROM vital_signs WHERE patient_id = ? ORDER BY id DESC LIMIT 1', [$pat['id']]);
    echo '<dt>Consultations</dt><dd>' . $cnt . '</dd><dt>Last visit</dt><dd>' . e(fmt_date($last)) . '</dd><dt>Allergies</dt><dd>' . e($pat['allergies'] ?: 'None recorded') . '</dd><dt>Latest vitals</dt><dd>' . ($vs ? e(($vs['bp_systolic'] ? $vs['bp_systolic'] . '/' . $vs['bp_diastolic'] . ' mmHg' : '') . ($vs['weight_kg'] ? ' · ' . $vs['weight_kg'] . ' kg' : '')) : '—') . '</dd></dl><a class="btn sec sm mt" href="' . url('my_records.php') . '">View my records</a></div></div>';
    echo '<div class="grid g2"><div class="card"><h2>Available health services</h2><ul class="list">';
    foreach (rows('SELECT id, name, description FROM health_services WHERE is_active = 1 ORDER BY name') as $s) {
        echo '<li><span><b>' . e($s['name']) . '</b><div class="muted small">' . e($s['description']) . '</div></span><a class="btn sm" href="' . url('book.php?service=' . $s['id']) . '">Book</a></li>';
    }
    echo '</ul></div><div><div class="card"><h2>Recent visits</h2><ul class="list">';
    foreach (rows($base . "WHERE a.patient_id = ? AND a.status = 'completed' ORDER BY a.appt_date DESC LIMIT 5", [$pat['id']]) as $a) {
        echo '<li><span>' . e($a['service']) . '</span><span class="muted small">' . e(fmt_date($a['appt_date'])) . '</span></li>';
    }
    if (!$cnt && !val("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'completed'", [$pat['id']])) { echo '<li class="muted">No completed visits yet.</li>'; }
    echo '</ul></div><div class="card"><h2>Notifications <a class="small" href="' . url('notifications.php') . '">All</a></h2><ul class="list">';
    foreach (rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 4', [$u['id']]) as $n) {
        echo '<li><span><b>' . e($n['title']) . '</b><div class="muted small">' . e($n['message']) . '</div></span></li>';
    }
    echo '</ul></div></div></div>';
}
page_end();
