<?php
// Clinical helpers: vital sign flags, medicine stock, mini charts.

// Flags unusual readings for clinical review. This is NOT a diagnosis.
// Returns ['flags' => [...text...], 'severe' => bool]
function vital_flags(array $v, int $age): array
{
    $f = [];
    $severe = false;
    $adult = $age >= 18;
    $sys = $v['bp_systolic'] ?? null; $dia = $v['bp_diastolic'] ?? null;
    if ($adult && $sys !== null && $dia !== null) {
        if ($sys >= 180 || $dia >= 120) { $f[] = 'Very high blood pressure'; $severe = true; }
        elseif ($sys >= 140 || $dia >= 90) { $f[] = 'Elevated blood pressure'; }
        elseif ($sys < 90 || $dia < 60) { $f[] = 'Low blood pressure'; if ($sys < 80) { $severe = true; } }
    }
    $t = $v['temperature'] ?? null;
    if ($t !== null) {
        if ($t >= 39.5) { $f[] = 'High fever'; $severe = true; }
        elseif ($t >= 38.0) { $f[] = 'Fever'; }
        elseif ($t < 35.5) { $f[] = 'Low body temperature'; }
    }
    $pr = $v['pulse'] ?? null;
    if ($adult && $pr !== null) {
        if ($pr > 120 || $pr < 45) { $f[] = 'Abnormal pulse rate'; $severe = true; }
        elseif ($pr > 100) { $f[] = 'Fast pulse'; }
        elseif ($pr < 55) { $f[] = 'Slow pulse'; }
    }
    $rr = $v['resp_rate'] ?? null;
    if ($adult && $rr !== null) {
        if ($rr > 30 || $rr < 8) { $f[] = 'Abnormal respiratory rate'; $severe = true; }
        elseif ($rr > 20 || $rr < 12) { $f[] = 'Respiratory rate outside usual range'; }
    }
    $o = $v['spo2'] ?? null;
    if ($o !== null) {
        if ($o < 92) { $f[] = 'Low oxygen saturation'; $severe = true; }
        elseif ($o < 95) { $f[] = 'Borderline oxygen saturation'; }
    }
    $b = $v['bmi'] ?? null;
    if ($adult && $b !== null) {
        if ($b < 18.5) { $f[] = 'BMI below 18.5'; }
        elseif ($b >= 30) { $f[] = 'BMI 30 or above'; }
    }
    return ['flags' => $f, 'severe' => $severe];
}

function stock_summary(string $where = '', array $params = []): array
{
    return rows("SELECT m.*,
        COALESCE(SUM(CASE WHEN b.expiry_date >= CURDATE() THEN b.qty_available ELSE 0 END), 0) AS stock,
        COALESCE(SUM(CASE WHEN b.expiry_date < CURDATE() THEN b.qty_available ELSE 0 END), 0) AS expired_qty,
        MIN(CASE WHEN b.expiry_date >= CURDATE() AND b.qty_available > 0 THEN b.expiry_date END) AS next_expiry
        FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id = m.id
        WHERE m.is_active = 1 $where GROUP BY m.id ORDER BY m.name", $params);
}
function stock_status(array $m): string
{
    if ((int) $m['stock'] <= 0) { return 'out'; }
    if ((int) $m['stock'] <= (int) $m['reorder_level']) { return 'low'; }
    return 'ok';
}
function stock_badge(array $m): string
{
    $s = stock_status($m);
    $map = ['out' => ['bad', 'Out of stock'], 'low' => ['warn', 'Low stock'], 'ok' => ['ok', 'In stock']];
    $h = '<span class="badge b-' . $map[$s][0] . '">' . $map[$s][1] . '</span>';
    if ((int) $m['expired_qty'] > 0) { $h .= ' <span class="badge b-bad">Has expired</span>'; }
    return $h;
}

// Tiny inline SVG line chart for trends.
function spark(array $vals, string $color = '#2563EB'): string
{
    $vals = array_values(array_filter($vals, function ($v) { return $v !== null; }));
    if (count($vals) < 2) { return '<span class="muted">not enough data</span>'; }
    $w = 120; $h = 34;
    $min = min($vals); $max = max($vals);
    $rng = ($max - $min) ?: 1;
    $pts = [];
    $n = count($vals);
    foreach ($vals as $i => $v) {
        $pts[] = round($i * ($w - 4) / ($n - 1) + 2, 1) . ',' . round($h - 4 - (($v - $min) / $rng) * ($h - 8), 1);
    }
    return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '"><polyline fill="none" stroke="' . $color . '" stroke-width="2" points="' . implode(' ', $pts) . '"/></svg>';
}
