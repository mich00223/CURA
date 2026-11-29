<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) { redirect('dashboard.php'); }

$fieldErrors = [];
$formError = '';
$v = array_merge([
    'first_name'=>'','last_name'=>'','middle_initial'=>'','suffix'=>'','birth_date'=>'','sex'=>'',
    'mobile'=>'','email'=>'','barangay_id'=>'','purok'=>'','street_landmark'=>'',
    'living_situation'=>'','families_count'=>'','family_label'=>'','head_name'=>'',
    'relation_to_head'=>'','own_family_with_you'=>'','own_family_count'=>'','place_manager'=>'',
    'stay_duration'=>'','household_code'=>'','other_living'=>'','password'=>'','password2'=>''
], $_POST);
$step = max(1, min(3, (int) ($_POST['step'] ?? 1)));
if (is_post() && isset($_POST['step_back'])) {
    $step = (int) $_POST['step_back'];
    if ($step === 1) {
        $v = array_merge($v, $_SESSION['register_step1'] ?? []);
    } elseif ($step === 2) {
        $v = array_merge($v, $_SESSION['register_step1'] ?? [], $_SESSION['register_step2'] ?? []);
    }
}

function validate_step_one(array &$v, array &$errors): bool
{
    if (!preg_match('/^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ .\'-]*$/u', trim($v['first_name']))) $errors['first_name'] = 'Enter your first name.';
    if (!preg_match('/^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ .\'-]*$/u', trim($v['last_name']))) $errors['last_name'] = 'Enter your surname.';
    if ($v['middle_initial'] !== '' && mb_strlen($v['middle_initial']) !== 1) $errors['middle_initial'] = 'Use one character.';
    $d = DateTime::createFromFormat('Y-m-d', $v['birth_date']);
    if (!$d || $d->format('Y-m-d') !== $v['birth_date'] || $v['birth_date'] > date('Y-m-d')) $errors['birth_date'] = 'Enter a valid birthdate that is not in the future.';
    if (!in_array($v['sex'], ['male','female'], true)) $errors['sex'] = 'Choose Male or Female.';
    if (!norm_mobile($v['mobile'])) $errors['mobile'] = 'Enter a valid Philippine mobile number.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    return !$errors;
}

function validate_step_two(array &$v, array &$errors): bool
{
    if (!(int) $v['barangay_id']) $errors['barangay_id'] = 'Choose your barangay.';
    if (!in_array($v['living_situation'], ['owner','renter','staying_with_other_household','boarder','temporary','other'], true)) $errors['living_situation'] = 'Choose your living situation.';
    if ($v['living_situation'] === 'other' && trim($v['other_living']) === '') $errors['other_living'] = 'Briefly describe your living situation.';
    if (in_array($v['living_situation'], ['owner','renter'], true)) {
        if (!in_array($v['families_count'], ['1','2','3+'], true)) $errors['families_count'] = 'Choose how many families live in this house.';
        if ($v['families_count'] !== '1' && !in_array($v['family_label'], ['Main family','Second family','Other'], true)) $errors['family_label'] = 'Choose which family you are.';
    }
    if ($v['living_situation'] === 'staying_with_other_household' && $v['own_family_with_you'] === 'yes' && ((int) $v['own_family_count'] < 1)) $errors['own_family_count'] = 'Enter how many of you are staying.';
    if ($v['living_situation'] === 'boarder' && trim($v['place_manager']) === '') $errors['place_manager'] = 'Enter the owner or manager, if known.';
    if ($v['living_situation'] === 'temporary' && $v['stay_duration'] === '') $errors['stay_duration'] = 'Choose how long you will stay.';
    return !$errors;
}

