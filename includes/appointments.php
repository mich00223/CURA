<?php
// Appointment, slot and queue logic shared by all modules.

function tmin(string $t): int { $p = explode(':', $t); return ((int) $p[0]) * 60 + (int) ($p[1] ?? 0); }
function mtime(int $m): string { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }

function search_booking_patients(string $query, int $limit = 20): array
{
    $query = trim($query);
    if ($query === '') { return []; }

    $like = '%' . $query . '%';
    $mobileNeedle = norm_mobile($query) ?? preg_replace('/\D+/', '', $query);
    $matches = [
        'patient_code LIKE ?',
        "CONCAT_WS(' ', first_name, middle_name, last_name, suffix) LIKE ?",
        "CONCAT_WS(' ', last_name, first_name, middle_name) LIKE ?",
    ];
    $params = [$like, $like, $like];
    if ($mobileNeedle !== '') {
        $matches[] = 'mobile LIKE ?';
        $params[] = '%' . $mobileNeedle . '%';
    }
    if (ctype_digit($query)) {
        $matches[] = 'id = ?';
        $params[] = (int) $query;
    }

    $limit = max(1, min(50, $limit));
    return rows(
        'SELECT id, patient_code, first_name, middle_name, last_name, suffix, mobile, birth_date
         FROM patients
         WHERE ' . implode(' OR ', $matches) . '
         ORDER BY last_name, first_name
         LIMIT ' . $limit,
        $params
    );
}

// All time slots of a service on a date, with remaining capacity.
function slots_for(array $svc, string $date): array
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) { return []; }
    $sch = row('SELECT * FROM schedules WHERE weekday = ?', [(int) $d->format('w')]);
    if (!$sch || !$sch['is_open']) { return []; }
    $blocks = [];
    foreach (rows('SELECT start_time, end_time FROM closures WHERE closure_date = ?', [$date]) as $c) {
        if ($c['start_time'] === null || $c['end_time'] === null) { return []; }   // whole-day closure / holiday
        $blocks[] = [tmin($c['start_time']), tmin($c['end_time'])];
    }
    if ($sch['break_start'] && $sch['break_end']) { $blocks[] = [tmin($sch['break_start']), tmin($sch['break_end'])]; }
    $booked = [];
    foreach (rows("SELECT appt_time FROM appointments WHERE service_id = ? AND appt_date = ? AND status NOT IN ('cancelled','rescheduled','no_show')", [$svc['id'], $date]) as $r) {
        $k = substr($r['appt_time'], 0, 5);
        $booked[$k] = ($booked[$k] ?? 0) + 1;
    }
    $dur = max(5, (int) $svc['duration_min']);
    $cap = max(1, (int) $svc['capacity_per_slot']);
    $open = tmin($sch['open_time']);
    $close = tmin($sch['close_time']);
    $nowMin = ($date === date('Y-m-d')) ? ((int) date('G') * 60 + (int) date('i')) : -1;
    $cutoff = max(0, (int) setting('same_day_cutoff_min', 30));
    $out = [];
    for ($m = $open; $m + $dur <= $close; $m += $dur) {
        if ($m <= $nowMin) { continue; }
        if ($date === date('Y-m-d') && $m < $nowMin + $cutoff) { continue; }
        $skip = false;
        foreach ($blocks as $b) {
            if ($m < $b[1] && ($m + $dur) > $b[0]) { $skip = true; break; }
        }
        if ($skip) { continue; }
        $t = mtime($m);
        $out[] = ['time' => $t, 'left' => max(0, $cap - ($booked[$t] ?? 0))];
    }
    return $out;
}

function history_add(int $apptId, ?string $old, string $new, ?string $note, ?int $uid): void
{
    q('INSERT INTO appointment_history (appointment_id, old_status, new_status, note, user_id) VALUES (?, ?, ?, ?, ?)', [$apptId, $old, $new, $note, $uid]);
}

