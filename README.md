# CURA – Barangay Health Center Record and Appointment System

PHP + MySQL (XAMPP) web application. Residents register with a mobile OTP, book appointments, and view their records.
Staff (Super Admin, Doctor, Nurse/Midwife, Health Worker/Receptionist) run the queue, vitals, consultations,
prescriptions, dispensing, inventory and reports — all in one connected database.

> **Testing status:** the shared staff layout and Super Admin dashboard pass PHP/JavaScript syntax checks.
> The dashboard demo dataset was imported and rendered against a temporary MariaDB database.
> The complete application has not been browser-tested through an authenticated XAMPP session; follow section 9 (Testing) for the remaining workflow checks.
> Not included: file attachments upload, PDF generation (use *Print → Save as PDF*; CSV opens in Excel),
> in-app database *restore* (import the backup in phpMyAdmin).

---
## 1. Requirements
XAMPP with **PHP 8.2+**, Apache, MySQL/MariaDB. Extensions `pdo_mysql`, `mbstring` (default on); `curl` only for real SMS.

## 2. Install (step by step)
1. **Extract** `Cura_Full_System.zip`. You get a folder named `cura`.
2. **Copy** the `cura` folder into `C:\xampp\htdocs\` → you now have `C:\xampp\htdocs\cura\index.php`.
3. Open **XAMPP Control Panel** → click **Start** for **Apache** and **MySQL**.
4. Open **http://localhost/phpmyadmin** → *Import* tab → choose `C:\xampp\htdocs\cura\database\cura.sql` → **Import**.
   (The file creates the database `cura` and all tables. It does not delete existing data.)
   For an existing installation, also run `database\migrations\20261130_registration_residents.sql` once to add resident registration records and backfill existing linked residents.
   For a local dashboard preview, import `database\dashboard_demo.sql` into the same `cura` database after the schema. It adds 30 synthetic patients, 50 appointments, visit history, and 12 medicines (20 medicines total). **Never import this demo dataset into a production or real-patient database.**
5. In `C:\xampp\htdocs\cura\`, **copy `.env.example` and rename the copy to `.env`**
   (Windows tip: enable *View → File name extensions*; the name must be exactly `.env`).
6. Open `.env` in VS Code and set:
   - `SETUP_KEY=` any secret phrase of 8+ characters (you will type it once to create the Super Admin)
   - Keep `APP_ENV=local`, `SMS_DRIVER=test` for testing. Database defaults already match XAMPP (`root`, empty password).
7. Open **http://localhost/cura/check.php** – all checks should pass.
8. Open **http://localhost/cura/setup.php** → enter the setup key, your name, email and **your own password** → *Create Super Admin*. (This page locks itself afterwards. There is no default password.)
9. Open **http://localhost/cura/** (home page) → *Log in* with the email and password you just set.

## 3. Create accounts for each role
- **Super Admin → User Accounts**: create Doctor / Nurse / Receptionist accounts. A temporary password is shown **once**; the staff member must change it at first login.
- Quick testing: log in as Super Admin, open **http://localhost/cura/seed_demo.php** (works only when `APP_ENV=local`) to create a demo doctor, nurse, receptionist and resident with random passwords shown once.
- **Residents** register themselves at `/register.php` (cannot choose a staff role).

## 3a. Shared cinematic interface (Part 1)
- The shared indigo/violet glass design is in `assets\css\cinematic.css` and applies through the common layout to staff pages, sign-in, resident registration, OTP verification, and password reset.
- The public overview uses `assets\css\public-overview.css` and `assets\js\public-overview.js` for its responsive sections, service search/filter and detail dialogs, scroll effects, theme/language controls, and privacy notice. Services and weekly hours come from the database; Super Admins can manage public announcements and review contact messages under **Services & Schedules**.
- The public page adds `announcements` and `contact_requests` tables. For an existing installation, safely re-import `database\cura.sql` in phpMyAdmin to create these tables and seed the starter announcements; the schema uses additive `CREATE TABLE IF NOT EXISTS` statements.
- Chart.js and the Plus Jakarta Sans / Instrument Serif font files are bundled under `assets\js\vendor`, `assets\fonts`, and `assets\licenses`; no CDN is needed for the interface or dashboard charts.
- No extra packages or build step are needed. Reload with **Ctrl+F5** after copying the updated files into `C:\xampp\htdocs\cura\`.
- On staff pages, the sidebar collapse button, mobile menu, theme selector, English/Filipino/Bisaya/Chavacano navigation selector, patient search, and **Ctrl+K** command palette are interactive. Theme, locale, and desktop sidebar preferences are saved in the current browser.
- Login, registration, OTP, and password reset still use the existing server-validated PHP forms, session protections, CSRF fields, and local test-SMS settings.

## 4. SMS / OTP configuration
Settings live in `.env` (never in public files).

| Mode | `.env` | Notes |
|---|---|---|
| Local test | `APP_ENV=local`, `SMS_DRIVER=test` | **No SMS is sent.** The OTP is shown on screen. Automatically blocked when `APP_ENV` is not `local`. |
| Semaphore (PH) | `SMS_DRIVER=semaphore`, `SEMAPHORE_API_KEY=…`, optional `SMS_SENDER_NAME=` | Create an account at semaphore.co, copy the API key. Needs internet and PHP cURL. |
| Twilio | `SMS_DRIVER=twilio`, `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM` | Philippine numbers are sent as `+63…`. |
| None | `SMS_DRIVER=none` | Registration cannot deliver OTP; the screen says SMS is not configured. |

OTP rules: 6 digits, expires in 5 minutes, 60-second resend cooldown, 5 wrong attempts per code, max 5 codes/hour/number; stored only as an HMAC hash (key in `storage/app.key`). SMS texts never contain medical details. If the provider is down, the resident sees an error and can retry from the verify page.

**Going live:** set `APP_ENV=production`, remove `check.php` and `seed_demo.php`, use a strong MySQL password, serve over HTTPS.

## 5. Roles
| Role | Main abilities |
|---|---|
| Super Admin | Everything: users, services/schedules/holidays, patients (view all), appointments, queue, inventory, dispensing, reports, audit logs, settings, SQL backup. Cannot be locked out by staff rules. Does *not* finalize diagnoses/prescriptions or record vitals (clinical decisions stay with doctors/nurses). |
| Doctor | Consultations, diagnoses, prescriptions, labs/referrals, follow-ups, audited amendments; views vitals and history. |
| Nurse / Midwife | Check-in, queue, vital signs (auto BMI, flags), forward to doctor, dispensing, inventory. |
| Receptionist / BHW | Resident search, assisted/walk-in registration, appointments (confirm/reschedule/cancel), queue check-in. No medical data. |
| Resident | Own profile, booking, cancel/reschedule request, own records, prescriptions, follow-ups, notifications. |

All permissions are enforced **in PHP on the server** (`includes/bootstrap.php` → `PERMS`), not by hiding buttons. Every POST needs a CSRF token; SQL uses PDO prepared statements; output is escaped.

## 6. How the workflow is connected
Register → OTP → `users` + `patients` + `residents` (same person, one Patient ID; a matching walk-in record is **linked**, not duplicated) →
Book (`appointments`, slot capacity checked under a database lock) → staff dashboard → Confirm → Check-in (`visits` = queue) →
Nurse: vitals (`vital_signs`, flags, urgent alert) → Forward → Doctor: `consultations` + `diagnoses` + `prescriptions` (+ referrals, follow-up auto-appointment) → Finalize →
Dispensing (FEFO batches, no expired stock, partial allowed, `inventory_transactions`) → Resident sees record, prescription, follow-up → Reports read the same tables.

Edge cases handled: forgot password (SMS OTP), resident without email, double booking, walk-ins, existing records, cancelled/rescheduled history (old appointment kept), out-of-stock/expired medicine, staff who leave (deactivate; records kept), edits to finalized records (audited amendment with snapshot), SMS failure, session timeout.

## 7. Folder map
`index.php` landing · `login/register/verify/forgot/reset.php` · `dashboard.php` · `book/appointments/reschedule/my_appointments.php` ·
`queue/walkin/vitals/consult/consultations.php` · `patients/patient/my_records.php` · `dispense/inventory.php` ·
`services/users/audit/settings/reports/notifications/profile.php` · `api/slots.php` · `includes/` (core logic) · `database/cura.sql` · `assets/` · `storage/` (logs, key).

## 8. Privacy (RA 10173)
Privacy notice page, consent recorded at registration, minimum data, role-based access, medical-record access logged (`audit_logs`), SMS without medical data, auto logout, SQL backup for the admin. Retention period: set it with your barangay/LGU policy; deactivated accounts keep records for legal retention.

## 9. Testing checklist (do in order)
1. `check.php` passes → `setup.php` creates Super Admin → login works; wrong password shows an error; 5 wrong passwords lock for 15 min.
2. Super Admin → *User Accounts*: create a Doctor and a Nurse (and a Receptionist). Log in as each with the temporary password → forced to change it.
3. Run `C:\xampp\php\php.exe tests\register_login_test.php` to test every living situation, household/family links, stale follow-up handling, and email/09/+63/wrong-password login behavior. Then log out. *Register* a resident (use `09171234567`) → OTP shown on screen (test mode) → verify → login. Try: wrong OTP, expired OTP (wait 5 min), same mobile again (blocked), resend before 60 s (blocked).
4. Resident → *Book Appointment* (pick a weekday date) → submit. Appears under *Pending* for Receptionist/Admin (Appointments page + bell notification).
5. Receptionist → *Confirm*. Try booking the same slot until capacity is full → "not available". Reschedule and cancel (reason required).
6. On the appointment's date: *Check in* (today only) → patient appears in **Queue** with a number. Also test **Walk-in**.
7. Nurse → *Start assessment* → record vitals (try invalid values; try SpO₂ 88 → flagged urgent) → *Forward to doctor*.
8. Doctor → *Start consultation* → vitals visible → add diagnosis, medicine (choose from inventory), follow-up date → *Finalize*.
9. Nurse/Admin → *Dispensing* → open prescription → dispense less than prescribed (partial) → inventory drops; try more than stock (blocked); Salbutamol sample batch is expired (blocked/not counted).
10. Resident → *My Health Records*: consultation, prescription, follow-up; *My Appointments* shows the follow-up.
11. Admin → *Reports* (change dates, Export CSV), *Audit Logs*, *Settings → Download backup*.
12. Security: as resident open `/cura/users.php`, `/cura/patients.php` → "Access denied". Edit a URL to another patient's `consult.php?visit=` as resident → denied. Leave idle > session timeout → log-in again.

## 10. Barangay and household data
- Zamboanga City barangay names are seeded from the Philippine Statistics Authority (PSA) Philippine Standard Geographic Code (PSGC) hierarchy for Zamboanga City.
- Seed preparation/reference date: **2026-11-30**. Official source: [PSA PSGC](https://psa.gov.ph/classification/psgc).
- Verify official PSGC changes before a production release. Staff can edit or deactivate barangays through the database/administration process; outside-city residents are not silently blocked.
- Household codes use the `HH-XXXXXX` format. Staff can open `Households`, view families and members, and merge duplicates.

## 11. Troubleshooting
- *Blank page / 500*: set `APP_ENV=local` in `.env` to see errors, or read `storage/error.log`.
- *Cannot connect to database*: MySQL not started, wrong `DB_` values, or SQL not imported.
- *404 on `/cura/`*: folder must be `htdocs\cura`; change `BASE_PATH` in `.env` if you used another folder name.
- *Styles missing*: `BASE_PATH` is wrong.
