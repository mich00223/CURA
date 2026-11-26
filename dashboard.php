<?php
require __DIR__ . '/includes/bootstrap.php';

$u = require_login();
if ($u['role'] === 'super_admin') {
    require __DIR__ . '/dashboards/super_admin.php';
    exit;
}
if ($u['role'] === 'resident') {
    redirect('my_appointments.php');
}
require_perm('queue.view');

$pageTitle = 'Dashboard';
$residentCount = (int) val('SELECT COUNT(*) FROM patients');
$todayAppointments = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status NOT IN ('cancelled', 'rescheduled', 'no_show')");
$scheduledAppointments = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status IN ('pending', 'confirmed')");
$queueStatuses = implode(',', array_fill(0, count(ACTIVE_QUEUE), '?'));
$activeQueue = (int) val(
    "SELECT COUNT(*) FROM visits v JOIN appointments a ON a.id = v.appointment_id WHERE v.visit_date = CURDATE() AND a.status IN ($queueStatuses)",
    ACTIVE_QUEUE
);
$medicineAlerts = 0;
if (can('inventory.view')) {
    $medicineAlerts = count(array_filter(stock_summary(), function ($medicine) {
        return stock_status($medicine) !== 'ok';
    }));
}
$queue = rows(
    "SELECT v.id AS visit_id, v.queue_no, v.priority, a.status, p.id AS patient_id, p.first_name, p.middle_name, p.last_name, p.suffix, s.name AS service,
        n.first_name AS nurse_first, n.last_name AS nurse_last, d.first_name AS doctor_first, d.last_name AS doctor_last
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN health_services s ON s.id = a.service_id
     JOIN patients p ON p.id = v.patient_id
     LEFT JOIN users n ON n.id = v.nurse_id
     LEFT JOIN users d ON d.id = v.doctor_id
     WHERE v.visit_date = CURDATE() AND a.status IN ($queueStatuses)
     ORDER BY v.priority = 'urgent' DESC, v.queue_no
     LIMIT 10",
    ACTIVE_QUEUE
);

page_start($pageTitle);
echo '<div class="kpi-grid">';
echo kpi('Registered Residents', number_format($residentCount), 'users', 'Patient profiles');
echo kpi("Today's Appointments", number_format($todayAppointments), 'calendar', number_format($scheduledAppointments) . ' still scheduled', 'warning');
echo kpi('Active Queue', number_format($activeQueue), 'activity', "Today's visits in progress");
if (can('inventory.view')) {
    echo kpi('Medicine Alerts', number_format($medicineAlerts), 'box', $medicineAlerts ? 'Low or out of stock' : 'Stock levels healthy', $medicineAlerts ? 'danger' : 'success');
}
echo '</div>';

echo '<div class="card"><h2>Today\'s Patient Queue <a class="btn sec sm" href="' . e(url('queue.php')) . '">Manage queue</a></h2>';
echo '<p class="muted small">Live visits currently checked in or in progress.</p><div class="tw"><table><thead><tr><th>Queue</th><th>Resident Name</th><th>Service Type</th><th>Assigned Staff</th><th>Status</th><th>Action</th></tr></thead><tbody>';
if (!$queue) {
    echo empty_row(6, 'There are no active visits in the queue today.');
} else {
    foreach ($queue as $visit) {
        $staff = [];
        if ($visit['nurse_first']) {
            $staff[] = 'Nurse ' . trim($visit['nurse_first'] . ' ' . $visit['nurse_last']);
        }
        if ($visit['doctor_first']) {
            $staff[] = 'Dr. ' . trim($visit['doctor_first'] . ' ' . $visit['doctor_last']);
        }
        $canOpenConsult = can('consult.view') && in_array($visit['status'], ['for_doctor', 'in_consultation'], true);
        $actionUrl = $canOpenConsult
            ? url('consult.php?visit=' . (int) $visit['visit_id'])
            : url('queue.php');
        $actionLabel = $canOpenConsult ? 'Open consultation' : 'View queue';
        echo '<tr' . ($visit['priority'] === 'urgent' ? ' class="urgent"' : '') . '>';
        echo '<td class="nowrap"><b>' . (int) $visit['queue_no'] . '</b>' . ($visit['priority'] === 'urgent' ? ' <span class="badge b-bad">URGENT</span>' : '') . '</td>';
        echo '<td><a href="' . e(url('patient.php?id=' . (int) $visit['patient_id'])) . '">' . e(pname($visit)) . '</a></td>';
        echo '<td>' . e($visit['service']) . '</td>';
        echo '<td>' . e($staff ? implode(', ', $staff) : 'Not assigned') . '</td>';
        echo '<td>' . status_badge($visit['status']) . '</td>';
        echo '<td><a class="btn sec sm" href="' . e($actionUrl) . '">' . e($actionLabel) . '</a></td></tr>';
    }
}
echo '</tbody></table></div></div>';
page_end();