// Creates an appointment. Locks the service row so two people can never take the last slot at the same time.
function book_appointment(int $pid, int $sid, string $date, string $time, string $reason, string $source, ?int $by, string $status = 'pending', ?int $from = null): array
{
    $svc = row('SELECT * FROM health_services WHERE id = ? AND is_active = 1', [$sid]);
    if (!$svc) { return ['ok' => false, 'msg' => 'Please choose an available service.']; }
    if ($date < date('Y-m-d')) { return ['ok' => false, 'msg' => 'You cannot book a date in the past.']; }
    $win = (int) setting('booking_window_days', 30);
    if ($date > date('Y-m-d', strtotime('+' . $win . ' days'))) { return ['ok' => false, 'msg' => 'Appointments can only be booked up to ' . $win . ' days ahead.']; }
    if (!preg_match('/^\d{2}:\d{2}$/', $time)) { return ['ok' => false, 'msg' => 'Please select a time slot.']; }
    $maxActive = max(1, (int) setting('max_active_appointments', 3));
    $active = (int) val("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status NOT IN ('cancelled','rescheduled','no_show','completed')", [$pid]);
    if (!$from && $active >= $maxActive) {
        return ['ok' => false, 'msg' => 'This patient already has the maximum of ' . $maxActive . ' active appointments.'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('SELECT id FROM health_services WHERE id = ? FOR UPDATE', [$sid]);
        $slot = null;
        foreach (slots_for($svc, $date) as $s) { if ($s['time'] === $time) { $slot = $s; } }
        if (!$slot || $slot['left'] < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'msg' => 'Sorry, that time slot is not available (it may have just been taken). Please choose another.'];
        }
        $dup = (int) val("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND appt_date = ? AND appt_time = ? AND status NOT IN ('cancelled','rescheduled','no_show','completed') AND id <> ?", [$pid, $date, $time . ':00', $from ?? 0]);
        if ($dup > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'msg' => 'This patient already has an active appointment at that date and time.'];
        }
        q('INSERT INTO appointments (patient_id, service_id, appt_date, appt_time, active_slot_key, reason, status, source, assigned_user_id, rescheduled_from, created_by) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)',
            [$pid, $sid, $date, $time . ':00', trim($reason), $status, $source, $svc['assigned_user_id'], $from, $by]);
        $id = (int) $pdo->lastInsertId();
        q('UPDATE appointments SET appt_code = ? WHERE id = ?', ['APT-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT), $id]);
        history_add($id, null, $status, 'Appointment created (' . $source . ')', $by);
        if ($from) {
            q("UPDATE appointments SET status = 'rescheduled', resched_requested = 0 WHERE id = ?", [$from]);
            history_add($from, null, 'rescheduled', 'Moved to a new schedule', $by);
        }
        $pdo->commit();
        return ['ok' => true, 'id' => $id, 'msg' => ''];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('book_appointment: ' . $ex->getMessage());
        return ['ok' => false, 'msg' => 'We could not save the appointment. Please try again.'];
    }
}

function appointment_transition_allowed(string $old, string $new): bool
{
    $allowed = [
        'pending' => ['confirmed', 'cancelled', 'rescheduled', 'no_show'],
        'confirmed' => ['checked_in', 'cancelled', 'rescheduled', 'no_show'],
        'checked_in' => ['waiting', 'in_assessment', 'cancelled'],
        'waiting' => ['in_assessment', 'cancelled'],
        'in_assessment' => ['for_doctor', 'completed', 'cancelled'],
        'for_doctor' => ['in_consultation', 'cancelled'],
        'in_consultation' => ['completed', 'cancelled'],
    ];
    return ($old === $new) || in_array($new, $allowed[$old] ?? [], true);
}

function set_status(int $id, string $new, ?string $note = null, ?string $cancelReason = null, ?int $uid = null): bool
{
    $old = val('SELECT status FROM appointments WHERE id = ?', [$id]);
    if ($old === null || !appointment_transition_allowed((string) $old, $new)) { return false; }
    $inactive = in_array($new, ['cancelled', 'rescheduled', 'no_show', 'completed'], true);
    q('UPDATE appointments SET status = ?, active_slot_key = ? WHERE id = ?', [$new, $inactive ? null : 1, $id]);
    if ($cancelReason !== null) { q('UPDATE appointments SET cancel_reason = ? WHERE id = ?', [$cancelReason, $id]); }
    history_add($id, $old, $new, $note, $uid ?? (user()['id'] ?? null));
    return true;
}

// Check-in: creates the visit (queue entry) for today and moves the appointment into the queue.
function check_in(int $apptId, string $priority = 'normal'): array
{
    $a = row('SELECT a.*, p.first_name, p.last_name FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.id = ?', [$apptId]);
    if (!$a) { return [false, 'Appointment not found.']; }
    if (!in_array($a['status'], ['pending', 'confirmed'], true)) { return [false, 'This appointment cannot be checked in (status: ' . status_label($a['status']) . ').']; }
    if ($a['appt_date'] !== date('Y-m-d')) { return [false, 'Only appointments scheduled for today can be checked in.']; }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $qn = (int) val('SELECT COALESCE(MAX(queue_no), 0) + 1 FROM visits WHERE visit_date = CURDATE() FOR UPDATE');
        q('INSERT INTO visits (patient_id, appointment_id, visit_date, queue_no, priority, arrived_at) VALUES (?, ?, CURDATE(), ?, ?, NOW())', [$a['patient_id'], $apptId, $qn, $priority]);
        set_status($apptId, 'checked_in', 'Patient arrived. Queue #' . $qn);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('check_in: ' . $ex->getMessage());
        return [false, 'Check-in failed. Please try again.'];
    }
    notify_role('nurse', 'Patient checked in', 'Queue #' . $qn . ': ' . pname($a) . ($priority === 'urgent' ? ' (URGENT)' : ''), 'queue.php');
    audit('check_in', 'appointment', $apptId, 'Queue #' . $qn);
    return [true, 'Checked in. Queue number ' . $qn . '.'];
}

// Walk-in: creates today's appointment for the patient and checks them in at once.
function register_walkin(int $pid, int $sid, string $reason, string $priority): array
{
    $svc = row('SELECT id, assigned_user_id FROM health_services WHERE id = ? AND is_active = 1', [$sid]);
    if (!$svc) { return [false, 'Please choose an available service.']; }

    $open = (int) val("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND appt_date = CURDATE() AND status IN ('pending','confirmed','checked_in','waiting','in_assessment','for_doctor','in_consultation')", [$pid]);
    if ($open > 0) { return [false, 'This patient already has an active appointment/visit today. Check them in from the appointment list or queue instead.']; }
    $pdo = db();
    $uid = user()['id'] ?? null;
    $pdo->beginTransaction();
    try {
        q("INSERT INTO appointments (patient_id, service_id, appt_date, appt_time, reason, status, source, assigned_user_id, created_by) VALUES (?, ?, CURDATE(), CURTIME(), ?, 'pending', 'walkin', ?, ?)",
            [$pid, $sid, trim($reason), $svc['assigned_user_id'], $uid]);
        $id = (int) $pdo->lastInsertId();
        q('UPDATE appointments SET appt_code = ? WHERE id = ?', ['APT-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT), $id]);
        history_add($id, null, 'pending', 'Walk-in registered', $uid);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('walkin: ' . $ex->getMessage());
        return [false, 'Could not register the walk-in. Please try again.'];
    }
    return check_in($id, $priority);
}
