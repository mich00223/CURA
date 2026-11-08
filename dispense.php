<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('dispense');
$rxId = (int) (is_post() ? p('rx') : g('rx'));

if (is_post() && $rxId) {
    $rx = row("SELECT rx.*, p.first_name, p.last_name FROM prescriptions rx JOIN consultations c ON c.id = rx.consultation_id JOIN patients p ON p.id = rx.patient_id WHERE rx.id = ? AND c.status = 'final' AND rx.status IN ('pending','partial')", [$rxId]);
    if (!$rx) { flash('error', 'Prescription not found or already closed.'); redirect('dispense.php'); }
    $pdo = db(); $pdo->beginTransaction();
    $done = 0; $fail = null;
    try {
        foreach (($_POST['qty'] ?? []) as $iid => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) { continue; }
            $it = row('SELECT * FROM prescription_items WHERE id = ? AND prescription_id = ? FOR UPDATE', [(int) $iid, $rxId]);
            if (!$it) { $fail = 'A prescription item was not found.'; break; }
            if (!$it['medicine_id']) { $fail = $it['medicine_name'] . ' is not linked to the inventory and cannot be dispensed here.'; break; }
            $remaining = (int) $it['quantity'] - (int) $it['qty_dispensed'];
            if ($qty > $remaining) { $fail = 'Cannot dispense more than prescribed for ' . $it['medicine_name'] . ' (remaining ' . $remaining . ').'; break; }
            $batches = rows('SELECT * FROM medicine_batches WHERE medicine_id = ? AND expiry_date >= CURDATE() AND qty_available > 0 ORDER BY expiry_date, id FOR UPDATE', [$it['medicine_id']]);
            $avail = array_sum(array_column($batches, 'qty_available'));
            if ($qty > $avail) { $fail = 'Insufficient stock for ' . $it['medicine_name'] . ': only ' . $avail . ' unexpired unit(s) available. Dispense a smaller (partial) quantity.'; break; }
            $need = $qty;
            foreach ($batches as $b) {
                if ($need <= 0) { break; }
                $take = min($need, (int) $b['qty_available']);
                q('UPDATE medicine_batches SET qty_available = qty_available - ? WHERE id = ?', [$take, $b['id']]);
                q('INSERT INTO medicine_dispensations (prescription_item_id, batch_id, quantity, dispensed_by) VALUES (?, ?, ?, ?)', [$it['id'], $b['id'], $take, $u['id']]);
                q("INSERT INTO inventory_transactions (medicine_id, batch_id, type, quantity, ref_type, ref_id, note, user_id) VALUES (?, ?, 'dispense', ?, 'prescription', ?, ?, ?)", [$it['medicine_id'], $b['id'], -$take, $rxId, 'Dispensed to ' . pname($rx), $u['id']]);
                $need -= $take;
            }
            q('UPDATE prescription_items SET qty_dispensed = qty_dispensed + ? WHERE id = ?', [$qty, $it['id']]);
            $done++;
        }
        if (!$fail && $done === 0) { $fail = 'Enter a quantity to dispense for at least one medicine.'; }
        if ($fail) { $pdo->rollBack(); flash('error', $fail); redirect('dispense.php?rx=' . $rxId); }
        $left = (int) val('SELECT COUNT(*) FROM prescription_items WHERE prescription_id = ? AND qty_dispensed < quantity', [$rxId]);
        q('UPDATE prescriptions SET status = ? WHERE id = ?', [$left ? 'partial' : 'dispensed', $rxId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('dispense: ' . $ex->getMessage());
        flash('error', 'Dispensing failed. Nothing was deducted. Please try again.');
        redirect('dispense.php?rx=' . $rxId);
    }
    audit('medicine_dispensed', 'prescription', $rxId, $done . ' item(s)');
    notify_patient((int) $rx['patient_id'], 'Medicines dispensed', 'Your medicines were released by the health center.', 'my_records.php');
    flash('success', 'Medicines dispensed and inventory updated.' . ($left ? ' Some items are still pending (partial dispensing).' : ''));
    redirect('dispense.php?rx=' . $rxId);
}
page_start('Dispensing');
if ($rxId) {
    $rx = row("SELECT rx.*, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, p.allergies, d.first_name AS d_first, d.last_name AS d_last FROM prescriptions rx JOIN consultations c ON c.id = rx.consultation_id JOIN patients p ON p.id = rx.patient_id JOIN users d ON d.id = rx.doctor_id WHERE rx.id = ? AND c.status = 'final'", [$rxId]);
    if (!$rx) { echo '<div class="card empty"><h2>Prescription not found</h2><a class="btn" href="' . url('dispense.php') . '">Back</a></div>'; page_end(); exit; }
    $items = rows('SELECT pi.*, (SELECT COALESCE(SUM(b.qty_available),0) FROM medicine_batches b WHERE b.medicine_id = pi.medicine_id AND b.expiry_date >= CURDATE()) AS stock FROM prescription_items pi WHERE pi.prescription_id = ? ORDER BY pi.id', [$rxId]);
    echo '<p><a href="' . url('dispense.php') . '">← Back to prescriptions</a></p><div class="card"><h2>' . e(pname($rx)) . ' <span class="pill">' . e($rx['patient_code']) . '</span> <span class="badge b-' . ($rx['status'] === 'dispensed' ? 'ok' : 'warn') . '">' . e(ucfirst($rx['status'])) . '</span></h2><p class="muted">Prescribed by Dr. ' . e($rx['d_first'] . ' ' . $rx['d_last']) . ' on ' . e(fmt_dt($rx['created_at'])) . '</p>';
    if ($rx['allergies']) { echo '<div class="flagbox sev"><b>Allergies:</b> ' . e($rx['allergies']) . '</div>'; }
    $editable = in_array($rx['status'], ['pending', 'partial'], true);
    echo '<form method="post" data-confirm="Dispense the quantities entered? Inventory will be deducted.">' . csrf_field() . '<input type="hidden" name="rx" value="' . $rxId . '"><div class="tw"><table><thead><tr><th>Medicine</th><th>Dosage / instructions</th><th>Prescribed</th><th>Dispensed</th><th>Remaining</th><th>In stock</th><th>Dispense now</th></tr></thead><tbody>';
    foreach ($items as $it) {
        $rem = (int) $it['quantity'] - (int) $it['qty_dispensed'];
        echo '<tr><td><b>' . e($it['medicine_name']) . '</b></td><td class="small">' . e($it['dosage'] . ' · ' . $it['frequency'] . ' · ' . $it['route'] . ' · ' . $it['duration']) . '<br>' . e((string) $it['instructions']) . '</td><td>' . (int) $it['quantity'] . '</td><td>' . (int) $it['qty_dispensed'] . '</td><td>' . $rem . '</td>';
        echo '<td>' . ($it['medicine_id'] ? ((int) $it['stock'] > 0 ? (int) $it['stock'] : '<span class="badge b-bad">None</span>') : '<span class="badge b-muted">Not in inventory</span>') . '</td><td>';
        if ($editable && $rem > 0 && $it['medicine_id']) { echo '<input type="number" name="qty[' . $it['id'] . ']" min="0" max="' . min($rem, (int) $it['stock']) . '" value="' . min($rem, (int) $it['stock']) . '" style="width:90px">'; }
        else { echo $rem > 0 ? '—' : '<span class="badge b-ok">Complete</span>'; }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
    if ($editable) { echo '<p class="hint">Quantities cannot exceed the remaining prescription or the unexpired stock. Expired medicines are never dispensed. Enter less than the full amount for partial dispensing.</p><div class="actions mt"><button class="btn lg">Dispense and update inventory</button></div>'; }
    echo '</form></div>';
    $hist = rows('SELECT md.*, pi.medicine_name, b.batch_no, u.first_name, u.last_name FROM medicine_dispensations md JOIN prescription_items pi ON pi.id = md.prescription_item_id JOIN medicine_batches b ON b.id = md.batch_id JOIN users u ON u.id = md.dispensed_by WHERE pi.prescription_id = ? ORDER BY md.id DESC', [$rxId]);
    echo '<div class="card"><h2>Dispensing record</h2><div class="tw"><table><thead><tr><th>When</th><th>Medicine</th><th>Batch</th><th>Qty</th><th>Dispensed by</th></tr></thead><tbody>';
    foreach ($hist as $h) { echo '<tr><td class="nowrap">' . e(fmt_dt($h['created_at'])) . '</td><td>' . e($h['medicine_name']) . '</td><td>' . e($h['batch_no']) . '</td><td>' . (int) $h['quantity'] . '</td><td>' . e($h['first_name'] . ' ' . $h['last_name']) . '</td></tr>'; }
    if (!$hist) { echo empty_row(5, 'Nothing dispensed yet.'); }
    echo '</tbody></table></div></div>';
    page_end(); exit;
}
$tab = g('tab', 'open'); $qs = g('q');
$w = ["c.status = 'final'"]; $pr = [];
$w[] = $tab === 'history' ? "rx.status IN ('dispensed')" : "rx.status IN ('pending','partial')";
if ($qs !== '') { $l = '%' . $qs . '%'; $w[] = "(p.patient_code LIKE ? OR CONCAT(p.first_name,' ',p.last_name) LIKE ?)"; array_push($pr, $l, $l); }
$list = rows("SELECT rx.*, p.first_name, p.middle_name, p.last_name, p.suffix, p.patient_code, d.last_name AS d_last, (SELECT COUNT(*) FROM prescription_items i WHERE i.prescription_id = rx.id) AS n FROM prescriptions rx JOIN consultations c ON c.id = rx.consultation_id JOIN patients p ON p.id = rx.patient_id JOIN users d ON d.id = rx.doctor_id WHERE " . implode(' AND ', $w) . ' ORDER BY rx.created_at DESC LIMIT 100', $pr);
?>
<div class="tabs"><a class="<?= $tab !== 'history' ? 'on' : '' ?>" href="<?= url('dispense.php') ?>">Pending prescriptions</a><a class="<?= $tab === 'history' ? 'on' : '' ?>" href="<?= url('dispense.php?tab=history') ?>">Completed</a></div>
<div class="card"><form class="filters" method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>"><?= input_field('Search patient', 'q', $qs, 'text', 'placeholder="Name or patient ID"') ?><button class="btn"><?= icon('search', 16) ?> Search</button></form>
<div class="tw"><table><thead><tr><th>Date</th><th>Patient</th><th>Doctor</th><th>Items</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td class="nowrap"><?= e(fmt_dt($r['created_at'])) ?></td><td><?= e(pname($r)) ?><div class="muted small"><?= e($r['patient_code']) ?></div></td><td>Dr. <?= e($r['d_last']) ?></td><td><?= (int) $r['n'] ?></td><td><span class="badge b-<?= $r['status'] === 'dispensed' ? 'ok' : 'warn' ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><a class="btn sm" href="<?= url('dispense.php?rx=' . $r['id']) ?>"><?= $tab === 'history' ? 'View' : 'Review & dispense' ?></a></td></tr>
<?php endforeach; if (!$list) { echo empty_row(6, 'No prescriptions here.'); } ?></tbody></table></div></div>
<?php page_end();
