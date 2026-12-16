<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/registration.php';
require_once dirname(__DIR__) . '/includes/authentication.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}
if (APP_ENV !== 'local') {
    fwrite(STDERR, "FAIL - This integration test is available only in APP_ENV=local.\n");
    exit(1);
}

$results = [];
$createdUsers = [];
$createdPatients = [];
$createdHouseholds = [];
$createdMobiles = [];
$ownerHouseholdCode = '';
$barangay = row('SELECT id FROM barangays WHERE active = 1 ORDER BY id LIMIT 1');
if (!$barangay) {
    fwrite(STDERR, "FAIL - Active barangay seed is required.\n");
    exit(1);
}

function registration_test_result(string $name, bool $passed, string $detail = ''): void
{
    global $results;
    $results[] = [$name, $passed, $detail];
}

function registration_test_input(string $case, int $barangayId): array
{
    $mobile = '09' . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
    $nameSuffix = ucfirst(preg_replace('/[^A-Za-z]/', '', $case));
    $v = [
        'first_name' => 'Cura',
        'last_name' => $nameSuffix . 'Resident',
        'middle_initial' => 'T',
        'suffix' => '',
        'birth_date' => '1990-01-15',
        'sex' => 'female',
        'mobile' => $mobile,
        'email' => 'cura.' . strtolower($case) . '.' . bin2hex(random_bytes(4)) . '@example.test',
        'barangay_id' => (string) $barangayId,
        'purok' => 'Test Purok',
        'street_landmark' => 'Test street',
        'living_situation' => $case,
        'families_count' => '',
        'family_label' => '',
        'head_name' => '',
        'relation_to_head' => '',
        'own_family_with_you' => '',
        'own_family_count' => '',
        'place_manager' => '',
        'stay_duration' => '',
        'household_code' => '',
        'other_living' => '',
        'password' => 'CuraTest2026!',
        'password2' => 'CuraTest2026!',
        'consent' => '1',
    ];
    if ($case === 'owner') {
        $v['families_count'] = '1';
    } elseif ($case === 'renter') {
        $v['families_count'] = '2';
        $v['family_label'] = 'Second family';
    } elseif ($case === 'staying_with_other_household') {
        $v['head_name'] = 'Test Host';
        $v['relation_to_head'] = 'Relative';
        $v['own_family_with_you'] = 'yes';
        $v['own_family_count'] = '3';
    } elseif ($case === 'boarder') {
        $v['place_manager'] = 'Test Manager';
    } elseif ($case === 'temporary') {
        $v['stay_duration'] = 'under_1_month';
        $v['families_count'] = '2';
        $v['family_label'] = 'Second family';
        $v['own_family_with_you'] = 'yes';
        $v['own_family_count'] = '4';
        $v['place_manager'] = 'Stale manager value';
        $v['other_living'] = 'Stale other value';
        $v['head_name'] = 'Stale host value';
        $v['relation_to_head'] = 'Relative';
    } elseif ($case === 'temporary_1_to_6') {
        $v['living_situation'] = 'temporary';
        $v['stay_duration'] = 'one_to_six_months';
    } elseif ($case === 'temporary_more_than_6') {
        $v['living_situation'] = 'temporary';
        $v['stay_duration'] = 'more_than_six_months';
    } elseif ($case === 'other') {
        $v['other_living'] = 'Seasonal work';
    }
    return resident_registration_values($v);
}

$scenarios = [
    'owner' => 'owner',
    'renter' => 'renter',
    'staying_with_other_household' => 'staying_with_other_household',
    'boarder' => 'boarder',
    'temporary_under_1_month' => 'temporary',
    'temporary_1_to_6_months' => 'temporary_1_to_6',
    'temporary_more_than_6_months' => 'temporary_more_than_6',
    'other' => 'other',
];

