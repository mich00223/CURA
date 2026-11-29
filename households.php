<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('patients.view');
$qs = trim(g('q'));
$id = (int) g('id');

if (is_post()) {
    $act = p('action');
    $householdId = (int) p('household_id');
    $h = row('SELECT * FROM households WHERE id = ?', [$householdId]);
    if (!$h) {
        flash('error', 'Household not found.');
        redirect('households.php');
    }
    if ($act === 'merge') {
        require_perm('patients.edit');
        $targetId = (int) p('target_household_id');
        $target = row('SELECT * FROM households WHERE id = ?', [$targetId]);
        if (!$target || $targetId === $householdId) {
            flash('error', 'Choose a different valid household.');
            redirect('households.php?id=' . $householdId);
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q('UPDATE family_units SET household_id = ? WHERE household_id = ?', [$targetId, $householdId]);
            q('UPDATE patients SET household_id = ? WHERE household_id = ?', [$targetId, $householdId]);
            q('DELETE FROM households WHERE id = ?', [$householdId]);
            $pdo->commit();
            audit('household_merged', 'household', $targetId, $h['household_code'] . ' merged into ' . $target['household_code']);
            flash('success', 'Duplicate household merged.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('household merge: ' . $ex->getMessage());
            flash('error', 'Household merge failed.');
        }
        redirect('households.php?id=' . $targetId);
    }
}

$barangays = rows('SELECT id, name FROM barangays WHERE active = 1 ORDER BY name');
$where = ['1=1'];
$params = [];
if ($qs !== '') {
    $like = '%' . $qs . '%';
    $where[] = '(h.household_code LIKE ? OR h.purok_sitio LIKE ? OR b.name LIKE ?)';
    array_push($params, $like, $like, $like);
}
$list = rows('SELECT h.*, b.name AS barangay_name,
    (SELECT COUNT(*) FROM patients p WHERE p.household_id = h.id) AS member_count
    FROM households h LEFT JOIN barangays b ON b.id = h.barangay_id
    WHERE ' . implode(' AND ', $where) . ' ORDER BY h.created_at DESC LIMIT 100', $params);

page_start('Households');
?>
<div class="grid g2 mb">
  <div class="card">
    <h2>Find a household</h2>
    <form method="get" class="filters">
      <?= input_field('Household code, purok or barangay','q',$qs,'search','placeholder="Search households"') ?>
      <button class="btn">Search</button>
    </form>
  </div>
  <div class="card">
    <h2>Household summary</h2>
    <dl class="kv">
      <dt>Households</dt><dd><?= count($list) ?></dd>
      <dt>Barangays</dt><dd><?= count($barangays) ?></dd>
    </dl>
  </div>
</div>

<div class="card"><div class="tw"><table><thead><tr><th>Household code</th><th>Barangay</th><th>Purok / Sitio</th><th>Families</th><th>Members</th><th></th></tr></thead><tbody>
<?php foreach ($list as $h): ?>
  <tr>
    <td><b><?= e($h['household_code']) ?></b></td>
    <td><?= e($h['barangay_name'] ?: '—') ?></td>
    <td><?= e($h['purok_sitio'] ?: '—') ?></td>
    <td><?= (int) $h['families_count'] ?></td>
    <td><?= (int) $h['member_count'] ?></td>
    <td><a class="btn sm" href="<?= url('households.php?id=' . $h['id']) ?>">Open</a></td>
  </tr>
<?php endforeach; if (!$list): echo empty_row(6,'No households found.'); endif; ?>
</tbody></table></div></div>

<?php if ($id):
  $h = row('SELECT h.*, b.name AS barangay_name FROM households h LEFT JOIN barangays b ON b.id = h.barangay_id WHERE h.id = ?', [$id]);
  if ($h):
    $families = rows('SELECT fu.id, fu.label,
      (SELECT COUNT(*) FROM patients p WHERE p.family_unit_id = fu.id) AS member_count
      FROM family_units fu WHERE fu.household_id = ? ORDER BY fu.label', [$id]);
    $members = rows('SELECT p.*, u.is_active AS account_active
      FROM patients p LEFT JOIN users u ON u.id = p.user_id
      WHERE p.household_id = ? ORDER BY p.last_name, p.first_name', [$id]);
?>
<div class="card">
  <div class="card-h"><div><h2>Household <?= e($h['household_code']) ?></h2><p class="muted"><?= e($h['barangay_name'] ?: 'Unknown barangay') ?><?= $h['purok_sitio'] ? ' · ' . e($h['purok_sitio']) : '' ?></p></div><span class="pill"><?= count($members) ?> member(s)</span></div>
  <dl class="kv">
    <dt>Address note</dt><dd><?= e($h['address_note'] ?: '—') ?></dd>
    <dt>Families in this house</dt><dd><?= (int) $h['families_count'] ?></dd>
  </dl>
</div>

<div class="grid g2 mb">
<?php foreach ($families as $family): ?>
  <div class="card">
    <h2><?= e($family['label']) ?> <span class="pill"><?= (int)$family['member_count'] ?> member(s)</span></h2>
    <ul class="list">
    <?php foreach ($members as $member): if ((int)$member['family_unit_id'] !== (int)$family['id']) continue; ?>
      <li><span><a href="<?= url('patient.php?id=' . $member['id']) ?>"><?= e(pname($member)) ?></a><span class="muted small"> · <?= e(ucfirst(str_replace('_',' ',(string)$member['living_situation']))) ?></span></span><span class="muted small"><?= e($member['patient_code'] ?: 'No ID') ?></span></li>
    <?php endforeach; ?>
    </ul>
  </div>
<?php endforeach; ?>
</div>

<div class="card"><h2>All members</h2><div class="tw"><table><thead><tr><th>Patient</th><th>Patient ID</th><th>Relationship</th><th>Living situation</th><th>Account</th><th></th></tr></thead><tbody>
<?php foreach ($members as $member): ?>
  <tr><td><?= e(pname($member)) ?></td><td><?= e($member['patient_code'] ?: '—') ?></td><td><?= e($member['relation_to_head'] ?: '—') ?></td><td><?= e(ucfirst(str_replace('_',' ',(string)$member['living_situation']))) ?></td><td><?= $member['account_active'] ? '<span class="badge b-ok">Active</span>' : '<span class="badge b-muted">Walk-in / inactive</span>' ?></td><td><a class="btn sm" href="<?= url('patient.php?id=' . $member['id']) ?>">Open</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>

<?php if (can('patients.edit')): ?>
<div class="card"><h2>Merge duplicate household</h2><form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="merge"><input type="hidden" name="household_id" value="<?= $id ?>">
<label>Keep this household as target<select name="target_household_id" required><option value="">Choose a target household</option><?php foreach ($list as $other): if ((int)$other['id'] !== $id): ?><option value="<?= (int)$other['id'] ?>"><?= e($other['household_code'] . ' — ' . ($other['barangay_name'] ?: 'Unknown')) ?></option><?php endif; endforeach; ?></select></label>
<button class="btn danger sm" data-confirm="Merge the duplicate into the target household?">Merge duplicate</button></form></div>
<?php endif; ?>
<?php endif; endif; ?>
<?php page_end();
