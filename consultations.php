<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('consult.view');
$qs = g('q'); $st = g('status'); $from = g('from'); $to = g('to');
$w = ['1=1']; $pr = [];
if (in_array($st, ['draft', 'final'], true)) { $w[] = 'c.status = ?'; $pr[] = $st; }
if ($from !== '') { $w[] = 'DATE(c.started_at) >= ?'; $pr[] = $from; }
if ($to !== '') { $w[] = 'DATE(c.started_at) <= ?'; $pr[] = $to; }
if ($qs !== '') { $w[] = "(p.patient_code LIKE ? OR CONCAT(p.first_name,' ',p.last_name) LIKE ?)"; $l = '%' . $qs . '%'; array_push($pr, $l, $l); }
if ($u['role'] === 'doctor' && g('mine') === '1') { $w[] = 'c.doctor_id = ?'; $pr[] = $u['id']; }
$list = rows("SELECT c.*, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, d.first_name AS d_first, d.last_name AS d_last, (SELECT GROUP_CONCAT(description SEPARATOR '; ') FROM diagnoses x WHERE x.consultation_id = c.id) AS dx FROM consultations c JOIN patients p ON p.id = c.patient_id JOIN users d ON d.id = c.doctor_id WHERE " . implode(' AND ', $w) . ' ORDER BY c.started_at DESC LIMIT 200', $pr);
audit('view_consultation_list', 'consultation', null, '');
page_start('Consultations');
?>
<div class="card"><form class="filters" method="get">
<?= input_field('Search patient', 'q', $qs, 'text', 'placeholder="Name or patient ID"') ?><?= select_field('Status', 'status', ['' => 'All', 'draft' => 'Draft', 'final' => 'Finalized'], $st) ?>
<?= input_field('From', 'from', $from, 'date') ?><?= input_field('To', 'to', $to, 'date') ?>
<?php if ($u['role'] === 'doctor'): ?><label class="check"><input type="checkbox" name="mine" value="1" <?= g('mine') === '1' ? 'checked' : '' ?>> My patients only</label><?php endif; ?>
<button class="btn"><?= icon('search', 16) ?> Filter</button></form>
<div class="tw"><table><thead><tr><th>Date</th><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $c): ?><tr><td class="nowrap"><?= e(fmt_dt($c['finalized_at'] ?: $c['started_at'])) ?></td><td><a href="<?= url('patient.php?id=' . $c['patient_id']) ?>"><?= e(pname($c)) ?></a><div class="muted small"><?= e($c['patient_code']) ?></div></td><td>Dr. <?= e($c['d_first'] . ' ' . $c['d_last']) ?></td><td><?= e(mb_substr((string) $c['dx'], 0, 100) ?: '—') ?></td><td><?= $c['status'] === 'final' ? '<span class="badge b-ok">Finalized</span>' : '<span class="badge b-warn">Draft</span>' ?></td><td><a class="btn sm" href="<?= url('consult.php?visit=' . $c['visit_id']) ?>">Open</a></td></tr>
<?php endforeach; if (!$list) { echo empty_row(6, 'No consultations found.'); } ?></tbody></table></div></div>
<?php page_end();
