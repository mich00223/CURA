<?php
if (!function_exists('require_role')) {
    require_once dirname(__DIR__) . '/includes/bootstrap.php';
}
$u = require_role('super_admin');

function admin_dashboard_trend(int $current, int $previous, bool $lowerIsBetter = false): string
{
    $delta = $current - $previous;
    if ($delta === 0) {
        $class = 'trend-flat';
        $change = 'No change';
    } else {
        $improved = $lowerIsBetter ? $delta < 0 : $delta > 0;
        $class = $improved ? 'trend-good' : 'trend-watch';
        $change = ($delta > 0 ? '+' : '') . number_format($delta);
    }

    return '<span class="stat-trend ' . $class . '">' . e($change) . ' vs last week</span>';
}

function admin_dashboard_stat(string $label, string $value, string $iconName, string $description, string $trend, string $href): string
{
    return '<article class="admin-stat"><div class="stat-top"><span class="stat-icon">' . icon($iconName, 21) . '</span><span class="stat-context">' . e($description) . '</span></div>'
        . '<h2 class="stat-label">' . e($label) . '</h2><p class="stat-value">' . e($value) . '</p>'
        . '<div class="stat-bottom">' . $trend . '<a class="stat-link" href="' . e(url($href)) . '">View all ' . icon('arrow-up-right', 14) . '</a></div></article>';
}

function admin_dashboard_chart(string $id, string $title, string $description, string $href, array $labels, array $values, string $type): void
{
    $total = array_sum(array_map('intval', $values));
    echo '<article class="dashboard-widget chart-widget"><header class="widget-header"><div><h2>' . e($title) . '</h2><p>' . e($description) . '</p></div><a class="view-all" href="' . e(url($href)) . '">View all ' . icon('arrow-up-right', 14) . '</a></header>';
    if ($total < 1) {
        echo '<div class="empty-state"><span class="empty-icon">' . icon('chart', 22) . '</span><p>No ' . e(strtolower($title)) . ' data is available for this period.</p></div>';
    } else {
        echo '<div class="chart-frame" data-chart-frame><div class="chart-skeleton" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>';
        echo '<canvas id="' . e($id) . '" role="img" aria-label="' . e($title) . ' chart"></canvas>';
        echo '<div class="chart-fallback" hidden><p>The chart library could not load. The data is still available below.</p><ul>';
        foreach ($labels as $index => $label) {
            echo '<li><span>' . e((string) $label) . '</span><strong>' . number_format((int) ($values[$index] ?? 0)) . '</strong></li>';
        }
        echo '</ul></div></div>';
        echo '<script type="application/json" data-chart-data="' . e($id) . '">' . json_encode(
            ['type' => $type, 'labels' => array_values($labels), 'values' => array_values($values)],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
        ) . '</script>';
    }
    echo '</article>';
}

$months = (int) g('months', '12');
if (!in_array($months, [6, 12, 24], true)) {
    $months = 12;
}

