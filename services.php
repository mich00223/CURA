<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('services.manage');
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
if (is_post()) {
    $act = p('action');
    try {
        if ($act === 'save_service') {
            $id = (int) p('id'); $name = p('name');
            if ($name === '') { throw new RuntimeException('Service name is required.'); }
            $dur = max(5, min(240, (int) p('duration_min'))); $cap = max(1, min(100, (int) p('capacity')));
            $staff = (int) p('assigned_user_id') ?: null;
            if ($staff && !val("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.code IN ('doctor','nurse','receptionist') AND u.is_active = 1", [$staff])) { throw new RuntimeException('Invalid staff selection.'); }
            $vals = [$name, p('description') ?: null, $dur, $cap, p('requires_doctor') ? 1 : 0, $staff, p('is_active') ? 1 : 0];
            if ($id) { q('UPDATE health_services SET name = ?, description = ?, duration_min = ?, capacity_per_slot = ?, requires_doctor = ?, assigned_user_id = ?, is_active = ? WHERE id = ?', array_merge($vals, [$id])); audit('service_updated', 'service', $id, $name); }
            else { q('INSERT INTO health_services (name, description, duration_min, capacity_per_slot, requires_doctor, assigned_user_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)', $vals); audit('service_created', 'service', (int) db()->lastInsertId(), $name); }
            flash('success', 'Service saved.');
        } elseif ($act === 'toggle') {
            q('UPDATE health_services SET is_active = 1 - is_active WHERE id = ?', [(int) p('id')]);
            audit('service_toggled', 'service', (int) p('id'), '');
            flash('success', 'Service status changed.');
        } elseif ($act === 'save_schedule') {
            for ($d = 0; $d <= 6; $d++) {
                $open = isset($_POST['open'][$d]) ? 1 : 0;
                $o = (string) ($_POST['open_time'][$d] ?? '08:00'); $c = (string) ($_POST['close_time'][$d] ?? '17:00');
                $bs = (string) ($_POST['break_start'][$d] ?? ''); $be = (string) ($_POST['break_end'][$d] ?? '');
                if (!preg_match('/^\d{2}:\d{2}$/', $o) || !preg_match('/^\d{2}:\d{2}$/', $c)) { throw new RuntimeException('Invalid time for ' . $days[$d] . '.'); }
                if ($open && $o >= $c) { throw new RuntimeException('Closing time must be after opening time (' . $days[$d] . ').'); }
                if (($bs === '') !== ($be === '') || ($bs !== '' && $bs >= $be)) { throw new RuntimeException('Check the break times for ' . $days[$d] . '.'); }
                q('UPDATE schedules SET is_open = ?, open_time = ?, close_time = ?, break_start = ?, break_end = ? WHERE weekday = ?', [$open, $o . ':00', $c . ':00', $bs ?: null, $be ? $be . ':00' : null, $d]);
                if ($bs !== '') { q('UPDATE schedules SET break_start = ? WHERE weekday = ?', [$bs . ':00', $d]); }
            }
            audit('schedule_updated', 'schedule', null, '');
            flash('success', 'Operating hours saved.');
        } elseif ($act === 'add_closure') {
            $d = DateTime::createFromFormat('Y-m-d', p('closure_date'));
            if (!$d || $d->format('Y-m-d') !== p('closure_date')) { throw new RuntimeException('Enter a valid date.'); }
            if (p('reason') === '') { throw new RuntimeException('Enter a reason (e.g. holiday).'); }
            $st = p('start_time'); $en = p('end_time');
            if (($st === '') !== ($en === '') || ($st !== '' && $st >= $en)) { throw new RuntimeException('For a partial closure enter both start and end time (start before end), or leave both empty for the whole day.'); }
            q('INSERT INTO closures (closure_date, start_time, end_time, reason, created_by) VALUES (?, ?, ?, ?, ?)', [p('closure_date'), $st ? $st . ':00' : null, $en ? $en . ':00' : null, p('reason'), $u['id']]);
            $aff = (int) val("SELECT COUNT(*) FROM appointments WHERE appt_date = ? AND status IN ('pending','confirmed')", [p('closure_date')]);
            audit('closure_added', 'closure', null, p('closure_date') . ' ' . p('reason'));
            flash('success', 'Closure added.' . ($aff ? ' Note: ' . $aff . ' existing appointment(s) on that date need to be rescheduled or cancelled.' : ''));
        } elseif ($act === 'del_closure') {
            q('DELETE FROM closures WHERE id = ?', [(int) p('id')]);
            audit('closure_removed', 'closure', (int) p('id'), '');
            flash('success', 'Closure removed.');
        } elseif ($act === 'save_announcement') {
            $id = (int) p('id');
            $title = trim(p('title'));
            $body = trim(p('body'));
            $publishedAt = DateTime::createFromFormat('Y-m-d\TH:i', p('published_at'));
            if ($title === '' || mb_strlen($title) > 160) { throw new RuntimeException('Enter an announcement title of up to 160 characters.'); }
            if ($body === '' || mb_strlen($body) > 5000) { throw new RuntimeException('Enter announcement text of up to 5,000 characters.'); }
            if (!$publishedAt || $publishedAt->format('Y-m-d\TH:i') !== p('published_at')) { throw new RuntimeException('Enter a valid publication date and time.'); }
            $published = p('is_published') ? 1 : 0;
            $dateValue = $publishedAt->format('Y-m-d H:i:s');
            if ($id) {
                q('UPDATE announcements SET title = ?, body = ?, published_at = ?, is_published = ?, updated_by = ? WHERE id = ?', [$title, $body, $dateValue, $published, $u['id'], $id]);
                audit('announcement_updated', 'announcement', $id, $title);
            } else {
                q('INSERT INTO announcements (title, body, published_at, is_published, updated_by) VALUES (?, ?, ?, ?, ?)', [$title, $body, $dateValue, $published, $u['id']]);
                audit('announcement_created', 'announcement', (int) db()->lastInsertId(), $title);
            }
            flash('success', 'Announcement saved.');
        } elseif ($act === 'delete_announcement') {
            $id = (int) p('id');
            q('DELETE FROM announcements WHERE id = ?', [$id]);
            audit('announcement_deleted', 'announcement', $id, '');
            flash('success', 'Announcement removed.');
        } elseif ($act === 'contact_responded') {
            $id = (int) p('id');
            q("UPDATE contact_requests SET status = 'responded' WHERE id = ?", [$id]);
            audit('contact_request_responded', 'contact_request', $id, '');
            flash('success', 'Contact request marked as responded.');
        }
    } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    catch (PDOException $ex) { error_log('services: ' . $ex->getMessage()); flash('error', $ex->getCode() === '23000' ? 'A service with that name already exists.' : 'Could not save.'); }
    redirect('services.php');
}
$edit = g('edit') !== '' ? row('SELECT * FROM health_services WHERE id = ?', [(int) g('edit')]) : null;
$staff = rows("SELECT u.id, u.first_name, u.last_name, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code IN ('doctor','nurse','receptionist') AND u.is_active = 1 ORDER BY u.last_name");
$staffOpts = ['' => '— none —'];
foreach ($staff as $s) { $staffOpts[$s['id']] = $s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['role'] . ')'; }
$svcs = rows('SELECT s.*, u.first_name, u.last_name FROM health_services s LEFT JOIN users u ON u.id = s.assigned_user_id ORDER BY s.name');
$sch = []; foreach (rows('SELECT * FROM schedules') as $r) { $sch[(int) $r['weekday']] = $r; }
$announcementEdit = g('announcement') !== '' ? row('SELECT * FROM announcements WHERE id = ?', [(int) g('announcement')]) : null;
$announcementRows = rows('SELECT * FROM announcements ORDER BY published_at DESC, id DESC');
$contactRows = rows('SELECT * FROM contact_requests ORDER BY status ASC, created_at DESC LIMIT 50');
page_start('Services & Schedules');
?>
<div class="card"><h2>Health services <a class="btn sm" href="<?= url('services.php?edit=0') ?>"><?= icon('plus', 14) ?> Add service</a></h2>
<div class="tw"><table><thead><tr><th>Service</th><th>Duration</th><th>Capacity / slot</th><th>Needs doctor</th><th>Assigned staff</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($svcs as $s): ?><tr><td><b><?= e($s['name']) ?></b><div class="muted small"><?= e((string) $s['description']) ?></div></td><td><?= (int) $s['duration_min'] ?> min</td><td><?= (int) $s['capacity_per_slot'] ?></td><td><?= $s['requires_doctor'] ? 'Yes' : 'No (nurse completes)' ?></td><td class="small"><?= e(trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?: '—') ?></td><td><?= $s['is_active'] ? '<span class="badge b-ok">Active</span>' : '<span class="badge b-muted">Hidden</span>' ?></td>
<td><div class="actions"><a class="btn sec sm" href="<?= url('services.php?edit=' . $s['id']) ?>">Edit</a><form method="post" data-confirm="<?= $s['is_active'] ? 'Hide this service from residents?' : 'Make this service available to residents?' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn sec sm"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php if (g('edit') !== ''): $s = $edit ?: ['id' => 0, 'name' => '', 'description' => '', 'duration_min' => 15, 'capacity_per_slot' => 3, 'requires_doctor' => 1, 'assigned_user_id' => '', 'is_active' => 1]; ?>
<div class="card"><h2><?= $s['id'] ? 'Edit' : 'Add' ?> service</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_service"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
<div class="fg"><?= input_field('Service name *', 'name', $s['name'], 'text', 'required maxlength="120"') ?><?= input_field('Appointment duration (minutes)', 'duration_min', $s['duration_min'], 'number', 'min="5" max="240"') ?><?= input_field('Maximum patients per time slot', 'capacity', $s['capacity_per_slot'], 'number', 'min="1" max="100"') ?><?= select_field('Assigned staff (optional)', 'assigned_user_id', $staffOpts, $s['assigned_user_id']) ?></div>
<?= input_field('Description shown to residents', 'description', $s['description'], 'text', 'maxlength="255"') ?>
<label class="check mt"><input type="checkbox" name="requires_doctor" value="1" <?= $s['requires_doctor'] ? 'checked' : '' ?>> <span>Needs a doctor consultation (uncheck for nurse-only services such as immunization or BP monitoring)</span></label>
<label class="check mt"><input type="checkbox" name="is_active" value="1" <?= $s['is_active'] ? 'checked' : '' ?>> <span>Active (visible to residents)</span></label>
<div class="actions mt"><button class="btn">Save service</button><a class="btn sec" href="<?= url('services.php') ?>">Cancel</a></div></form></div>
<?php endif; ?>
<div class="card"><h2>Operating days and hours</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_schedule"><div class="tw"><table><thead><tr><th>Day</th><th>Open</th><th>Opens</th><th>Closes</th><th>Break from</th><th>Break to</th></tr></thead><tbody>
<?php foreach ($days as $i => $dn): $r = $sch[$i] ?? ['is_open' => 0, 'open_time' => '08:00:00', 'close_time' => '17:00:00', 'break_start' => null, 'break_end' => null]; ?>
<tr><td><b><?= $dn ?></b></td><td><input type="checkbox" name="open[<?= $i ?>]" value="1" <?= $r['is_open'] ? 'checked' : '' ?>></td><td><input type="time" name="open_time[<?= $i ?>]" value="<?= e(substr($r['open_time'], 0, 5)) ?>"></td><td><input type="time" name="close_time[<?= $i ?>]" value="<?= e(substr($r['close_time'], 0, 5)) ?>"></td><td><input type="time" name="break_start[<?= $i ?>]" value="<?= e(substr((string) $r['break_start'], 0, 5)) ?>"></td><td><input type="time" name="break_end[<?= $i ?>]" value="<?= e(substr((string) $r['break_end'], 0, 5)) ?>"></td></tr>
<?php endforeach; ?></tbody></table></div><button class="btn mt">Save operating hours</button></form></div>
<div class="card"><h2>Holidays and unavailable schedules</h2>
<form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="add_closure"><?= input_field('Date', 'closure_date', '', 'date', 'required min="' . date('Y-m-d') . '"') ?><?= input_field('Reason', 'reason', '', 'text', 'required placeholder="e.g. Holiday, staff training"') ?><?= input_field('From (optional)', 'start_time', '', 'time') ?><?= input_field('To (optional)', 'end_time', '', 'time') ?><button class="btn">Add</button></form>
<p class="hint">Leave the times empty to close the whole day.</p>
<ul class="list"><?php foreach (rows('SELECT * FROM closures WHERE closure_date >= CURDATE() ORDER BY closure_date') as $c): ?><li><span><b><?= e(fmt_date($c['closure_date'])) ?></b> — <?= e($c['reason']) ?> <span class="muted small"><?= $c['start_time'] ? e(fmt_time($c['start_time']) . ' – ' . fmt_time($c['end_time'])) : 'whole day' ?></span></span><form method="post" data-confirm="Remove this closure?"><?= csrf_field() ?><input type="hidden" name="action" value="del_closure"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn danger sm">Remove</button></form></li><?php endforeach; ?></ul></div>
<div class="card"><h2>Public announcements <a class="btn sm" href="<?= url('services.php?announcement=0') ?>"><?= icon('plus', 14) ?> Add announcement</a></h2>
<p class="hint">Published announcements appear on the public overview page. Use plain language and avoid including personal health details.</p>
<div class="tw"><table><thead><tr><th>Title</th><th>Publish date</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($announcementRows as $announcement): ?><tr><td><b><?= e($announcement['title']) ?></b><div class="muted small"><?= e(mb_strimwidth($announcement['body'], 0, 120, '…')) ?></div></td><td><?= e(fmt_dt($announcement['published_at'])) ?></td><td><?= $announcement['is_published'] ? '<span class="badge b-ok">Published</span>' : '<span class="badge b-muted">Hidden</span>' ?></td><td><div class="actions"><a class="btn sec sm" href="<?= url('services.php?announcement=' . (int) $announcement['id']) ?>">Edit</a><form method="post" data-confirm="Remove this public announcement?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_announcement"><input type="hidden" name="id" value="<?= (int) $announcement['id'] ?>"><button class="btn danger sm">Delete</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$announcementRows): ?><tr><td colspan="4" class="muted">No announcements yet.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php if (g('announcement') !== ''): $a = $announcementEdit ?: ['id' => 0, 'title' => '', 'body' => '', 'published_at' => date('Y-m-d H:i:s'), 'is_published' => 1]; ?>
<div class="card"><h2><?= $a['id'] ? 'Edit' : 'Add' ?> public announcement</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_announcement"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
<div class="fg"><?= input_field('Title', 'title', $a['title'], 'text', 'required maxlength="160"') ?><?= input_field('Publish date and time', 'published_at', date('Y-m-d\TH:i', strtotime($a['published_at'])), 'datetime-local', 'required') ?></div>
<?= textarea_field('Announcement text', 'body', $a['body'], 5, 'required maxlength="5000"') ?>
<label class="check mt"><input type="checkbox" name="is_published" value="1" <?= $a['is_published'] ? 'checked' : '' ?>> <span>Show this announcement on the public overview page</span></label>
<div class="actions mt"><button class="btn">Save announcement</button><a class="btn sec" href="<?= url('services.php') ?>">Cancel</a></div></form></div>
<?php endif; ?>
<div class="card"><h2>Public contact messages</h2><p class="hint">These messages are for general questions. Do not copy private health information into announcements.</p>
<div class="tw"><table><thead><tr><th>From</th><th>Message</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($contactRows as $request): ?><tr><td><b><?= e($request['name']) ?></b><div class="small"><a href="mailto:<?= e($request['email']) ?>"><?= e($request['email']) ?></a></div><?php if ($request['phone']): ?><div class="muted small"><?= e($request['phone']) ?></div><?php endif; ?></td><td><?= nl2br(e($request['message'])) ?></td><td class="nowrap"><?= e(fmt_dt($request['created_at'])) ?></td><td><?= $request['status'] === 'new' ? '<span class="badge b-warn">New</span>' : '<span class="badge b-ok">Responded</span>' ?></td><td><?php if ($request['status'] === 'new'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="contact_responded"><input type="hidden" name="id" value="<?= (int) $request['id'] ?>"><button class="btn sec sm">Mark responded</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$contactRows): ?><tr><td colspan="5" class="muted">No messages have been received.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php page_end();
