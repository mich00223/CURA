<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function patient_search_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$u = user();
if (!$u) {
    patient_search_json_response(['patients' => [], 'message' => 'Please log in again.'], 401);
}
if (!can('appointments.manage')) {
    patient_search_json_response(['patients' => [], 'message' => 'You are not allowed to search patients for booking.'], 403);
}

$rawQuery = $_GET['q'] ?? '';
if (!is_scalar($rawQuery)) {
    patient_search_json_response(['patients' => [], 'message' => 'Enter a valid search term.'], 400);
}
$query = trim((string) $rawQuery);
if (mb_strlen($query) > 100) {
    patient_search_json_response(['patients' => [], 'message' => 'Search terms must be 100 characters or fewer.'], 400);
}
if ($query === '') {
    patient_search_json_response(['patients' => [], 'message' => 'Enter a patient ID, name, or mobile number.']);
}
if (mb_strlen($query) < 2 && !ctype_digit($query)) {
    patient_search_json_response(['patients' => [], 'message' => 'Type at least two characters to search.']);
}
if (rate_limited('patient-search:' . $u['id'] . ':' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 60, 60)) {
    patient_search_json_response(['patients' => [], 'message' => 'Too many searches. Please wait a minute and try again.'], 429);
}

$patients = search_booking_patients($query);
$results = [];
foreach ($patients as $patient) {
    $results[] = [
        'id' => (int) $patient['id'],
        'patient_code' => (string) ($patient['patient_code'] ?? ''),
        'name' => pname($patient),
        'mobile' => (string) ($patient['mobile'] ?? ''),
    ];
}
patient_search_json_response([
    'patients' => $results,
    'message' => $results ? '' : 'No patients matched that search.',
]);