try {
    foreach ($scenarios as $label => $case) {
        try {
            $values = registration_test_input($case, (int) $barangay['id']);
            if ($label === 'renter') {
                $values['household_code'] = $ownerHouseholdCode;
            } elseif ($label === 'boarder') {
                $values['household_code'] = 'HH-NOT-VALID';
            }
            $created = create_registered_resident($values);
            $createdUsers[] = $created['user_id'];
            $createdPatients[] = $created['patient_id'];
            $createdMobiles[] = $created['mobile'];
            $resident = row(
                'SELECT r.*, h.household_code AS actual_household_code, h.families_count AS actual_families_count,
                        f.label AS actual_family_label, p.living_situation AS patient_situation
                 FROM residents r
                 JOIN households h ON h.id = r.household_id
                 JOIN family_units f ON f.id = r.family_unit_id
                 JOIN patients p ON p.id = r.patient_id
                 WHERE r.id = ?',
                [$created['resident_id']]
            );
            if (!$resident) {
                throw new RuntimeException('Resident, household, family unit, or patient row was not saved.');
            }
            $createdHouseholds[(int) $resident['household_id']] = (int) $resident['household_id'];
            if ($label === 'owner') {
                $ownerHouseholdCode = $resident['actual_household_code'];
            }

            $valid = $resident['living_situation'] === $values['living_situation']
                && $resident['patient_situation'] === $values['living_situation']
                && (int) $resident['user_id'] === $created['user_id']
                && (int) $resident['patient_id'] === $created['patient_id'];
            if ($label === 'owner') {
                $valid = $valid && (int) $resident['families_count'] === 1
                    && $resident['family_label'] === 'Main family';
            } elseif ($label === 'renter') {
                $valid = $valid && $resident['actual_household_code'] === $ownerHouseholdCode
                    && (int) $resident['families_count'] === 2
                    && $resident['family_label'] === 'Second family'
                    && $resident['family_unit_id'] !== null;
            } elseif ($label === 'staying_with_other_household') {
                $valid = $valid && $resident['relation_to_head'] === 'Relative'
                    && $resident['own_family_with_you'] === 'yes'
                    && (int) $resident['own_family_count'] === 3
                    && $resident['household_role'] === 'relative';
            } elseif ($label === 'boarder') {
                $valid = $valid && $resident['place_manager'] === 'Test Manager'
                    && $resident['household_role'] === 'boarder'
                    && $resident['actual_household_code'] !== 'HH-NOT-VALID';
            } elseif ($label === 'temporary_under_1_month') {
                $valid = $valid && $resident['stay_duration'] === 'under_1_month'
                    && $resident['families_count'] === null
                    && $resident['relation_to_head'] === null
                    && $resident['own_family_with_you'] === null
                    && $resident['place_manager'] === null
                    && $resident['other_living'] === null;
            } elseif ($label === 'temporary_1_to_6_months') {
                $valid = $valid && $resident['stay_duration'] === 'one_to_six_months';
            } elseif ($label === 'temporary_more_than_6_months') {
                $valid = $valid && $resident['stay_duration'] === 'more_than_six_months';
            } elseif ($label === 'other') {
                $valid = $valid && $resident['other_living'] === 'Seasonal work';
            }
            registration_test_result('Register ' . str_replace('_', ' ', $label) . ' and save linked rows', $valid);

            if ($label === 'owner') {
                $state = authenticate_credentials($values['email'], $values['password']);
                registration_test_result('Unverified resident is sent to verification', $state['status'] === 'unverified');
            }
            q('UPDATE users SET is_active = 1, mobile_verified_at = NOW() WHERE id = ?', [$created['user_id']]);

            if ($label === 'owner') {
                $state = authenticate_credentials($values['email'], $values['password']);
                registration_test_result('Login using email', $state['status'] === 'authenticated');
            } elseif ($label === 'renter') {
                $state = authenticate_credentials($created['mobile'], $values['password']);
                registration_test_result('Login using 09 mobile format', $state['status'] === 'authenticated');
            } elseif ($label === 'staying_with_other_household') {
                $international = '+63' . substr($created['mobile'], 1);
                $state = authenticate_credentials($international, $values['password']);
                registration_test_result('Login using +63 mobile format', $state['status'] === 'authenticated');
            } elseif ($label === 'boarder') {
                $state = authenticate_credentials($values['email'], 'WrongPassword2026!');
                registration_test_result('Reject wrong password', $state['status'] === 'wrong_password');
            }
        } catch (Throwable $ex) {
            registration_test_result('Register ' . str_replace('_', ' ', $label) . ' and save linked rows', false, $ex->getMessage());
        }
    }

    $familyUnits = row(
        'SELECT COUNT(DISTINCT r.family_unit_id) AS unit_count, COUNT(DISTINCT r.household_id) AS household_count,
                MAX(h.families_count) AS families_count
         FROM residents r JOIN households h ON h.id = r.household_id
         WHERE r.household_code = ?',
        [$ownerHouseholdCode]
    );
    registration_test_result(
        'Two families in one household remain separate',
        $familyUnits && (int) $familyUnits['unit_count'] === 2
            && (int) $familyUnits['household_count'] === 1
            && (int) $familyUnits['families_count'] === 2
    );
    registration_test_result(
        'Unknown account gets a friendly not-found state',
        authenticate_credentials('not-a-cura-account@example.test', 'CuraTest2026!')['status'] === 'not_found'
    );
} finally {
    $pdo = db();
    try {
        $pdo->beginTransaction();
        foreach (array_unique($createdUsers) as $userId) {
            q(
                "DELETE FROM audit_logs
                 WHERE action = 'register' AND entity = 'user' AND entity_id = ? AND user_id = ?
                   AND details = ?",
                [$userId, $userId, 'Resident registration and consent recorded']
            );
            q('DELETE FROM residents WHERE user_id = ?', [$userId]);
            q('DELETE FROM patients WHERE user_id = ?', [$userId]);
            q('DELETE FROM users WHERE id = ?', [$userId]);
        }
        foreach (array_unique($createdPatients) as $patientId) {
            q('DELETE FROM patients WHERE id = ?', [$patientId]);
        }
        foreach (array_unique($createdHouseholds) as $householdId) {
            q('DELETE FROM family_units WHERE household_id = ?', [$householdId]);
            q('DELETE FROM households WHERE id = ?', [$householdId]);
        }
        foreach (array_unique($createdMobiles) as $mobile) {
            q('DELETE FROM otp_verifications WHERE mobile = ?', [$mobile]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        registration_test_result('Clean up temporary registrations', false, $ex->getMessage());
    }
}

$failed = 0;
foreach ($results as [$name, $passed, $detail]) {
    if (!$passed) {
        $failed++;
    }
    echo ($passed ? 'PASS' : 'FAIL') . ' - ' . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}
echo 'SUMMARY - ' . count($results) . ' checks, ' . $failed . ' failed' . PHP_EOL;
exit($failed ? 1 : 0);
