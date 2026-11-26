<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('inventory.view');
$manage = can('inventory.manage');
if (is_post()) {
    if (!$manage) { flash('error', 'You are not allowed to change the inventory.'); redirect('inventory.php'); }
    $act = p('action');
    try {
        if ($act === 'add_medicine') {
            $name = trim(p('name')); $qty = filter_var(p('qty'), FILTER_VALIDATE_INT);
            $unit = p('unit'); $expiry = p('expiry_date'); $supplier = trim(p('supplier')); $notes = trim(p('notes'));
            $expiryDate = DateTime::createFromFormat('Y-m-d', $expiry);
            if ($name === '') { throw new RuntimeException('Enter the medicine name.'); }
            if ($qty === false || $qty < 1) { throw new RuntimeException('Quantity must be at least 1.'); }
            if (!in_array($unit, ['tablet', 'capsule', 'bottle', 'box', 'vial', 'sachet', 'unit'], true)) { throw new RuntimeException('Choose a valid stock unit.'); }
            if (!$expiryDate || $expiryDate->format('Y-m-d') !== $expiry || $expiry < date('Y-m-d')) { throw new RuntimeException('Enter an expiry date today or later.'); }
            if (mb_strlen($supplier) > 120 || mb_strlen($notes) > 255) { throw new RuntimeException('Supplier must be under 120 characters and notes under 256 characters.'); }
            $pdo = db(); $pdo->beginTransaction();
            q("INSERT INTO medicines (name, generic_name, strength, form, unit, reorder_level) VALUES (?, ?, '', 'Other', ?, 20)", [$name, $name, $unit]);
            $medicineId = (int) $pdo->lastInsertId();
            $batchNo = 'INIT-' . str_pad((string) $medicineId, 6, '0', STR_PAD_LEFT);
            q('INSERT INTO medicine_batches (medicine_id, batch_no, expiry_date, qty_received, qty_available, supplier, date_received, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$medicineId, $batchNo, $expiry, $qty, $qty, $supplier ?: null, date('Y-m-d'), $u['id']]);
            q("INSERT INTO inventory_transactions (medicine_id, batch_id, type, quantity, note, user_id) VALUES (?, ?, 'receive', ?, ?, ?)",
                [$medicineId, (int) $pdo->lastInsertId(), $qty, $notes ?: 'Initial stock received', $u['id']]);
            $pdo->commit();
            audit('medicine_added', 'medicine', $medicineId, $name . ' +' . $qty . ' ' . $unit);
            flash('success', 'Medicine and initial stock saved.');
        } elseif ($act === 'edit_medicine') {
            $name = trim(p('name')); $unit = p('unit');
            if ($name === '') { throw new RuntimeException('Enter the medicine name.'); }
            if (!in_array($unit, ['tablet', 'capsule', 'bottle', 'box', 'vial', 'sachet', 'unit'], true)) { throw new RuntimeException('Choose a valid stock unit.'); }
            q('UPDATE medicines SET name = ?, unit = ? WHERE id = ?', [$name, $unit, (int) p('id')]);
            audit('medicine_edited', 'medicine', (int) p('id'), $name);
            flash('success', 'Medicine updated.');
        } elseif ($act === 'receive') {
            $mid = (int) p('medicine_id'); $qty = (int) p('qty'); $exp = p('expiry_date'); $bn = trim(p('batch_no'));
            if (!val('SELECT id FROM medicines WHERE id = ? AND is_active = 1', [$mid])) { throw new RuntimeException('Select a medicine.'); }
            if ($qty < 1) { throw new RuntimeException('Quantity must be at least 1.'); }
            $d = DateTime::createFromFormat('Y-m-d', $exp);
            if (!$d || $d->format('Y-m-d') !== $exp) { throw new RuntimeException('Enter a valid expiry date.'); }
            if ($exp < date('Y-m-d')) { throw new RuntimeException('This batch is already expired and cannot be received into stock.'); }
            if ($bn === '') { $bn = 'AUTO-' . $mid . '-' . date('ymdHis') . '-' . random_int(100, 999); }
            $supplier = trim(p('supplier')); $notes = trim(p('notes'));
            if (mb_strlen($supplier) > 120 || mb_strlen($notes) > 255) { throw new RuntimeException('Supplier must be under 120 characters and notes under 256 characters.'); }
            $pdo = db(); $pdo->beginTransaction();
            $b = row('SELECT * FROM medicine_batches WHERE medicine_id = ? AND batch_no = ? FOR UPDATE', [$mid, $bn]);
            if ($b) {
                if ($b['expiry_date'] !== $exp) { $pdo->rollBack(); throw new RuntimeException('Batch ' . $bn . ' already exists with a different expiry date.'); }
                q('UPDATE medicine_batches SET qty_available = qty_available + ?, qty_received = qty_received + ? WHERE id = ?', [$qty, $qty, $b['id']]);
                $bid = (int) $b['id'];
            } else {
                q('INSERT INTO medicine_batches (medicine_id, batch_no, expiry_date, qty_received, qty_available, supplier, date_received, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$mid, $bn, $exp, $qty, $qty, $supplier ?: null, date('Y-m-d'), $u['id']]);
                $bid = (int) $pdo->lastInsertId();
            }
            q("INSERT INTO inventory_transactions (medicine_id, batch_id, type, quantity, note, user_id) VALUES (?, ?, 'receive', ?, ?, ?)", [$mid, $bid, $qty, $notes ?: ($supplier ? 'Received from ' . $supplier : 'Stock received'), $u['id']]);
            $pdo->commit();
            audit('stock_received', 'medicine', $mid, 'Batch ' . $bn . ' +' . $qty);
            flash('success', 'Stock recorded.');
        } elseif ($act === 'writeoff') {
            $pdo = db(); $pdo->beginTransaction();
            $b = row('SELECT * FROM medicine_batches WHERE id = ? FOR UPDATE', [(int) p('batch')]);
            if (!$b || $b['expiry_date'] >= date('Y-m-d') || $b['qty_available'] < 1) { $pdo->rollBack(); throw new RuntimeException('Only expired batches with remaining stock can be written off.'); }
            q('UPDATE medicine_batches SET qty_available = 0 WHERE id = ?', [$b['id']]);
            q("INSERT INTO inventory_transactions (medicine_id, batch_id, type, quantity, note, user_id) VALUES (?, ?, 'expired_writeoff', ?, 'Expired stock written off', ?)", [$b['medicine_id'], $b['id'], -$b['qty_available'], $u['id']]);
            $pdo->commit();
            audit('expired_writeoff', 'batch', $b['id'], $b['batch_no'] . ' -' . $b['qty_available']);
            flash('success', 'Expired batch written off.');
        } elseif ($act === 'adjust') {
            if (p('note') === '') { throw new RuntimeException('A reason is required for a stock adjustment.'); }
            $pdo = db(); $pdo->beginTransaction();
            $b = row('SELECT * FROM medicine_batches WHERE id = ? FOR UPDATE', [(int) p('batch')]);
            $new = (int) p('new_qty');
            if (!$b || $new < 0) { $pdo->rollBack(); throw new RuntimeException('Invalid adjustment.'); }
            $diff = $new - (int) $b['qty_available'];
            if ($diff !== 0) {
                q('UPDATE medicine_batches SET qty_available = ? WHERE id = ?', [$new, $b['id']]);
                q("INSERT INTO inventory_transactions (medicine_id, batch_id, type, quantity, note, user_id) VALUES (?, ?, 'adjust', ?, ?, ?)", [$b['medicine_id'], $b['id'], $diff, p('note'), $u['id']]);
                audit('stock_adjusted', 'batch', $b['id'], $b['qty_available'] . ' -> ' . $new . ': ' . p('note'));
            }
            $pdo->commit();
            flash('success', 'Stock adjusted.');
        }
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) { db()->rollBack(); }
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        if (db()->inTransaction()) { db()->rollBack(); }
        error_log('inventory: ' . $ex->getMessage());
        flash('error', $ex->getCode() === '23000' ? 'That medicine (name, strength and form) already exists.' : 'Could not save. Please try again.');
    }
    redirect('inventory.php' . (p('back') ? '?' . p('back') : ''));
}
$tab = g('tab', 'list'); $medId = (int) g('med'); $qs = g('q');
page_start('Inventory');
$allMeds = rows('SELECT id, name, strength, form FROM medicines WHERE is_active = 1 ORDER BY name');
if ($medId) {
    $m = row('SELECT * FROM medicines WHERE id = ?', [$medId]);
    if (!$m) { redirect('inventory.php'); }
    echo '<p><a href="' . url('inventory.php') . '">Back to inventory</a></p><div class="card"><h2>' . e(medicine_label($m)) . '</h2><p class="muted">' . ($m['generic_name'] !== $m['name'] ? e($m['generic_name']) : '') . ($m['brand'] ? ' · ' . e($m['brand']) : '') . ' · reorder level ' . (int) $m['reorder_level'] . ' ' . e($m['unit']) . '</p>';
    if ($manage) {
        $unitOptions = ['tablet' => 'Tablet', 'capsule' => 'Capsule', 'bottle' => 'Bottle', 'box' => 'Box', 'vial' => 'Vial', 'sachet' => 'Sachet', 'unit' => 'Unit'];
        if (!isset($unitOptions[$m['unit']])) { $unitOptions[$m['unit']] = $m['unit']; }
        echo '<details><summary>Edit medicine details</summary><form method="post" class="mt">' . csrf_field() . '<input type="hidden" name="action" value="edit_medicine"><input type="hidden" name="id" value="' . $medId . '"><input type="hidden" name="back" value="med=' . $medId . '"><div class="fg">' . input_field('Medicine name', 'name', $m['name'], 'text', 'required') . select_field('Unit', 'unit', $unitOptions, $m['unit'], 'required') . '</div><button class="btn mt">Save</button></form></details>';
    }
    echo '</div><div class="card"><h2>Batches</h2><div class="tw"><table><thead><tr><th>Batch</th><th>Expiry</th><th>Received</th><th>Available</th><th>Supplier</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach (rows('SELECT * FROM medicine_batches WHERE medicine_id = ? ORDER BY expiry_date', [$medId]) as $b) {
        $exp = $b['expiry_date'] < date('Y-m-d'); $soon = !$exp && $b['expiry_date'] <= date('Y-m-d', strtotime('+90 days'));
        echo '<tr><td>' . e($b['batch_no']) . '</td><td class="nowrap">' . e(fmt_date($b['expiry_date'])) . '</td><td>' . (int) $b['qty_received'] . '<div class="muted small">' . e(fmt_date($b['date_received'])) . '</div></td><td><b>' . (int) $b['qty_available'] . '</b></td><td class="small">' . e((string) $b['supplier']) . '</td><td>' . ($exp ? '<span class="badge b-bad">Expired</span>' : ($soon ? '<span class="badge b-warn">Expires soon</span>' : '<span class="badge b-ok">OK</span>')) . '</td><td><div class="actions">';
        if ($manage && $exp && $b['qty_available'] > 0) { echo '<form method="post" data-confirm="Write off this expired batch?">' . csrf_field() . '<input type="hidden" name="action" value="writeoff"><input type="hidden" name="batch" value="' . $b['id'] . '"><input type="hidden" name="back" value="med=' . $medId . '"><button class="btn danger sm">Write off</button></form>'; }
        if ($manage && !$exp) { echo '<details><summary>Adjust</summary><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="adjust"><input type="hidden" name="batch" value="' . $b['id'] . '"><input type="hidden" name="back" value="med=' . $medId . '"><input type="number" name="new_qty" min="0" value="' . (int) $b['qty_available'] . '" style="width:80px"><input name="note" placeholder="Reason" required><button class="btn sm">Save</button></form></details>'; }
        echo '</div></td></tr>';
    }
    echo '</tbody></table></div></div><div class="card"><h2>Stock movement history</h2><div class="tw"><table><thead><tr><th>When</th><th>Type</th><th>Qty</th><th>Batch</th><th>Note</th><th>By</th></tr></thead><tbody>';
    foreach (rows('SELECT t.*, b.batch_no, u.first_name, u.last_name FROM inventory_transactions t LEFT JOIN medicine_batches b ON b.id = t.batch_id LEFT JOIN users u ON u.id = t.user_id WHERE t.medicine_id = ? ORDER BY t.id DESC LIMIT 100', [$medId]) as $t) {
        echo '<tr><td class="nowrap">' . e(fmt_dt($t['created_at'])) . '</td><td>' . e(str_replace('_', ' ', $t['type'])) . '</td><td><b style="color:' . ($t['quantity'] < 0 ? 'var(--bad)' : 'var(--ok)') . '">' . ($t['quantity'] > 0 ? '+' : '') . (int) $t['quantity'] . '</b></td><td>' . e((string) $t['batch_no']) . '</td><td class="small">' . e((string) $t['note']) . '</td><td class="small">' . e(trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? ''))) . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
    page_end(); exit;
}
$tabs = ['list' => 'Medicines', 'movements' => 'Stock movements'];
if ($manage) { $tabs += ['receive' => 'Receive stock', 'add' => 'Add medicine']; }
echo '<div class="tabs">';
foreach ($tabs as $k => $l) { echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="' . url('inventory.php?tab=' . $k) . '">' . e($l) . '</a>'; }
echo '</div>';
if ($tab === 'add' && $manage) {
    $unitOptions = ['' => 'Choose a unit', 'tablet' => 'Tablet', 'capsule' => 'Capsule', 'bottle' => 'Bottle', 'box' => 'Box', 'vial' => 'Vial', 'sachet' => 'Sachet', 'unit' => 'Unit'];
    echo '<div class="card"><h2>Add a medicine</h2><p class="muted small">Enter the name as it appears on the package, including strength or form when relevant. Initial stock will be recorded with it.</p><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="add_medicine"><div class="fg">' . input_field('Medicine name', 'name', '', 'text', 'required maxlength="120"') . input_field('Quantity', 'qty', '', 'number', 'required min="1" step="1"') . select_field('Unit', 'unit', $unitOptions, '', 'required') . input_field('Expiry date', 'expiry_date', '', 'date', 'required min="' . date('Y-m-d') . '"') . input_field('Supplier', 'supplier', '', 'text', 'maxlength="120"') . input_field('Notes', 'notes', '', 'text', 'maxlength="255"') . '</div><button class="btn mt">Add medicine and stock</button></form></div>';
} elseif ($tab === 'receive' && $manage) {
    echo '<div class="card"><h2>Record stock received</h2><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="receive"><div class="fg"><label class="f"><span>Medicine *</span><select name="medicine_id" required><option value="">Select…</option>';
    foreach ($allMeds as $m) { echo '<option value="' . $m['id'] . '">' . e(medicine_label($m)) . '</option>'; }
    echo '</select></label>' . input_field('Expiry date', 'expiry_date', '', 'date', 'required min="' . date('Y-m-d') . '"') . input_field('Quantity', 'qty', '', 'number', 'required min="1"') . input_field('Supplier', 'supplier', '', 'text', 'maxlength="120"') . input_field('Notes', 'notes', '', 'text', 'maxlength="255"') . '</div><button class="btn mt">Save stock</button></form></div>';
} elseif ($tab === 'movements') {
    echo '<div class="card"><div class="tw"><table><thead><tr><th>When</th><th>Medicine</th><th>Type</th><th>Qty</th><th>Batch</th><th>Note</th><th>By</th></tr></thead><tbody>';
    foreach (rows('SELECT t.*, m.name, m.strength, b.batch_no, u.first_name, u.last_name FROM inventory_transactions t JOIN medicines m ON m.id = t.medicine_id LEFT JOIN medicine_batches b ON b.id = t.batch_id LEFT JOIN users u ON u.id = t.user_id ORDER BY t.id DESC LIMIT 200') as $t) {
        echo '<tr><td class="nowrap">' . e(fmt_dt($t['created_at'])) . '</td><td>' . e(medicine_label($t)) . '</td><td>' . e(str_replace('_', ' ', $t['type'])) . '</td><td><b style="color:' . ($t['quantity'] < 0 ? 'var(--bad)' : 'var(--ok)') . '">' . ($t['quantity'] > 0 ? '+' : '') . (int) $t['quantity'] . '</b></td><td>' . e((string) $t['batch_no']) . '</td><td class="small">' . e((string) $t['note']) . '</td><td class="small">' . e(trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? ''))) . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
} else {
    $where = ''; $pr = [];
    if ($qs !== '') { $where = 'AND (m.name LIKE ? OR m.generic_name LIKE ? OR m.brand LIKE ?)'; $l = '%' . $qs . '%'; $pr = [$l, $l, $l]; }
    $list = stock_summary($where, $pr);
    echo '<div class="card"><form class="filters" method="get">' . input_field('Search medicine', 'q', $qs, 'text', 'placeholder="Name, generic or brand"') . '<button class="btn">' . icon('search', 16) . ' Search</button></form><div class="tw"><table><thead><tr><th>ID</th><th>Medicine</th><th>Form</th><th>Available (unexpired)</th><th>Expired qty</th><th>Next expiry</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($list as $m) {
        echo '<tr><td>' . (int) $m['id'] . '</td><td><b>' . e(medicine_label($m)) . '</b>' . ($m['generic_name'] !== $m['name'] || $m['brand'] ? '<div class="muted small">' . ($m['generic_name'] !== $m['name'] ? e($m['generic_name']) : '') . ($m['brand'] ? ' · ' . e($m['brand']) : '') . '</div>' : '') . '</td><td>' . e($m['form'] === 'Other' ? '—' : $m['form']) . '</td><td><b>' . (int) $m['stock'] . '</b> ' . e($m['unit']) . '<div class="muted small">reorder at ' . (int) $m['reorder_level'] . '</div></td><td>' . ((int) $m['expired_qty'] > 0 ? '<b style="color:var(--bad)">' . (int) $m['expired_qty'] . '</b>' : '0') . '</td><td class="nowrap">' . e(fmt_date($m['next_expiry'])) . '</td><td>' . stock_badge($m) . '</td><td><a class="btn sec sm" href="' . url('inventory.php?med=' . $m['id']) . '">Batches</a></td></tr>';
    }
    if (!$list) { echo empty_row(8, 'No medicines found.'); }
    echo '</tbody></table></div></div>';
}
page_end();
