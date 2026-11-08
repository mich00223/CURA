<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
if (g('go') !== '') {   // open a notification: mark it read and go to its (internal) link
    $n = row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int) g('go'), $u['id']]);
    if ($n) { q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]); $l = (string) $n['link']; redirect($l !== '' && !preg_match('#^[a-z]+:|//#i', $l) ? $l : 'notifications.php'); }
    redirect('notifications.php');
}
if (is_post() && p('action') === 'read_all') { q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$u['id']]); flash('success', 'All notifications marked as read.'); redirect('notifications.php'); }
$list = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$u['id']]);
page_start('Notifications');
?>
<div class="card"><h2>Your notifications <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn sec sm">Mark all as read</button></form></h2><ul class="list">
<?php foreach ($list as $n): ?><li style="<?= $n['is_read'] ? '' : 'background:var(--light);padding-inline:10px;border-radius:10px' ?>"><span><a href="<?= url('notifications.php?go=' . $n['id']) ?>"><b><?= e($n['title']) ?></b></a><div class="small"><?= e($n['message']) ?></div></span><span class="muted small nowrap"><?= e(fmt_dt($n['created_at'])) ?></span></li>
<?php endforeach; if (!$list) { echo '<li class="muted">No notifications yet.</li>'; } ?></ul></div>
<?php page_end();