$totalPatients = (int) val('SELECT COUNT(*) FROM patients');
$patientsThisWeek = (int) val('SELECT COUNT(*) FROM patients WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
$patientsLastWeek = (int) val('SELECT COUNT(*) FROM patients WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND created_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
$totalStaff = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code <> 'resident' AND u.is_active = 1");
$staffThisWeek = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code <> 'resident' AND u.is_active = 1 AND u.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$staffLastWeek = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code <> 'resident' AND u.is_active = 1 AND u.created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND u.created_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$todayAppointments = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status NOT IN ('cancelled', 'rescheduled', 'no_show')");
$lastWeekAppointments = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status NOT IN ('cancelled', 'rescheduled', 'no_show')");
$monthVisits = (int) val("SELECT COUNT(*) FROM visits WHERE visit_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND visit_date <= CURDATE()");
$visitsThisWeek = (int) val('SELECT COUNT(*) FROM visits WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND visit_date <= CURDATE()');
$visitsLastWeek = (int) val('SELECT COUNT(*) FROM visits WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND visit_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
$stockSummary = stock_summary();
$lowStock = array_values(array_filter($stockSummary, function ($medicine) {
    return stock_status($medicine) !== 'ok';
}));
$historicalLowStock = (int) val(
    "SELECT COUNT(*) FROM (
        SELECT m.id, m.reorder_level,
            COALESCE(SUM(CASE
                WHEN b.date_received <= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    AND b.expiry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                THEN b.qty_available - COALESCE(tx.quantity_after, 0)
                ELSE 0
            END), 0) AS stock
        FROM medicines m
        LEFT JOIN medicine_batches b ON b.medicine_id = m.id
        LEFT JOIN (
            SELECT batch_id, SUM(quantity) AS quantity_after
            FROM inventory_transactions
            WHERE batch_id IS NOT NULL AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY batch_id
        ) tx ON tx.batch_id = b.id
        WHERE m.is_active = 1 AND m.created_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY m.id, m.reorder_level
    ) historical_stock
    WHERE stock <= reorder_level"
);

$firstMonth = (new DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');
$visitRows = rows(
    "SELECT DATE_FORMAT(visit_date, '%Y-%m') AS period, COUNT(*) AS total
     FROM visits
     WHERE visit_date >= ? AND visit_date <= CURDATE()
     GROUP BY period ORDER BY period",
    [$firstMonth->format('Y-m-d')]
);
$visitsByMonth = [];
foreach ($visitRows as $visitRow) {
    $visitsByMonth[$visitRow['period']] = (int) $visitRow['total'];
}
$visitLabels = [];
$visitValues = [];
for ($i = 0; $i < $months; $i++) {
    $month = $firstMonth->modify('+' . $i . ' months');
    $period = $month->format('Y-m');
    $visitLabels[] = $month->format('M Y');
    $visitValues[] = $visitsByMonth[$period] ?? 0;
}

$purokRows = rows(
    "SELECT COALESCE(NULLIF(TRIM(purok), ''), 'Not specified') AS zone, COUNT(*) AS total
     FROM patients GROUP BY zone ORDER BY total DESC, zone ASC LIMIT 8"
);
$purokLabels = array_column($purokRows, 'zone');
$purokValues = array_map('intval', array_column($purokRows, 'total'));

$statusRows = rows(
    'SELECT status, COUNT(*) AS total FROM appointments WHERE appt_date >= ? AND appt_date <= CURDATE() GROUP BY status',
    [$firstMonth->format('Y-m-d')]
);
$statusCounts = [];
foreach ($statusRows as $statusRow) {
    $statusCounts[$statusRow['status']] = (int) $statusRow['total'];
}
$statusOrder = ['pending', 'confirmed', 'checked_in', 'waiting', 'in_assessment', 'for_doctor', 'in_consultation', 'completed', 'cancelled', 'rescheduled', 'no_show'];
$statusLabels = [];
$statusValues = [];
foreach ($statusOrder as $status) {
    if (isset($statusCounts[$status])) {
        $statusLabels[] = status_label($status);
        $statusValues[] = $statusCounts[$status];
    }
}

$ageRows = rows(
    "SELECT CASE
        WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 5 THEN 'Under 5'
        WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 18 THEN '5–17'
        WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 60 THEN '18–59'
        ELSE '60+'
     END AS age_group, COUNT(*) AS total
     FROM patients GROUP BY age_group"
);
$ageCounts = [];
foreach ($ageRows as $ageRow) {
    $ageCounts[$ageRow['age_group']] = (int) $ageRow['total'];
}
$ageLabels = ['Under 5', '5–17', '18–59', '60+'];
$ageValues = array_map(function ($label) use ($ageCounts) {
    return $ageCounts[$label] ?? 0;
}, $ageLabels);

$registrations = rows(
    "SELECT p.id, p.patient_code, p.first_name, p.middle_name, p.last_name, p.suffix, p.purok, p.created_at,
        CASE WHEN u.id IS NULL THEN 'Assisted registration' ELSE 'Online account' END AS registration_type
     FROM patients p LEFT JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC, p.id DESC LIMIT 8"
);
$activities = rows(
    "SELECT al.action, al.entity, al.created_at, u.first_name, u.last_name, r.name AS role_name
     FROM audit_logs al
     LEFT JOIN users u ON u.id = al.user_id
     LEFT JOIN roles r ON r.id = u.role_id
     WHERE al.entity IN ('user', 'appointment', 'medicine', 'batch', 'service', 'schedule', 'closure', 'settings', 'system', 'report')
       AND al.action NOT IN ('access_denied', 'view_reports', 'report_exported', 'login_failed')
       AND (r.code IS NULL OR r.code <> 'resident')
     ORDER BY al.created_at DESC, al.id DESC LIMIT 8"
);

$alerts = [];
foreach ($lowStock as $medicine) {
    $out = (int) $medicine['stock'] <= 0;
    $alerts[] = [
        'type' => $out ? 'critical' : 'warning',
        'title' => $out ? 'Out of stock' : 'Low stock',
        'message' => medicine_label($medicine) . ' · ' . number_format((int) $medicine['stock']) . ' available',
        'href' => 'inventory.php',
    ];
}
foreach ($stockSummary as $medicine) {
    if (count($alerts) >= 5) {
        break;
    }
    if (!empty($medicine['next_expiry']) && $medicine['next_expiry'] <= date('Y-m-d', strtotime('+30 days'))) {
        $alerts[] = [
            'type' => 'notice',
            'title' => 'Medicine expiring soon',
            'message' => medicine_label($medicine) . ' · ' . fmt_date($medicine['next_expiry']),
            'href' => 'inventory.php',
        ];
    }
}
$greeting = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 18 ? 'Good afternoon' : 'Good evening');
$roleLabel = 'Super Admin';
$searchBy = ['registration' => 'registrationSearch', 'activity' => 'activitySearch'];

page_start('Dashboard', ['admin_dashboard' => true]);
?>
<div class="admin-dashboard">
  <section class="dashboard-welcome" aria-labelledby="dashboardGreeting">
    <div>
      <p class="dashboard-eyebrow"><?= e(date('l, F j, Y')) ?> <span aria-hidden="true">·</span> <?= e($roleLabel) ?></p>
      <h2 id="dashboardGreeting"><?= e($greeting) ?>, <?= e($u['first_name']) ?></h2>
      <p>Here is your health center overview for today. Keep an eye on appointments, stock, and community registrations.</p>
    </div>
    <nav class="quick-actions" aria-label="Dashboard quick actions">
      <a class="btn sec" href="<?= e(url('appointments.php')) ?>"><?= icon('calendar', 17) ?> Appointments</a>
      <a class="btn sec" href="<?= e(url('patients.php?new=1')) ?>"><?= icon('plus', 17) ?> Register patient</a>
      <a class="btn" href="<?= e(url('walkin.php')) ?>"><?= icon('arrow-up-right', 17) ?> Check in walk-in</a>
    </nav>
  </section>

  <section class="admin-stat-grid" aria-label="Health center statistics">
    <?= admin_dashboard_stat('Total patients', number_format($totalPatients), 'users', 'All patient profiles', admin_dashboard_trend($patientsThisWeek, $patientsLastWeek), 'patients.php') ?>
    <?= admin_dashboard_stat('Total staff', number_format($totalStaff), 'shield', 'Active staff accounts', admin_dashboard_trend($staffThisWeek, $staffLastWeek), 'users.php') ?>
    <?= admin_dashboard_stat("Today's appointments", number_format($todayAppointments), 'calendar', 'Scheduled for today', admin_dashboard_trend($todayAppointments, $lastWeekAppointments), 'appointments.php') ?>
    <?= admin_dashboard_stat('Visits this month', number_format($monthVisits), 'activity', 'Completed check-ins', admin_dashboard_trend($visitsThisWeek, $visitsLastWeek), 'reports.php') ?>
    <?= admin_dashboard_stat('Low-stock medicines', number_format(count($lowStock)), 'box', 'Below reorder level', admin_dashboard_trend(count($lowStock), $historicalLowStock, true), 'inventory.php') ?>
    <?= admin_dashboard_stat('New registrations', number_format($patientsThisWeek), 'plus', 'Patients added this week', admin_dashboard_trend($patientsThisWeek, $patientsLastWeek), 'patients.php') ?>
  </section>

  <section class="dashboard-section" aria-labelledby="analyticsHeading">
    <div class="section-heading">
      <div><p class="dashboard-eyebrow">Community overview</p><h2 id="analyticsHeading">Health center analytics</h2></div>
      <form class="period-filter" method="get" action="<?= e(url('dashboard.php')) ?>">
        <label for="dashboardMonths">Chart period</label>
        <select id="dashboardMonths" name="months">
          <option value="6"<?= $months === 6 ? ' selected' : '' ?>>Last 6 months</option>
          <option value="12"<?= $months === 12 ? ' selected' : '' ?>>Last 12 months</option>
          <option value="24"<?= $months === 24 ? ' selected' : '' ?>>Last 24 months</option>
        </select>
        <button class="btn sm" type="submit">Apply</button>
      </form>
    </div>
    <div class="chart-grid">
      <?php admin_dashboard_chart('visitsChart', 'Visits per month', 'Monthly patient visits', 'reports.php', $visitLabels, $visitValues, 'line'); ?>
      <?php admin_dashboard_chart('purokChart', 'Patients by purok', 'Patient profile distribution', 'patients.php', $purokLabels, $purokValues, 'bar'); ?>
      <?php admin_dashboard_chart('appointmentStatusChart', 'Appointment status', 'Appointments in the selected period', 'appointments.php', $statusLabels, $statusValues, 'doughnut'); ?>
      <?php admin_dashboard_chart('ageGroupChart', 'Patient age groups', 'Age distribution across registered patients', 'reports.php', $ageLabels, $ageValues, 'horizontalBar'); ?>
    </div>
  </section>

  <section class="dashboard-section" aria-labelledby="operationsHeading">
    <div class="section-heading">
      <div><p class="dashboard-eyebrow">Latest updates</p><h2 id="operationsHeading">Activity & attention</h2></div>
    </div>
    <div class="dashboard-lower-grid">
      <article class="dashboard-widget table-widget">
        <header class="widget-header"><div><h2>Recent registrations</h2><p>Newest patient profiles added to CURA</p></div><a class="view-all" href="<?= e(url('patients.php')) ?>">View all <?= icon('arrow-up-right', 14) ?></a></header>
        <div class="widget-toolbar">
          <label class="table-search"><span class="sr-only">Search recent registrations</span><?= icon('search', 16) ?><input type="search" data-table-search="<?= e($searchBy['registration']) ?>" placeholder="Search these registrations"></label>
        </div>
        <div class="tw">
          <table class="dashboard-table" data-dashboard-table="<?= e($searchBy['registration']) ?>" data-page-size="5">
            <thead><tr><th scope="col"><button type="button" class="table-sort" data-sort="name">Patient</button></th><th scope="col"><button type="button" class="table-sort" data-sort="code">Patient ID</button></th><th scope="col"><button type="button" class="table-sort" data-sort="zone">Purok / zone</button></th><th scope="col"><button type="button" class="table-sort" data-sort="date">Registered</button></th></tr></thead>
            <tbody>
              <?php foreach ($registrations as $patient): ?>
                <?php
                $patientName = pname($patient);
                $zone = trim((string) $patient['purok']) !== '' ? $patient['purok'] : 'Not specified';
                $searchText = implode(' ', [$patientName, $patient['patient_code'], $zone, $patient['registration_type']]);
                ?>
                <tr data-table-row data-search-text="<?= e($searchText) ?>">
                  <td data-sort-name="<?= e(mb_strtolower($patientName)) ?>"><a href="<?= e(url('patient.php?id=' . (int) $patient['id'])) ?>"><?= e($patientName) ?></a><small><?= e($patient['registration_type']) ?></small></td>
                  <td data-sort-code="<?= e($patient['patient_code'] ?: '') ?>"><?= e($patient['patient_code'] ?: 'Not assigned') ?></td>
                  <td data-sort-zone="<?= e(mb_strtolower($zone)) ?>"><?= e($zone) ?></td>
                  <td data-sort-date="<?= e((string) strtotime($patient['created_at'])) ?>"><?= e(fmt_dt($patient['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$registrations): ?><tr class="table-empty"><td colspan="4">No patient registrations have been recorded yet.</td></tr><?php endif; ?>
              <?php if ($registrations): ?><tr class="table-no-results" hidden><td colspan="4">No registrations match your search.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($registrations): ?><nav class="table-pagination" aria-label="Recent registrations pages" data-table-pagination="<?= e($searchBy['registration']) ?>"><span aria-live="polite"></span><div><button type="button" data-page-prev aria-label="Previous page"><?= icon('chevron-down', 16) ?></button><button type="button" data-page-next aria-label="Next page"><?= icon('chevron-down', 16) ?></button></div></nav><?php endif; ?>
      </article>

      <article class="dashboard-widget table-widget">
        <header class="widget-header"><div><h2>Recent activity log</h2><p>Staff actions, without clinical notes</p></div><a class="view-all" href="<?= e(url('audit.php')) ?>">View all <?= icon('arrow-up-right', 14) ?></a></header>
        <div class="widget-toolbar">
          <label class="table-search"><span class="sr-only">Search recent activity</span><?= icon('search', 16) ?><input type="search" data-table-search="<?= e($searchBy['activity']) ?>" placeholder="Search activity"></label>
        </div>
        <div class="tw">
          <table class="dashboard-table" data-dashboard-table="<?= e($searchBy['activity']) ?>" data-page-size="5">
            <thead><tr><th scope="col"><button type="button" class="table-sort" data-sort="actor">Staff member</button></th><th scope="col"><button type="button" class="table-sort" data-sort="action">Activity</button></th><th scope="col"><button type="button" class="table-sort" data-sort="date">When</button></th></tr></thead>
            <tbody>
              <?php foreach ($activities as $activity): ?>
                <?php
                $actor = trim((string) ($activity['first_name'] ?? '') . ' ' . (string) ($activity['last_name'] ?? ''));
                if ($actor === '') { $actor = 'System'; }
                $activityLabel = ucwords(str_replace('_', ' ', (string) $activity['action']));
                $activitySearch = implode(' ', [$actor, $activityLabel, $activity['role_name'] ?? '', $activity['entity']]);
                ?>
                <tr data-table-row data-search-text="<?= e($activitySearch) ?>">
                  <td data-sort-actor="<?= e(mb_strtolower($actor)) ?>"><?= e($actor) ?><small><?= e($activity['role_name'] ?? 'System') ?></small></td>
                  <td data-sort-action="<?= e(mb_strtolower($activityLabel)) ?>"><?= e($activityLabel) ?><small><?= e(ucfirst((string) $activity['entity'])) ?></small></td>
                  <td data-sort-date="<?= e((string) strtotime($activity['created_at'])) ?>"><?= e(fmt_dt($activity['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$activities): ?><tr class="table-empty"><td colspan="3">No recent staff activity is available.</td></tr><?php endif; ?>
              <?php if ($activities): ?><tr class="table-no-results" hidden><td colspan="3">No activity matches your search.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($activities): ?><nav class="table-pagination" aria-label="Recent activity pages" data-table-pagination="<?= e($searchBy['activity']) ?>"><span aria-live="polite"></span><div><button type="button" data-page-prev aria-label="Previous page"><?= icon('chevron-down', 16) ?></button><button type="button" data-page-next aria-label="Next page"><?= icon('chevron-down', 16) ?></button></div></nav><?php endif; ?>
      </article>

      <article class="dashboard-widget alerts-widget">
        <header class="widget-header"><div><h2>System alerts</h2><p>Inventory items that may need attention</p></div><a class="view-all" href="<?= e(url('inventory.php')) ?>">View all <?= icon('arrow-up-right', 14) ?></a></header>
        <?php if (!$alerts): ?>
          <div class="empty-state"><span class="empty-icon empty-success"><?= icon('shield', 22) ?></span><p>No system alerts. Inventory and account checks look good.</p></div>
        <?php else: ?>
          <ul class="alert-list">
            <?php foreach (array_slice($alerts, 0, 5) as $alert): ?>
              <li class="system-alert alert-<?= e($alert['type']) ?>">
                <span class="alert-icon"><?= icon($alert['type'] === 'critical' ? 'alert' : ($alert['type'] === 'warning' ? 'box' : 'clock'), 18) ?></span>
                <div><strong><?= e($alert['title']) ?></strong><p><?= e($alert['message']) ?></p></div>
                <a class="alert-open" href="<?= e(url($alert['href'])) ?>" aria-label="<?= e('Review ' . $alert['title']) ?>"><?= icon('arrow-up-right', 16) ?></a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </article>
    </div>
  </section>
</div>
<script src="<?= e(url('assets/js/vendor/chart.umd.min.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/admin-dashboard.js')) ?>?v=2" defer></script>
<?php page_end(); ?>