if (is_post() && !isset($_POST['step_back'])) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    if (rate_limited('register:' . $ip, 10, 3600)) {
        $formError = 'Too many registration attempts from this device. Please try again later.';
    } elseif ($step === 1) {
        validate_step_one($v, $fieldErrors);
        if (!$fieldErrors) $_SESSION['register_step1'] = $v;
    } elseif ($step === 2) {
        validate_step_two($v, $fieldErrors);
        if (!$fieldErrors) $_SESSION['register_step2'] = $v;
    } elseif ($step === 3) {
        $step1 = $_SESSION['register_step1'] ?? [];
        $step2 = $_SESSION['register_step2'] ?? [];
        if (!$step1) { $fieldErrors['step'] = 'Please complete Step 1 again.'; }
        elseif (!$step2) { $fieldErrors['step'] = 'Please complete Step 2 again.'; }
        else {
            validate_step_one($step1, $fieldErrors);
            validate_step_two($step2, $fieldErrors);
            $pw = (string) ($_POST['password'] ?? '');
            if ($m = password_problem($pw)) $fieldErrors['password'] = $m;
            if ($pw !== (string) ($_POST['password2'] ?? '')) $fieldErrors['password2'] = 'Passwords do not match.';
            if (empty($_POST['consent'])) $fieldErrors['consent'] = 'Accept the privacy notice to continue.';
            if (!$fieldErrors) {
                $mobile = norm_mobile($step1['mobile']);
                $email = strtolower($step1['email']);
                $existing = row('SELECT id, mobile_verified_at FROM users WHERE mobile = ?', [$mobile]);
                if ($existing && $existing['mobile_verified_at']) $fieldErrors['mobile'] = 'This mobile number is already registered.';
                if ($email && val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) $fieldErrors['email'] = 'This email address is already in use.';
            }
            if (!$fieldErrors) {
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    if ($existing) {
                        q('DELETE FROM patients WHERE user_id = ?', [$existing['id']]);
                        q('DELETE FROM users WHERE id = ? AND mobile_verified_at IS NULL', [$existing['id']]);
                    }
                    q('INSERT INTO users (role_id, first_name, middle_name, last_name, suffix, mobile, email, password_hash, is_active) VALUES ((SELECT id FROM roles WHERE code = "resident"), ?, ?, ?, ?, ?, ?, ?, 0)',
                        [$step1['first_name'], strtoupper($step1['middle_initial']), $step1['last_name'], $step1['suffix'] ?: null, $mobile, $email ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
                    $uid = (int) $pdo->lastInsertId();

                    $barangayId = (int) $step2['barangay_id'];
                    $barangay = row('SELECT id, name FROM barangays WHERE id = ? AND active = 1', [$barangayId]);
                    if (!$barangay) throw new RuntimeException('Invalid barangay');
                    $householdCode = strtoupper(trim($step2['household_code']));
                    $household = null;
                    if ($householdCode !== '') $household = row('SELECT * FROM households WHERE household_code = ?', [$householdCode]);

                    if (!$household) {
                        do { $code = 'HH-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)); }
                        while (val('SELECT COUNT(*) FROM households WHERE household_code = ?', [$code]));
                        q('INSERT INTO households (household_code, barangay_id, purok_sitio, address_note, families_count) VALUES (?, ?, ?, ?, ?)',
                            [$code, $barangayId, $step2['purok'] ?: null, $step2['street_landmark'] ?: null, $step2['families_count'] === '3+' ? 3 : (int) ($step2['families_count'] ?: 1)]);
                        $householdId = (int) $pdo->lastInsertId();
                    } else {
                        $householdId = (int) $household['id'];
                    }

                    $familyLabel = $step2['family_label'] ?: 'Main family';
                    $family = row('SELECT id FROM family_units WHERE household_id = ? AND label = ?', [$householdId, $familyLabel]);
                    if (!$family) {
                        q('INSERT INTO family_units (household_id, label) VALUES (?, ?)', [$householdId, $familyLabel]);
                        $familyId = (int) $pdo->lastInsertId();
                    } else { $familyId = (int) $family['id']; }

                    q('INSERT INTO patients (user_id, first_name, middle_name, last_name, suffix, birth_date, sex, mobile, email, address, purok, barangay, household_id, family_unit_id, household_role, living_situation, relation_to_head, stay_duration, household_head_name, own_family_with_you, own_family_count, place_manager, other_living, qr_token, consent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                        [$uid,$step1['first_name'],strtoupper($step1['middle_initial']) ?: null,$step1['last_name'],$step1['suffix'] ?: null,$step1['birth_date'],$step1['sex'],$mobile,$email ?: null,$step2['street_landmark'] ?: '',$step2['purok'] ?: null,$barangay['name'],$householdId,$familyId,'head',$step2['living_situation'],$step2['relation_to_head'] ?: null,$step2['stay_duration'] ?: null,$step2['head_name'] ?: null,$step2['own_family_with_you'] ?: null,(int)($step2['own_family_count'] ?: 0) ?: null,$step2['place_manager'] ?: null,$step2['other_living'] ?: null,bin2hex(random_bytes(32))]);
                    $pid = (int) $pdo->lastInsertId();
                    q('UPDATE patients SET patient_code = ? WHERE id = ?', [new_patient_code($pid), $pid]);
                    if ($step2['living_situation'] === 'owner' || $step2['living_situation'] === 'renter') {
                        q('UPDATE households SET head_resident_id = COALESCE(head_resident_id, ?) WHERE id = ?', [$pid,$householdId]);
                    }
                    $pdo->commit();
                    audit('register', 'user', $uid, 'Resident 3-step registration and consent recorded', $uid);
                    unset($_SESSION['register_step1'], $_SESSION['register_step2']);
                    $_SESSION['otp_mobile'] = $mobile;
                    $r = otp_issue($mobile, 'register');
                    flash($r['ok'] ? 'success' : 'error', $r['msg']);
                    redirect('verify.php');
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('register: ' . $ex->getMessage());
                    $formError = 'Registration could not be completed. Please try again.';
                }
            }
        }
    }
}

if (!isset($_POST['step_back']) && is_post() && !$fieldErrors && $formError === '' && $step === 1) $step = 2;
elseif (!isset($_POST['step_back']) && is_post() && !$fieldErrors && $formError === '' && $step === 2) $step = 3;

$barangays = rows('SELECT id, name FROM barangays WHERE active = 1 ORDER BY name');
public_start('Create account', true);
?>
<div class="auth-card auth-card-wide register-wizard">
  <div class="wizard-progress" aria-label="Registration progress">
    <span class="<?= $step >= 1 ? 'active' : '' ?>">1 <b>About you</b></span>
    <i><b style="width:<?= (($step - 1) / 2) * 100 ?>%"></b></i>
    <span class="<?= $step >= 2 ? 'active' : '' ?>">2 <b>Where you live</b></span>
    <i><b style="width:<?= $step === 3 ? '100%' : '0%' ?>"></b></i>
    <span class="<?= $step >= 3 ? 'active' : '' ?>">3 <b>Secure account</b></span>
  </div>
  <h2>Create your resident <em>account</em></h2>
  <?php if ($formError): ?><div class="alert a-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
  <form method="post" autocomplete="on" data-registration-wizard>
    <?= csrf_field() ?><input type="hidden" name="step" value="<?= $step ?>">
    <?php if ($step === 1): ?>
      <section class="wizard-step" data-step="1">
        <div class="fg">
          <?= input_field('First name','first_name',$v['first_name'],'text','required maxlength="80" autocomplete="given-name" autofocus',false,$fieldErrors['first_name'] ?? '') ?>
          <?= input_field('Surname','last_name',$v['last_name'],'text','required maxlength="80" autocomplete="family-name"',false,$fieldErrors['last_name'] ?? '') ?>
          <?= input_field('Middle initial','middle_initial',$v['middle_initial'],'text','maxlength="1" inputmode="text"',false,$fieldErrors['middle_initial'] ?? '') ?>
          <?= select_field('Suffix','suffix',[''=>'Optional','Jr.'=>'Jr.','Sr.'=>'Sr.','II'=>'II','III'=>'III','IV'=>'IV','V'=>'V'],$v['suffix'] ?? '') ?>
          <?= input_field('Birthdate','birth_date',$v['birth_date'],'date','required max="'.date('Y-m-d').'" autocomplete="bday"',false,$fieldErrors['birth_date'] ?? '') ?>
          <?= select_field('Sex','sex',[''=>'Choose','male'=>'Male','female'=>'Female'],$v['sex'],'data-segmented="sex" required',false,$fieldErrors['sex'] ?? '') ?>
          <?= input_field('Mobile number','mobile',$v['mobile'],'tel','required autocomplete="tel-national" inputmode="tel" data-phone-prefix="+63"',false,$fieldErrors['mobile'] ?? '') ?>
          <?= input_field('Email','email',$v['email'],'email','maxlength="150" autocomplete="email"',false,$fieldErrors['email'] ?? '') ?>
        </div>
        <button class="btn lg wizard-next" type="submit">Next: Where you live</button>
      </section>
    <?php elseif ($step === 2): ?>
      <section class="wizard-step" data-step="2">
        <div class="fg">
          <?php $barangayOptions=[''=>'Search and choose a barangay']; foreach($barangays as $b)$barangayOptions[(string)$b['id']]=$b['name']; ?>
          <?= select_field('Barangay','barangay_id',$barangayOptions,(string)($v['barangay_id'] ?? ''),'required',false,$fieldErrors['barangay_id'] ?? '') ?>
          <?= input_field('Purok / Sitio','purok',$v['purok'],'text','maxlength="80" placeholder="Optional"',false,$fieldErrors['purok'] ?? '') ?>
          <?= input_field('Street / landmark','street_landmark',$v['street_landmark'],'text','maxlength="255" placeholder="Optional"',false,$fieldErrors['street_landmark'] ?? '') ?>
        </div>
        <p class="field-note">Living situation <span>Required</span></p>
        <div class="living-chips" role="radiogroup" aria-label="Living situation">
          <?php
          $situations=[
            'owner'=>['own-house','I live with my own family in our own house','Owner'],
            'renter'=>['key','We rent this house','Renter'],
            'staying_with_other_household'=>['users','I am staying with another family or relatives','Living with another household'],
            'boarder'=>['building','I am a boarder / bedspacer / staff quarters','Boarder'],
            'temporary'=>['clock','Temporary stay','Less than 6 months'],
            'other'=>['more','Other','Describe briefly']
          ];
          foreach($situations as $key=>$info): ?>
            <label class="living-chip"><input type="radio" name="living_situation" value="<?= $key ?>" <?= $v['living_situation'] === $key ? 'checked' : '' ?> required><span class="living-icon"><?= icon($info[0],18) ?></span><b><?= e($info[2]) ?></b><small><?= e($info[1]) ?></small></label>
          <?php endforeach; ?>
        </div>
        <div class="smart-followups">
          <div data-follow="owner renter" <?= !in_array($v['living_situation'],['owner','renter'],true)?'hidden':'' ?>><select name="families_count" class="follow-select"><option value="">How many families live in this house?</option><option value="1"<?= $v['families_count']==='1'?' selected':''?>>1 family</option><option value="2"<?= $v['families_count']==='2'?' selected':''?>>2 families</option><option value="3+"<?= $v['families_count']==='3+'?' selected':''?>>3 or more families</option></select><select name="family_label" class="follow-select"><option value="">Which family are you?</option><?php foreach(['Main family','Second family','Other'] as $label): ?><option<?= $v['family_label']===$label?' selected':''?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div data-follow="staying_with_other_household" <?= $v['living_situation']!=='staying_with_other_household'?'hidden':'' ?>><?= input_field('Household head name','head_name',$v['head_name'],'text','maxlength="120"') ?><?= select_field('Relation','relation_to_head',[''=>'Choose relation','Relative'=>'Relative','Friend'=>'Friend','Employer'=>'Employer','Not related'=>'Not related'],$v['relation_to_head']) ?><?= select_field('Is your own family with you?','own_family_with_you',[''=>'Choose','yes'=>'Yes','no'=>'No'],$v['own_family_with_you']) ?><div data-own-family <?= $v['own_family_with_you']!== 'yes'?'hidden':'' ?>><?= input_field('How many of you are staying?','own_family_count',$v['own_family_count'],'number','min="1" max="50"') ?></div></div>
          <div data-follow="boarder" <?= $v['living_situation']!== 'boarder'?'hidden':'' ?>><?= input_field('Who owns or manages the place?','place_manager',$v['place_manager'],'text','maxlength="120"') ?></div>
          <div data-follow="temporary" <?= $v['living_situation']!== 'temporary'?'hidden':'' ?>><?= select_field('How long will you stay?','stay_duration',[''=>'Choose','Under 1 month'=>'Under 1 month','1 to 6 months'=>'1 to 6 months'],$v['stay_duration']) ?></div>
          <div data-follow="other" <?= $v['living_situation']!== 'other'?'hidden':'' ?>><?= input_field('Describe briefly','other_living',$v['other_living'],'text','maxlength="120"',false,$fieldErrors['other_living'] ?? '') ?></div>
        </div>
        <?= input_field('Household Code','household_code',$v['household_code'],'text','maxlength="24" placeholder="Optional — from your QR Health Card"') ?>
        <p class="field-note"><button class="btn sec sm" type="submit" name="step_back" value="1">Back</button><button class="btn lg wizard-next" type="submit">Next: Secure account</button></p>
      </section>
    <?php else: ?>
      <section class="wizard-step" data-step="3">
        <div class="fg">
          <?= input_field('Password','password','','password','required minlength="8" autocomplete="new-password"',false,$fieldErrors['password'] ?? '') ?>
          <?= input_field('Confirm password','password2','','password','required minlength="8" autocomplete="new-password"',false,$fieldErrors['password2'] ?? '') ?>
        </div>
        <label class="check mt"><input type="checkbox" name="consent" value="1" required <?= !empty($_POST['consent'])?'checked':'' ?>> <span>We only collect what we need to serve you. Your information stays private, under the Data Privacy Act (RA 10173).</span></label>
        <?php if(!empty($fieldErrors['consent'])):?><small class="field-error"><?= e($fieldErrors['consent']) ?></small><?php endif; ?>
        <p class="field-note"><button class="btn sec sm" type="submit" name="step_back" value="2">Back</button><button class="btn lg wizard-next" type="submit">Create account</button></p>
      </section>
    <?php endif; ?>
  </form>
</div>
<div class="authlinks"><span>Already registered? <a href="<?= url('login.php') ?>">Log in</a></span></div>
<?php public_end();
