<?php
require_once __DIR__ . '/bootstrap.php';

final class RegistrationInputException extends RuntimeException
{
    private array $fieldErrors;

    public function __construct(array $fieldErrors)
    {
        parent::__construct('Registration data is invalid.');
        $this->fieldErrors = $fieldErrors;
    }

    public function fieldErrors(): array
    {
        return $this->fieldErrors;
    }
}

function resident_registration_values(array $source): array
{
    $keys = [
        'first_name', 'last_name', 'middle_initial', 'suffix', 'birth_date', 'sex',
        'mobile', 'email', 'barangay_id', 'purok', 'street_landmark',
        'living_situation', 'families_count', 'family_label', 'head_name',
        'relation_to_head', 'own_family_with_you', 'own_family_count', 'place_manager',
        'stay_duration', 'household_code', 'other_living', 'password', 'password2', 'consent',
    ];
    $values = array_fill_keys($keys, '');
    foreach ($keys as $key) {
        if (isset($source[$key]) && is_scalar($source[$key])) {
            $values[$key] = trim((string) $source[$key]);
        }
    }
    $values['first_name'] = preg_replace('/\s+/u', ' ', $values['first_name']);
    $values['last_name'] = preg_replace('/\s+/u', ' ', $values['last_name']);
    $values['email'] = strtolower($values['email']);
    $values['household_code'] = strtoupper($values['household_code']);
    return $values;
}

