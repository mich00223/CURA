<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('audit');
$uid = (int) g('user'); $act = g('action'); $from = g('from'); $to = g('to'); $page = max(1, (int) g('page', '1')); $per = 50;
$w = ['1=1']; $pr = [];
if ($uid) { $w[] = 'l.user_id = ?'; $pr[] = $uid; }
if ($act !== '') { $w[] = 'l.action LIKE ?'; $pr[] = '%' . $act . '%'; }
if ($from !== '') { $w[] = 'DATE(l.created_at) >= ?'; $pr[] = $from; }
if ($to !== '') { $w[] = 'DATE(l.created_at) <= ?'; $pr[] = $to; }
$total = (int) val('SELECT COUNT(*) FROM audit_logs l WHERE ' . implode(' AND ', $w), $pr);
$list = rows('SELECT l.*, u.first_name, u.last_name, r.name AS role FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id LEFT JOIN roles r ON r.id = u.role_id WHERE ' . implode(' AND ', $w) . ' ORDER BY l.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $pr);
page_start('Audit Logs');
$qsb = http_build_query(array_filter(['user' => $uid ?: '', 'action' => $act, 'from' => $from, 'to' => $to]));
?>
<div class="card"><form class="filters" method="get"><?= input_field('Action contains', 'action', $act, 'text', 'placeholder="e.g. login, view_patient_record"') ?><?= input_field('From', 'from', $from, 'date') ?><?= input_field('To', 'to', $to, 'date') ?><?php if ($uid): ?><input type="hidden" name="user" value="<?= $uid ?>"><?php endif; ?><button class="btn">Filter</button><a class="btn sec" href="<?= url('audit.php') ?>">Reset</a></form>
<p class="muted small"><?= $total ?> entries. Includes medical-record access logs (data access trail).</p>
<div class="tw"><table><thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($list as $l): ?><tr><td class="nowrap small"><?= e(fmt_dt($l['created_at'])) ?></td><td class="small"><?= e(trim(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? '')) ?: 'system / anonymous') ?><div class="muted"><?= e((string) $l['role']) ?></div></td><td><b><?= e(str_replace('_', ' ', $l['action'])) ?></b></td><td class="small"><?= e($l['entity'] . ($l['entity_id'] ? ' #' . $l['entity_id'] : '')) ?></td><td class="small"><?= e((string) $l['details']) ?></td><td class="small"><?= e((string) $l['ip']) ?></td></tr>
<?php endforeach; if (!$list) { echo empty_row(6, 'No log entries.'); } ?></tbody></table></div>
<div class="actions mt"><?php if ($page > 1): ?><a class="btn sec sm" href="<?= url('audit.php?' . $qsb . '&page=' . ($page - 1)) ?>">← Newer</a><?php endif; ?><?php if ($page * $per < $total): ?><a class="btn sec sm" href="<?= url('audit.php?' . $qsb . '&page=' . ($page + 1)) ?>">Older →</a><?php endif; ?><span class="muted small">Page <?= $page ?></span></div></div>
<?php page_end();
