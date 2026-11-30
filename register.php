<?php
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/registration.php';
if (user()) {
    redirect('dashboard.php');
}

$errors = [];
$formError = '';
$v = resident_registration_values($_POST);
if (is_post()) {
    if (rate_limited('register:' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 10, 3600)) {
        $formError = 'Too many registration attempts from this device. Please try again later.';
    } else {
        $errors = resident_registration_errors($v);
        if (!$errors) {
            try {
                $resident = create_registered_resident($v);
                $_SESSION['otp_mobile'] = $resident['mobile'];
                $otp = otp_issue($resident['mobile'], 'register');
                flash($otp['ok'] ? 'success' : 'error', $otp['msg']);
                redirect('verify.php');
            } catch (RegistrationInputException $ex) {
                $errors = $ex->fieldErrors();
            } catch (PDOException $ex) {
                error_log('register: ' . $ex->getMessage());
                $formError = 'We could not save your registration. Please try again.';
            }
        }
    }
}

$barangays = rows('SELECT id, name FROM barangays WHERE active = 1 ORDER BY name');
$situations = [
    'owner' => ['house', 'Own house', 'We live in our own house'],
    'renter' => ['key', 'Renter', 'We rent'],
    'staying_with_other_household' => ['users', 'Staying with family', 'I am staying with another family or relatives'],
    'boarder' => ['building', 'Boarder', 'Boarder or bedspacer'],
    'temporary' => ['clock', 'Temporary', 'Temporary stay'],
    'other' => ['more', 'Other', 'Other living situation'],
];
$livingSituation = $v['living_situation'];
public_start('Create account', false);
?>
<div class="register-page">
  <section class="register-card" aria-labelledby="register-title">
    <h1 id="register-title">Create your account</h1>
    <p class="register-sub">Your information stays private and helps your health center serve you.</p>
    <?php if ($formError !== ''): ?><div class="alert a-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
    <form method="post" autocomplete="on" id="registerForm">
      <?= csrf_field() ?>
      <section class="register-section" aria-labelledby="about-heading">
        <h2 id="about-heading">About you</h2>
        <div class="register-grid">
          <?= input_field('First name', 'first_name', $v['first_name'], 'text', 'required maxlength="80" autocomplete="given-name" autofocus', false, $errors['first_name'] ?? '') ?>
          <?= input_field('Surname', 'last_name', $v['last_name'], 'text', 'required maxlength="80" autocomplete="family-name"', false, $errors['last_name'] ?? '') ?>
          <?= input_field('Middle initial', 'middle_initial', $v['middle_initial'], 'text', 'maxlength="1" autocomplete="additional-name" data-optional', false, $errors['middle_initial'] ?? '') ?>
          <?= select_field('Suffix', 'suffix', ['' => 'Optional', 'Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'III' => 'III'], $v['suffix'], '', false, $errors['suffix'] ?? '') ?>
          <?= input_field('Birthdate', 'birth_date', $v['birth_date'], 'date', 'required max="' . date('Y-m-d') . '" autocomplete="bday"', false, $errors['birth_date'] ?? '') ?>
          <?= select_field('Sex', 'sex', ['' => 'Choose', 'male' => 'Male', 'female' => 'Female'], $v['sex'], 'data-segmented="sex" required', false, $errors['sex'] ?? '') ?>
          <div class="reg-span-2"><?= input_field('Mobile number', 'mobile', $v['mobile'], 'tel', 'required autocomplete="tel-national" inputmode="tel" data-phone-prefix="+63"', false, $errors['mobile'] ?? '') ?></div>
          <?= input_field('Email', 'email', $v['email'], 'email', 'maxlength="150" autocomplete="email" data-optional', false, $errors['email'] ?? '') ?>
        </div>
      </section>

      <section class="register-section" aria-labelledby="address-heading">
        <h2 id="address-heading">Where you live</h2>
        <div class="register-grid">
          <?php
          $barangayOptions = ['' => 'Search and choose a barangay'];
          foreach ($barangays as $barangay) {
              $barangayOptions[(string) $barangay['id']] = $barangay['name'];
          }
          ?>
          <div class="reg-span-2"><?= select_field('Barangay', 'barangay_id', $barangayOptions, $v['barangay_id'], 'required', false, $errors['barangay_id'] ?? '') ?></div>
          <?= input_field('Purok / Sitio', 'purok', $v['purok'], 'text', 'maxlength="80" data-optional', false, $errors['purok'] ?? '') ?>
          <div class="reg-span-3"><?= input_field('Street / landmark', 'street_landmark', $v['street_landmark'], 'text', 'maxlength="255" data-optional', false, $errors['street_landmark'] ?? '') ?></div>
        </div>

        <fieldset class="living-fieldset">
          <legend class="register-section-title">Living situation</legend>
          <div class="living-chips">
            <?php foreach ($situations as $value => [$symbol, $title, $description]): ?>
              <label class="living-chip<?= $livingSituation === $value ? ' is-selected' : '' ?>">
                <input type="radio" name="living_situation" value="<?= e($value) ?>" required aria-describedby="living-situation-error"<?= $livingSituation === $value ? ' checked' : '' ?>>
                <span class="living-icon"><?= icon($symbol, 18) ?></span>
                <span class="living-copy"><b><?= e($title) ?></b><small><?= e($description) ?></small></span>
                <span class="chip-check" aria-hidden="true"><?= icon('check', 16) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <small class="field-error" id="living-situation-error" role="alert" aria-live="polite"<?= empty($errors['living_situation']) ? ' hidden' : '' ?>><?= !empty($errors['living_situation']) ? icon('alert-circle', 15) . '<span>' . e($errors['living_situation']) . '</span>' : '' ?></small>
        </fieldset>

        <div class="smart-followups" aria-live="polite">
          <div class="followup-panel" data-follow="owner renter"<?= !in_array($livingSituation, ['owner', 'renter'], true) ? ' hidden' : '' ?>>
            <div class="followup-inner">
              <fieldset class="choice-field" data-required-group="families_count">
                <legend>How many families live in this house?</legend>
                <div class="segmented-choices">
                  <?php foreach (['1' => '1', '2' => '2', '3+' => '3 or more'] as $value => $label): ?>
                    <label class="choice-chip"><input type="radio" name="families_count" value="<?= e($value) ?>"<?= $v['families_count'] === $value ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
                  <?php endforeach; ?>
                </div>
                <small class="field-error" data-error-for="families_count" role="alert" aria-live="polite"<?= empty($errors['families_count']) ? ' hidden' : '' ?>><?= !empty($errors['families_count']) ? icon('alert-circle', 15) . '<span>' . e($errors['families_count']) . '</span>' : '' ?></small>
              </fieldset>
              <fieldset class="choice-field" data-family-label<?= !in_array($v['families_count'], ['2', '3+'], true) ? ' hidden' : '' ?>>
                <legend>Which family are you?</legend>
                <div class="segmented-choices">
                  <?php foreach (['Main family', 'Second family', 'Other'] as $label): ?>
                    <label class="choice-chip"><input type="radio" name="family_label" value="<?= e($label) ?>"<?= $v['family_label'] === $label ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
                  <?php endforeach; ?>
                </div>
                <small class="field-error" data-error-for="family_label" role="alert" aria-live="polite"<?= empty($errors['family_label']) ? ' hidden' : '' ?>><?= !empty($errors['family_label']) ? icon('alert-circle', 15) . '<span>' . e($errors['family_label']) . '</span>' : '' ?></small>
              </fieldset>
            </div>
          </div>

          <div class="followup-panel" data-follow="staying_with_other_household"<?= $livingSituation !== 'staying_with_other_household' ? ' hidden' : '' ?>>
            <div class="followup-inner">
              <?= input_field('Whose household are you staying in?', 'head_name', $v['head_name'], 'text', 'maxlength="120" data-optional') ?>
              <?= select_field('How are you related?', 'relation_to_head', ['' => 'Choose', 'Relative' => 'Relative', 'Friend' => 'Friend', 'Employer' => 'Employer', 'Not related' => 'Not related'], $v['relation_to_head'], 'required', false, $errors['relation_to_head'] ?? '') ?>
              <fieldset class="choice-field" data-required-group="own_family_with_you">
                <legend>Is your own family with you?</legend>
                <div class="segmented-choices">
                  <?php foreach (['yes' => 'Yes', 'no' => 'No'] as $value => $label): ?>
                    <label class="choice-chip"><input type="radio" name="own_family_with_you" value="<?= e($value) ?>"<?= $v['own_family_with_you'] === $value ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
                  <?php endforeach; ?>
                </div>
                <small class="field-error" data-error-for="own_family_with_you" role="alert" aria-live="polite"<?= empty($errors['own_family_with_you']) ? ' hidden' : '' ?>><?= !empty($errors['own_family_with_you']) ? icon('alert-circle', 15) . '<span>' . e($errors['own_family_with_you']) . '</span>' : '' ?></small>
              </fieldset>
              <div class="own-family-count" data-own-family<?= $v['own_family_with_you'] !== 'yes' ? ' hidden' : '' ?>>
                <div class="stepper-row">
                  <?= input_field('How many of you are staying?', 'own_family_count', $v['own_family_count'], 'number', 'min="1" max="10" step="1" inputmode="numeric"') ?>
                  <div class="stepper-buttons">
                    <button type="button" data-step="-1" aria-label="Decrease family count"><?= icon('minus', 16) ?></button>
                    <button type="button" data-step="1" aria-label="Increase family count"><?= icon('plus', 16) ?></button>
                  </div>
                </div>
                <small class="field-error" data-error-for="own_family_count" role="alert" aria-live="polite"<?= empty($errors['own_family_count']) ? ' hidden' : '' ?>><?= !empty($errors['own_family_count']) ? icon('alert-circle', 15) . '<span>' . e($errors['own_family_count']) . '</span>' : '' ?></small>
              </div>
            </div>
          </div>

          <div class="followup-panel" data-follow="boarder"<?= $livingSituation !== 'boarder' ? ' hidden' : '' ?>>
            <div class="followup-inner"><?= input_field('Who owns or manages the place?', 'place_manager', $v['place_manager'], 'text', 'maxlength="120" data-optional') ?></div>
          </div>

          <div class="followup-panel" data-follow="temporary"<?= $livingSituation !== 'temporary' ? ' hidden' : '' ?>>
            <div class="followup-inner">
              <fieldset class="choice-field" data-required-group="stay_duration">
                <legend>How long will you stay?</legend>
                <div class="segmented-choices">
                  <?php foreach (['under_1_month' => 'Under 1 month', 'one_to_six_months' => '1 to 6 months', 'more_than_six_months' => 'More than 6 months'] as $value => $label): ?>
                    <label class="choice-chip"><input type="radio" name="stay_duration" value="<?= e($value) ?>"<?= $v['stay_duration'] === $value ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
                  <?php endforeach; ?>
                </div>
                <small class="field-error" data-error-for="stay_duration" role="alert" aria-live="polite"<?= empty($errors['stay_duration']) ? ' hidden' : '' ?>><?= !empty($errors['stay_duration']) ? icon('alert-circle', 15) . '<span>' . e($errors['stay_duration']) . '</span>' : '' ?></small>
                <p class="stay-note" data-long-stay-note<?= $v['stay_duration'] !== 'more_than_six_months' ? ' hidden' : '' ?>>If you will stay longer than 6 months, you may register as a regular resident of this barangay.</p>
              </fieldset>
            </div>
          </div>

          <div class="followup-panel" data-follow="other"<?= $livingSituation !== 'other' ? ' hidden' : '' ?>>
            <div class="followup-inner"><?= input_field('Briefly describe your living situation', 'other_living', $v['other_living'], 'text', 'maxlength="120" required', false, $errors['other_living'] ?? '') ?></div>
          </div>
        </div>

        <details class="household-code">
          <summary>I have a household code</summary>
          <p>Enter a valid code to link to that household. If it does not match an active household, we will create one for you.</p>
          <?= input_field('Household code', 'household_code', $v['household_code'], 'text', 'maxlength="24" autocomplete="off" data-optional', false, $errors['household_code'] ?? '') ?>
        </details>
        <p class="register-help">Can’t find your barangay? Contact the health center.</p>
      </section>

      <section class="register-section" aria-labelledby="account-heading">
        <h2 id="account-heading">Your account</h2>
        <div class="register-grid">
          <?= input_field('Password', 'password', '', 'password', 'required minlength="8" autocomplete="new-password"', false, $errors['password'] ?? '') ?>
          <?= input_field('Confirm password', 'password2', '', 'password', 'required minlength="8" autocomplete="new-password"', false, $errors['password2'] ?? '') ?>
        </div>
      </section>

      <div class="register-actions">
        <div class="consent-wrap">
          <label class="check consent-check"><input type="checkbox" name="consent" value="1" required<?= $v['consent'] === '1' ? ' checked' : '' ?>><span>We only collect what we need to serve you. Your information stays private under the Data Privacy Act (RA 10173).</span></label>
          <?php if (!empty($errors['consent'])): ?><small class="field-error"><?= icon('alert-circle', 15) ?><span><?= e($errors['consent']) ?></span></small><?php endif; ?>
        </div>
        <button class="btn lg register-submit" type="submit" id="registerSubmit">Create account</button>
      </div>
    </form>
    <p class="register-login-link">Already have an account? <a href="<?= url('login.php') ?>">Sign in</a></p>
  </section>
</div>
<?php public_end();
