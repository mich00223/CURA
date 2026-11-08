<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('reports');
$from = g('from') ?: date('Y-m-01');
$to = g('to') ?: date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$NA = "('cancelled','rescheduled','no_show')";

// Every report section is built from real database rows: [title, [headers], [rows]]
function build_reports(string $from, string $to): array
{
    $S = [];
    $R = function ($sql, $p = []) { return rows($sql, $p); };
    $S['summary'] = ['Summary for ' . fmt_date($from) . ' – ' . fmt_date($to), ['Measure', 'Value'], [
        ['Total registered residents (all time)', (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'resident' AND u.is_active = 1")],
        ['Total patient profiles (all time)', (int) val('SELECT COUNT(*) FROM patients WHERE is_active = 1')],
        ['Appointments in period', (int) val('SELECT COUNT(*) FROM appointments WHERE appt_date BETWEEN ? AND ?', [$from, $to])],
        ['Patient visits (checked in)', (int) val('SELECT COUNT(*) FROM visits WHERE visit_date BETWEEN ? AND ?', [$from, $to])],
        ['Completed consultations', (int) val("SELECT COUNT(*) FROM consultations WHERE status = 'final' AND DATE(finalized_at) BETWEEN ? AND ?", [$from, $to])],
        ['Cancelled appointments', (int) val("SELECT COUNT(*) FROM appointments WHERE status = 'cancelled' AND appt_date BETWEEN ? AND ?", [$from, $to])],
        ['No-show appointments', (int) val("SELECT COUNT(*) FROM appointments WHERE status = 'no_show' AND appt_date BETWEEN ? AND ?", [$from, $to])],
    ]];
    $S['daily'] = ['Daily patient visits', ['Date', 'Visits', 'Completed', 'Cancelled'], array_map(function ($r) { return [fmt_date($r['d']), (int) $r['v'], (int) $r['c'], (int) $r['x']]; },
        $R("SELECT v.visit_date AS d, COUNT(*) v, SUM(a.status = 'completed') c, SUM(a.status = 'cancelled') x FROM visits v JOIN appointments a ON a.id = v.appointment_id WHERE v.visit_date BETWEEN ? AND ? GROUP BY v.visit_date ORDER BY v.visit_date", [$from, $to]))];
    $S['monthly'] = ['Monthly patient visits', ['Month', 'Visits'], array_map(function ($r) { return [date('F Y', strtotime($r['m'] . '-01')), (int) $r['v']]; },
        $R("SELECT DATE_FORMAT(visit_date, '%Y-%m') m, COUNT(*) v FROM visits WHERE visit_date BETWEEN ? AND ? GROUP BY m ORDER BY m", [$from, $to]))];
    $S['services'] = ['Most requested services', ['Service', 'Appointments'], array_map(function ($r) { return [$r['name'], (int) $r['c']]; },
        $R("SELECT s.name, COUNT(*) c FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.appt_date BETWEEN ? AND ? AND a.status NOT IN ('cancelled','rescheduled','no_show') GROUP BY s.id ORDER BY c DESC", [$from, $to]))];
    $S['status'] = ['Appointments by status', ['Status', 'Count'], array_map(function ($r) { return [status_label($r['status']), (int) $r['c']]; },
        $R('SELECT status, COUNT(*) c FROM appointments WHERE appt_date BETWEEN ? AND ? GROUP BY status ORDER BY c DESC', [$from, $to]))];
    $S['cancel'] = ['Cancelled and no-show appointments', ['ID', 'Date', 'Service', 'Status', 'Reason'], array_map(function ($r) { return [$r['appt_code'], fmt_date($r['appt_date']), $r['name'], status_label($r['status']), (string) $r['cancel_reason']]; },
        $R("SELECT a.appt_code, a.appt_date, s.name, a.status, a.cancel_reason FROM appointments a JOIN health_services s ON s.id = a.service_id WHERE a.status IN ('cancelled','no_show') AND a.appt_date BETWEEN ? AND ? ORDER BY a.appt_date DESC", [$from, $to]))];
    $S['consults'] = ['Completed consultations (no patient names)', ['Date', 'Doctor', 'Diagnosis'], array_map(function ($r) { return [fmt_date($r['f']), 'Dr. ' . $r['last_name'], (string) $r['dx']]; },
        $R("SELECT DATE(c.finalized_at) f, d.last_name, (SELECT GROUP_CONCAT(description SEPARATOR '; ') FROM diagnoses x WHERE x.consultation_id = c.id) dx FROM consultations c JOIN users d ON d.id = c.doctor_id WHERE c.status = 'final' AND DATE(c.finalized_at) BETWEEN ? AND ? ORDER BY c.finalized_at DESC", [$from, $to]))];
    if (can('reports.demographics')) {
        $S['age'] = ['Patient demographics — age group and sex (aggregate)', ['Age group', 'Male', 'Female', 'Total'], array_map(function ($r) { return [$r['g'], (int) $r['m'], (int) $r['f'], (int) $r['t']]; },
            $R("SELECT CASE WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 5 THEN '0-4' WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 18 THEN '5-17' WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 60 THEN '18-59' ELSE '60+' END g, SUM(sex = 'male') m, SUM(sex = 'female') f, COUNT(*) t FROM patients WHERE is_active = 1 GROUP BY g ORDER BY MIN(birth_date) DESC"))];
        $S['purok'] = ['Patients per Purok / Sitio (aggregate)', ['Purok / Sitio', 'Patients'], array_map(function ($r) { return [$r['pk'], (int) $r['c']]; },
            $R("SELECT COALESCE(NULLIF(purok, ''), '(not specified)') pk, COUNT(*) c FROM patients WHERE is_active = 1 GROUP BY pk ORDER BY c DESC"))];
    }
    if (can('reports.inventory')) {
        $inv = stock_summary();
        $S['inventory'] = ['Medicine inventory', ['Medicine', 'Form', 'Available (unexpired)', 'Expired qty', 'Reorder level', 'Status'], array_map(function ($m) { return [$m['name'] . ' ' . $m['strength'], $m['form'], (int) $m['stock'], (int) $m['expired_qty'], (int) $m['reorder_level'], ['out' => 'Out of stock', 'low' => 'Low stock', 'ok' => 'In stock'][stock_status($m)]]; }, $inv)];
        $S['low'] = ['Low stock medicines', ['Medicine', 'Available', 'Reorder level'], array_values(array_map(function ($m) { return [$m['name'] . ' ' . $m['strength'], (int) $m['stock'], (int) $m['reorder_level']]; }, array_filter($inv, function ($m) { return stock_status($m) !== 'ok'; })))];
        $S['expired'] = ['Expired medicines', ['Medicine', 'Batch', 'Expired on', 'Quantity left'], array_map(function ($r) { return [$r['name'] . ' ' . $r['strength'], $r['batch_no'], fmt_date($r['expiry_date']), (int) $r['qty_available']]; },
            $R("SELECT m.name, m.strength, b.batch_no, b.expiry_date, b.qty_available FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id WHERE b.expiry_date < CURDATE() AND b.qty_available > 0 ORDER BY b.expiry_date"))];
        $S['dispensing'] = ['Prescription and dispensing history', ['Date', 'Patient ID', 'Medicine', 'Batch', 'Qty', 'Dispensed by'], array_map(function ($r) { return [fmt_dt($r['created_at']), $r['patient_code'], $r['medicine_name'], $r['batch_no'], (int) $r['quantity'], $r['first_name'] . ' ' . $r['last_name']]; },
            $R("SELECT md.created_at, p.patient_code, pi.medicine_name, b.batch_no, md.quantity, u.first_name, u.last_name FROM medicine_dispensations md JOIN prescription_items pi ON pi.id = md.prescription_item_id JOIN prescriptions rx ON rx.id = pi.prescription_id JOIN patients p ON p.id = rx.patient_id JOIN medicine_batches b ON b.id = md.batch_id JOIN users u ON u.id = md.dispensed_by WHERE DATE(md.created_at) BETWEEN ? AND ? ORDER BY md.id DESC", [$from, $to]))];
        $S['rx'] = ['Prescriptions issued', ['Date', 'Patient ID', 'Doctor', 'Items', 'Status'], array_map(function ($r) { return [fmt_dt($r['created_at']), $r['patient_code'], 'Dr. ' . $r['last_name'], (int) $r['n'], ucfirst($r['status'])]; },
            $R("SELECT rx.created_at, p.patient_code, d.last_name, rx.status, (SELECT COUNT(*) FROM prescription_items i WHERE i.prescription_id = rx.id) n FROM prescriptions rx JOIN consultations c ON c.id = rx.consultation_id JOIN patients p ON p.id = rx.patient_id JOIN users d ON d.id = rx.doctor_id WHERE c.status = 'final' AND DATE(rx.created_at) BETWEEN ? AND ? ORDER BY rx.id DESC", [$from, $to]))];
    }
    return $S;
}
$reports = build_reports($from, $to);
$ex = g('export');
if ($ex !== '' && isset($reports[$ex])) {
    audit('report_exported', 'report', null, $ex . ' ' . $from . '..' . $to);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cura-' . preg_replace('/[^a-z]/', '', $ex) . '-' . $from . '_' . $to . '.csv"');
    echo "\xEF\xBB\xBF";   // so Excel reads UTF-8 correctly
    $o = fopen('php://output', 'w');
    fputcsv($o, [$reports[$ex][0]]);
    fputcsv($o, $reports[$ex][1]);
    foreach ($reports[$ex][2] as $r) {
        fputcsv($o, array_map(function ($c) { $c = (string) $c; return (strlen($c) && strpos('=+-@', $c[0]) !== false) ? "'" . $c : $c; }, $r));   // blocks spreadsheet formula injection
    }
    fclose($o);
    exit;
}
audit('view_reports', 'report', null, $from . '..' . $to);
page_start('Reports');
?>
<div class="card"><form class="filters" method="get"><?= input_field('From', 'from', $from, 'date') ?><?= input_field('To', 'to', $to, 'date') ?><button class="btn">Apply dates</button>
<button type="button" class="btn sec" onclick="window.print()">Print / Save as PDF</button></form>
<p class="hint">All figures are calculated live from the database. Use <b>Export CSV</b> (opens in Excel) or the browser's <b>Print → Save as PDF</b>.</p></div>
<?php foreach ($reports as $key => $r): ?>
<div class="card"><h2><?= e($r[0]) ?> <a class="btn sec sm" href="<?= url('reports.php?export=' . $key . '&from=' . urlencode($from) . '&to=' . urlencode($to)) ?>">Export CSV</a></h2>
<div class="tw"><table><thead><tr><?php foreach ($r[1] as $h) { echo '<th>' . e($h) . '</th>'; } ?></tr></thead><tbody>
<?php foreach ($r[2] as $row) { echo '<tr>'; foreach ($row as $c) { echo '<td>' . e($c) . '</td>'; } echo '</tr>'; } if (!$r[2]) { echo empty_row(count($r[1]), 'No data for this period.'); } ?></tbody></table></div></div>
<?php endforeach; page_end();
