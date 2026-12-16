<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!user()) { http_response_code(401); echo json_encode(['slots' => [], 'message' => 'Please log in again.']); exit; }
$svc = row('SELECT * FROM health_services WHERE id = ? AND is_active = 1', [(int) g('service')]);
$date = g('date');
if (!$svc) { echo json_encode(['slots' => [], 'message' => 'Please choose a service.']); exit; }
$parsedDate = DateTime::createFromFormat('Y-m-d', $date);
if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
    http_response_code(400);
    echo json_encode(['slots' => [], 'message' => 'Please choose a valid date.']);
    exit;
}
$win = (int) setting('booking_window_days', 30);
if ($date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+' . $win . ' days'))) {
    echo json_encode(['slots' => [], 'message' => 'Please choose a date within the next ' . $win . ' days.']); exit;
}
$out = [];
foreach (slots_for($svc, $date) as $s) {
    $out[] = ['time' => $s['time'], 'label' => date('g:i A', strtotime($s['time'])), 'left' => $s['left']];
}
echo json_encode(['slots' => $out, 'message' => $out ? '' : 'The health center is closed or fully unavailable on this date.']);