function resident_registration_errors(array $v, bool $checkDatabase = true): array
{
    $errors = [];
    foreach ([
        'first_name' => 80,
        'last_name' => 80,
        'middle_initial' => 1,
        'head_name' => 120,
        'purok' => 80,
        'street_landmark' => 255,
        'place_manager' => 120,
        'other_living' => 120,
    ] as $field => $limit) {
        if (mb_strlen($v[$field]) > $limit) {
            $errors[$field] = 'Keep this field to ' . $limit . ' characters or fewer.';
        }
    }
    if (!preg_match('/^\p{L}[\p{L}\p{M} .\'-]*$/u', $v['first_name'])) {
        $errors['first_name'] = 'Enter your first name using letters.';
    }
    if (!preg_match('/^\p{L}[\p{L}\p{M} .\'-]*$/u', $v['last_name'])) {
        $errors['last_name'] = 'Enter your surname using letters.';
    }
    if ($v['middle_initial'] !== '' && mb_strlen($v['middle_initial']) !== 1) {
        $errors['middle_initial'] = 'Use one character for your middle initial.';
    }
    if ($v['suffix'] !== '' && !in_array($v['suffix'], ['Jr.', 'Sr.', 'III'], true)) {
        $errors['suffix'] = 'Choose a listed suffix.';
    }
    $birthDate = DateTime::createFromFormat('!Y-m-d', $v['birth_date']);
    if (!$birthDate || $birthDate->format('Y-m-d') !== $v['birth_date'] || $v['birth_date'] > date('Y-m-d')) {
        $errors['birth_date'] = 'Enter a valid birthdate that is not in the future.';
    }
    if (!in_array($v['sex'], ['male', 'female'], true)) {
        $errors['sex'] = 'Choose Male or Female.';
    }
    if (!norm_mobile($v['mobile'])) {
        $errors['mobile'] = 'Enter a valid Philippine mobile number.';
    }
    if ($v['email'] !== '' && (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 150)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    $barangayId = filter_var($v['barangay_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$barangayId || ($checkDatabase && !val('SELECT COUNT(*) FROM barangays WHERE id = ? AND active = 1', [$barangayId]))) {
        $errors['barangay_id'] = 'Choose an available barangay.';
    }
    if (!in_array($v['living_situation'], ['owner', 'renter', 'staying_with_other_household', 'boarder', 'temporary', 'other'], true)) {
        $errors['living_situation'] = 'Choose your living situation.';
    }

    if (in_array($v['living_situation'], ['owner', 'renter'], true)) {
        if (!in_array($v['families_count'], ['1', '2', '3+'], true)) {
            $errors['families_count'] = 'Choose how many families live in this house.';
        } elseif ($v['families_count'] === '1') {
            if ($v['family_label'] !== '' && $v['family_label'] !== 'Main family') {
                $errors['family_label'] = 'A one-family household can only be the main family.';
            }
        } elseif (!in_array($v['family_label'], ['Main family', 'Second family', 'Other'], true)) {
            $errors['family_label'] = 'Choose which family you are.';
        }
    }

    if ($v['living_situation'] === 'staying_with_other_household') {
        if (!in_array($v['relation_to_head'], ['Relative', 'Friend', 'Employer', 'Not related'], true)) {
            $errors['relation_to_head'] = 'Choose how you are related to the household.';
        }
        if (!in_array($v['own_family_with_you'], ['yes', 'no'], true)) {
            $errors['own_family_with_you'] = 'Choose whether your own family is staying with you.';
        } elseif ($v['own_family_with_you'] === 'yes') {
            $count = filter_var($v['own_family_count'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
            if (!$count) {
                $errors['own_family_count'] = 'Choose how many of you are staying (1 to 10).';
            }
        } elseif ($v['own_family_count'] !== '') {
            $errors['own_family_count'] = 'Clear the family count when your family is not staying with you.';
        }
    }

    if ($v['living_situation'] === 'temporary' && !in_array($v['stay_duration'], ['under_1_month', 'one_to_six_months', 'more_than_six_months'], true)) {
        $errors['stay_duration'] = 'Choose how long you will stay.';
    }
    if ($v['living_situation'] === 'other' && trim($v['other_living']) === '') {
        $errors['other_living'] = 'Briefly describe your living situation.';
    }
    if (mb_strlen($v['household_code']) > 24) {
        $errors['household_code'] = 'Household codes can be up to 24 characters.';
    }
    if ($message = password_problem($v['password'])) {
        $errors['password'] = $message;
    }
    if ($v['password'] !== $v['password2']) {
        $errors['password2'] = 'Passwords do not match.';
    }
    if ($v['consent'] !== '1') {
        $errors['consent'] = 'Accept the privacy notice to continue.';
    }
    return $errors;
}

function create_registered_resident(array $v): array
{
    $errors = resident_registration_errors($v);
    if ($errors) {
        throw new RegistrationInputException($errors);
    }

    $mobile = norm_mobile($v['mobile']);
    $email = $v['email'] !== '' ? $v['email'] : null;
    $barangayId = (int) $v['barangay_id'];
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $existing = row('SELECT id, mobile_verified_at FROM users WHERE mobile = ? FOR UPDATE', [$mobile]);
        if ($existing && $existing['mobile_verified_at']) {
            throw new RegistrationInputException(['mobile' => 'This mobile number is already registered.']);
        }
        if ($email) {
            $emailOwner = row('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
            if ($emailOwner && (!$existing || (int) $emailOwner['id'] !== (int) $existing['id'])) {
                throw new RegistrationInputException(['email' => 'This email address is already in use.']);
            }
        }

        $barangay = row('SELECT id, name FROM barangays WHERE id = ? AND active = 1', [$barangayId]);
        if (!$barangay) {
            throw new RegistrationInputException(['barangay_id' => 'Choose an available barangay.']);
        }

        $passwordHash = password_hash($v['password'], PASSWORD_DEFAULT);
        $middleInitial = $v['middle_initial'] !== '' ? mb_strtoupper($v['middle_initial']) : null;
        if ($existing) {
            q('DELETE FROM residents WHERE user_id = ?', [$existing['id']]);
            q('DELETE FROM patients WHERE user_id = ?', [$existing['id']]);
            q('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?, email = ?, password_hash = ?, is_active = 0, mobile_verified_at = NULL, failed_attempts = 0, locked_until = NULL WHERE id = ?',
                [$v['first_name'], $middleInitial, $v['last_name'], $v['suffix'] ?: null, $email, $passwordHash, $existing['id']]);
            $userId = (int) $existing['id'];
        } else {
            q('INSERT INTO users (role_id, first_name, middle_name, last_name, suffix, mobile, email, password_hash, is_active) VALUES ((SELECT id FROM roles WHERE code = "resident"), ?, ?, ?, ?, ?, ?, ?, 0)',
                [$v['first_name'], $middleInitial, $v['last_name'], $v['suffix'] ?: null, $mobile, $email, $passwordHash]);
            $userId = (int) $pdo->lastInsertId();
        }

        $household = null;
        if ($v['household_code'] !== '') {
            $household = row('SELECT id, household_code, families_count FROM households WHERE household_code = ? AND barangay_id = ? FOR UPDATE',
                [$v['household_code'], $barangayId]);
        }
        $familyCount = in_array($v['living_situation'], ['owner', 'renter'], true)
            ? ($v['families_count'] === '3+' ? 3 : (int) $v['families_count'])
            : null;
        if (!$household) {
            do {
                $householdCode = 'HH-' . strtoupper(bin2hex(random_bytes(3)));
            } while (val('SELECT COUNT(*) FROM households WHERE household_code = ?', [$householdCode]));
            q('INSERT INTO households (household_code, barangay_id, purok_sitio, address_note, families_count) VALUES (?, ?, ?, ?, ?)',
                [$householdCode, $barangayId, $v['purok'] ?: null, $v['street_landmark'] ?: null, $familyCount ?: 1]);
            $householdId = (int) $pdo->lastInsertId();
        } else {
            $householdId = (int) $household['id'];
            $householdCode = $household['household_code'];
            if ($familyCount !== null) {
                q('UPDATE households SET families_count = GREATEST(families_count, ?) WHERE id = ?', [$familyCount, $householdId]);
            }
        }

        $familyLabel = 'Family of ' . $v['last_name'];
        if (in_array($v['living_situation'], ['owner', 'renter'], true)) {
            $familyLabel = $v['families_count'] === '1' ? 'Main family' : $v['family_label'];
        }
        $family = row('SELECT id FROM family_units WHERE household_id = ? AND label = ? LIMIT 1', [$householdId, $familyLabel]);
        if (!$family) {
            q('INSERT INTO family_units (household_id, label) VALUES (?, ?)', [$householdId, $familyLabel]);
            $familyId = (int) $pdo->lastInsertId();
        } else {
            $familyId = (int) $family['id'];
        }

        $relation = $v['living_situation'] === 'staying_with_other_household' ? $v['relation_to_head'] : null;
        $withOwnFamily = $v['living_situation'] === 'staying_with_other_household' ? $v['own_family_with_you'] : null;
        $ownFamilyCount = $withOwnFamily === 'yes' ? (int) $v['own_family_count'] : null;
        $stayDuration = $v['living_situation'] === 'temporary' ? $v['stay_duration'] : null;
        $headName = $v['living_situation'] === 'staying_with_other_household' && $v['head_name'] !== '' ? $v['head_name'] : null;
        $placeManager = $v['living_situation'] === 'boarder' && $v['place_manager'] !== '' ? $v['place_manager'] : null;
        $otherLiving = $v['living_situation'] === 'other' ? $v['other_living'] : null;
        $householdRole = match ($v['living_situation']) {
            'owner', 'renter' => 'head',
            'staying_with_other_household' => $relation === 'Relative' ? 'relative' : 'non_relative',
            'boarder' => 'boarder',
            default => 'other',
        };

        q('INSERT INTO patients (user_id, first_name, middle_name, last_name, suffix, birth_date, sex, mobile, email, address, purok, barangay, household_id, family_unit_id, household_role, living_situation, relation_to_head, stay_duration, household_head_name, own_family_with_you, own_family_count, place_manager, other_living, qr_token, consent_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$userId, $v['first_name'], $middleInitial, $v['last_name'], $v['suffix'] ?: null, $v['birth_date'], $v['sex'], $mobile, $email, $v['street_landmark'], $v['purok'] ?: null, $barangay['name'], $householdId, $familyId, $householdRole, $v['living_situation'], $relation, $stayDuration, $headName, $withOwnFamily, $ownFamilyCount, $placeManager, $otherLiving, bin2hex(random_bytes(32))]);
        $patientId = (int) $pdo->lastInsertId();
        q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($patientId), $patientId]);
        if (in_array($v['living_situation'], ['owner', 'renter'], true)) {
            q('UPDATE households SET head_resident_id = COALESCE(head_resident_id, ?) WHERE id = ?', [$patientId, $householdId]);
        }

        q('INSERT INTO residents (patient_id, user_id, household_id, family_unit_id, first_name, middle_initial, last_name, suffix, mobile, email, barangay_id, purok_sitio, street_landmark, household_code, living_situation, household_role, relation_to_head, stay_duration, families_count, family_label, household_head_name, own_family_with_you, own_family_count, place_manager, other_living)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$patientId, $userId, $householdId, $familyId, $v['first_name'], $middleInitial, $v['last_name'], $v['suffix'] ?: null, $mobile, $email, $barangayId, $v['purok'] ?: null, $v['street_landmark'] ?: null, $householdCode, $v['living_situation'], $householdRole, $relation, $stayDuration, $familyCount, $familyLabel, $headName, $withOwnFamily, $ownFamilyCount, $placeManager, $otherLiving]);
        $residentId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    audit('register', 'user', $userId, 'Resident registration and consent recorded', $userId);
    return [
        'user_id' => $userId,
        'patient_id' => $patientId,
        'resident_id' => $residentId,
        'mobile' => $mobile,
    ];
}
