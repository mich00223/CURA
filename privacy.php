<?php
require __DIR__ . '/includes/bootstrap.php';
$center = setting('center_name', 'Barangay Health Center');
public_start('Privacy Notice', true);
?>
<h2>Privacy Notice</h2><p class="sub">Data Privacy Act of 2012 (Republic Act No. 10173)</p>
<p><b><?= e($center) ?></b> uses CURA to manage appointments and health records. This notice explains how your personal information is handled.</p>
<h3 class="fh">What we collect</h3>
<p>Only what is needed for barangay health services: your name, date of birth, sex, mobile number, optional email, address, emergency contact, and the health information recorded during your visits (vital signs, consultations, diagnoses, prescriptions, referrals and follow-ups). We do not ask for passwords to other accounts, government account credentials or unrelated sensitive data.</p>
<h3 class="fh">Why we collect it</h3>
<p>To register you, schedule your visits, provide care, dispense medicines, send appointment notices, and produce anonymous or aggregate reports for the health center.</p>
<h3 class="fh">Who can access it</h3>
<p>Residents can view only their own records. Staff can view only what their role needs: front-desk staff see demographic and appointment data; nurses and doctors see medical data of patients they serve; the Super Admin oversees the system. Access to medical records is logged.</p>
<h3 class="fh">SMS messages</h3>
<p>We send one-time codes and appointment notices by SMS. SMS messages never contain diagnoses, prescriptions or other medical details.</p>
<h3 class="fh">Security</h3>
<p>Passwords are stored as one-way hashes, one-time codes are stored only as protected hashes, sessions expire after inactivity, and important actions are written to an audit log.</p>
<h3 class="fh">Retention and your rights</h3>
<p>Records are kept as long as needed for your care and as required by law and the policies of the health center and local government unit. You may ask to access, correct, or object to the processing of your data, and to request deletion where the law allows, by contacting the health center<?= setting('center_phone') ? ' at ' . e(setting('center_phone')) : '' ?>.</p>
<h3 class="fh" id="terms">Terms of use</h3>
<p>Use CURA to request appointments, review your own records, and contact the health center. Keep your sign-in details private, provide accurate information, and do not use the portal to send emergency requests. Online appointment requests may need confirmation from clinic staff. For urgent care, call 911 or go to the nearest hospital.</p>
<div class="authlinks"><a href="<?= url('index.php') ?>">Back to home</a></div>
<?php public_end();
