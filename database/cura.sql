-- CURA - Barangay Health Center Record and Appointment System
-- Import with phpMyAdmin (Import tab). Safe to import into an EMPTY database named "cura".
-- Uses CREATE TABLE IF NOT EXISTS, so it never deletes existing data.
-- NOTE: no administrator account is included. Create the first Super Admin at /cura/setup.php

CREATE DATABASE IF NOT EXISTS cura CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cura;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS roles (
  id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_id TINYINT UNSIGNED NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  middle_name VARCHAR(80) NULL,
  last_name VARCHAR(80) NOT NULL,
  suffix VARCHAR(10) NULL,
  mobile VARCHAR(11) NULL UNIQUE,
  email VARCHAR(150) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  mobile_verified_at DATETIME NULL,
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff_profiles (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  position VARCHAR(80) NULL,
  license_no VARCHAR(60) NULL,
  specialization VARCHAR(100) NULL,
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patients (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_code VARCHAR(20) NULL UNIQUE,
  user_id INT UNSIGNED NULL UNIQUE,
  first_name VARCHAR(80) NOT NULL,
  middle_name VARCHAR(80) NULL,
  last_name VARCHAR(80) NOT NULL,
  suffix VARCHAR(10) NULL,
  birth_date DATE NOT NULL,
  sex ENUM('male','female') NOT NULL,
  mobile VARCHAR(11) NULL,
  email VARCHAR(150) NULL,
  address VARCHAR(255) NOT NULL,
  purok VARCHAR(80) NULL,
  barangay VARCHAR(100) NOT NULL,
  civil_status ENUM('single','married','widowed','separated','live_in') NULL,
  emergency_name VARCHAR(120) NULL,
  emergency_mobile VARCHAR(20) NULL,
  emergency_relation VARCHAR(60) NULL,
  allergies TEXT NULL,
  medical_conditions TEXT NULL,
  current_medications TEXT NULL,
  household_id INT UNSIGNED NULL,
  family_unit_id INT UNSIGNED NULL,
  household_role ENUM('head','spouse','child','relative','non_relative','boarder','other') NULL,
  living_situation ENUM('owner','renter','staying_with_other_household','boarder','temporary','other') NULL,
  relation_to_head VARCHAR(80) NULL,
  stay_duration VARCHAR(40) NULL,
  household_head_name VARCHAR(120) NULL,
  own_family_with_you ENUM('yes','no') NULL,
  own_family_count TINYINT UNSIGNED NULL,
  place_manager VARCHAR(120) NULL,
  other_living VARCHAR(120) NULL,
  qr_token VARCHAR(64) NULL UNIQUE,
  consent_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_patient_mobile (mobile),
  KEY idx_patient_name (last_name, first_name),
  CONSTRAINT fk_patient_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS barangays (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  psgc_code VARCHAR(20) NULL,
  name VARCHAR(120) NOT NULL,
  city VARCHAR(120) NOT NULL DEFAULT 'Zamboanga City',
  health_center_id INT UNSIGNED NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_barangay_city (name, city),
  KEY idx_barangay_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS households (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  household_code VARCHAR(24) NOT NULL UNIQUE,
  barangay_id INT UNSIGNED NULL,
  purok_sitio VARCHAR(80) NULL,
  address_note VARCHAR(255) NULL,
  head_resident_id INT UNSIGNED NULL,
  families_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_household_barangay FOREIGN KEY (barangay_id) REFERENCES barangays(id),
  CONSTRAINT fk_household_head FOREIGN KEY (head_resident_id) REFERENCES patients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS family_units (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  household_id INT UNSIGNED NOT NULL,
  label VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_family_household FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS residents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id INT UNSIGNED NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  household_id INT UNSIGNED NULL,
  family_unit_id INT UNSIGNED NULL,
  first_name VARCHAR(80) NOT NULL,
  middle_initial VARCHAR(1) NULL,
  last_name VARCHAR(80) NOT NULL,
  suffix VARCHAR(10) NULL,
  mobile VARCHAR(11) NULL,
  email VARCHAR(150) NULL,
  barangay_id INT UNSIGNED NULL,
  purok_sitio VARCHAR(80) NULL,
  street_landmark VARCHAR(255) NULL,
  household_code VARCHAR(24) NULL,
  living_situation ENUM('owner','renter','staying_with_other_household','boarder','temporary','other') NOT NULL,
  household_role ENUM('head','spouse','child','relative','non_relative','boarder','other') NULL,
  relation_to_head VARCHAR(80) NULL,
  stay_duration VARCHAR(40) NULL,
  families_count TINYINT UNSIGNED NULL,
  family_label VARCHAR(80) NULL,
  household_head_name VARCHAR(120) NULL,
  own_family_with_you ENUM('yes','no') NULL,
  own_family_count TINYINT UNSIGNED NULL,
  place_manager VARCHAR(120) NULL,
  other_living VARCHAR(120) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_resident_household (household_id),
  KEY idx_resident_name (last_name, first_name),
  CONSTRAINT fk_resident_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_resident_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_resident_household FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE SET NULL,
  CONSTRAINT fk_resident_family FOREIGN KEY (family_unit_id) REFERENCES family_units(id) ON DELETE SET NULL,
  CONSTRAINT fk_resident_barangay FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS health_services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  capacity_per_slot SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  requires_doctor TINYINT(1) NOT NULL DEFAULT 1,
  assigned_user_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_service_staff FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS schedules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  weekday TINYINT UNSIGNED NOT NULL UNIQUE COMMENT '0=Sunday ... 6=Saturday',
  is_open TINYINT(1) NOT NULL DEFAULT 1,
  open_time TIME NOT NULL,
  close_time TIME NOT NULL,
  break_start TIME NULL,
  break_end TIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS closures (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  closure_date DATE NOT NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  reason VARCHAR(150) NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_closure_date (closure_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  appt_code VARCHAR(20) NULL UNIQUE,
  patient_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  appt_date DATE NOT NULL,
  appt_time TIME NOT NULL,
  active_slot_key TINYINT UNSIGNED NULL,
  reason TEXT NOT NULL,
  status ENUM('pending','confirmed','checked_in','waiting','in_assessment','for_doctor','in_consultation','completed','cancelled','rescheduled','no_show') NOT NULL DEFAULT 'pending',
  source ENUM('online','walkin','staff','followup') NOT NULL DEFAULT 'online',
  assigned_user_id INT UNSIGNED NULL,
  cancel_reason VARCHAR(255) NULL,
  resched_requested TINYINT(1) NOT NULL DEFAULT 0,
  resched_note VARCHAR(255) NULL,
  rescheduled_from INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_appt_slot (service_id, appt_date, appt_time),
  KEY idx_appt_date_status (appt_date, status),
  KEY idx_appt_patient (patient_id),
  UNIQUE KEY uq_patient_active_slot (patient_id, appt_date, appt_time, active_slot_key),
  CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES health_services(id),
  CONSTRAINT fk_appt_staff FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointment_history (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT UNSIGNED NOT NULL,
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NOT NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id INT UNSIGNED NOT NULL,
  appointment_id INT UNSIGNED NOT NULL UNIQUE,
  visit_date DATE NOT NULL,
  queue_no SMALLINT UNSIGNED NOT NULL,
  priority ENUM('normal','urgent') NOT NULL DEFAULT 'normal',
  arrived_at DATETIME NOT NULL,
  nurse_id INT UNSIGNED NULL,
  doctor_id INT UNSIGNED NULL,
  triage_note VARCHAR(255) NULL,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_queue_day (visit_date, queue_no),
  KEY idx_visit_patient (patient_id),
  CONSTRAINT fk_visit_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
  CONSTRAINT fk_visit_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vital_signs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visit_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  bp_systolic SMALLINT UNSIGNED NULL,
  bp_diastolic SMALLINT UNSIGNED NULL,
  temperature DECIMAL(4,1) NULL,
  weight_kg DECIMAL(5,1) NULL,
  height_cm DECIMAL(5,1) NULL,
  bmi DECIMAL(4,1) NULL,
  pulse SMALLINT UNSIGNED NULL,
  resp_rate SMALLINT UNSIGNED NULL,
  spo2 SMALLINT UNSIGNED NULL,
  chief_complaint TEXT NULL,
  nursing_notes TEXT NULL,
  flags VARCHAR(255) NULL,
  recorded_by INT UNSIGNED NOT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_vs_patient (patient_id, recorded_at),
  CONSTRAINT fk_vs_visit FOREIGN KEY (visit_id) REFERENCES visits(id),
  CONSTRAINT fk_vs_user FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visit_id INT UNSIGNED NOT NULL UNIQUE,
  patient_id INT UNSIGNED NOT NULL,
  doctor_id INT UNSIGNED NOT NULL,
  chief_complaint TEXT NULL,
  history_present_illness TEXT NULL,
  medical_history TEXT NULL,
  physical_exam TEXT NULL,
  observations TEXT NULL,
  treatment_plan TEXT NULL,
  doctor_notes TEXT NULL,
  followup_instructions TEXT NULL,
  status ENUM('draft','final') NOT NULL DEFAULT 'draft',
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finalized_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_consult_patient (patient_id, finalized_at),
  CONSTRAINT fk_consult_visit FOREIGN KEY (visit_id) REFERENCES visits(id),
  CONSTRAINT fk_consult_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
  CONSTRAINT fk_consult_doctor FOREIGN KEY (doctor_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diagnoses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  icd_code VARCHAR(20) NULL,
  findings TEXT NULL,
  CONSTRAINT fk_dx_consult FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultation_amendments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT UNSIGNED NOT NULL,
  amended_by INT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  snapshot MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_amend_consult FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE,
  CONSTRAINT fk_amend_user FOREIGN KEY (amended_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  generic_name VARCHAR(120) NOT NULL,
  brand VARCHAR(120) NULL,
  strength VARCHAR(50) NOT NULL,
  form VARCHAR(40) NOT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'pc',
  reorder_level INT UNSIGNED NOT NULL DEFAULT 20,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_medicine (name, strength, form)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicine_batches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  medicine_id INT UNSIGNED NOT NULL,
  batch_no VARCHAR(60) NOT NULL,
  expiry_date DATE NOT NULL,
  qty_received INT UNSIGNED NOT NULL,
  qty_available INT UNSIGNED NOT NULL,
  supplier VARCHAR(120) NULL,
  date_received DATE NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_batch (medicine_id, batch_no),
  KEY idx_batch_expiry (expiry_date),
  CONSTRAINT fk_batch_med FOREIGN KEY (medicine_id) REFERENCES medicines(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  doctor_id INT UNSIGNED NOT NULL,
  status ENUM('pending','partial','dispensed','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rx_patient (patient_id),
  CONSTRAINT fk_rx_consult FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE,
  CONSTRAINT fk_rx_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
  CONSTRAINT fk_rx_doctor FOREIGN KEY (doctor_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS prescription_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  prescription_id INT UNSIGNED NOT NULL,
  medicine_id INT UNSIGNED NULL,
  medicine_name VARCHAR(150) NOT NULL,
  dosage VARCHAR(60) NOT NULL,
  frequency VARCHAR(80) NOT NULL,
  route VARCHAR(40) NOT NULL DEFAULT 'oral',
  duration VARCHAR(60) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  instructions VARCHAR(255) NULL,
  qty_dispensed INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_rxi_rx FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
  CONSTRAINT fk_rxi_med FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicine_dispensations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  prescription_item_id INT UNSIGNED NOT NULL,
  batch_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  dispensed_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_disp_item FOREIGN KEY (prescription_item_id) REFERENCES prescription_items(id),
  CONSTRAINT fk_disp_batch FOREIGN KEY (batch_id) REFERENCES medicine_batches(id),
  CONSTRAINT fk_disp_user FOREIGN KEY (dispensed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory_transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  medicine_id INT UNSIGNED NOT NULL,
  batch_id INT UNSIGNED NULL,
  type ENUM('receive','dispense','adjust','expired_writeoff') NOT NULL,
  quantity INT NOT NULL COMMENT 'signed: + adds stock, - removes stock',
  ref_type VARCHAR(30) NULL,
  ref_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_txn_med (medicine_id, created_at),
  CONSTRAINT fk_txn_med FOREIGN KEY (medicine_id) REFERENCES medicines(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referrals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  type ENUM('referral','laboratory') NOT NULL DEFAULT 'referral',
  destination VARCHAR(150) NOT NULL,
  reason TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ref_consult FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS follow_ups (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  recommended_date DATE NOT NULL,
  instructions TEXT NULL,
  appointment_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_fu_date (recommended_date),
  CONSTRAINT fk_fu_consult FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(200) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS otp_verifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(11) NOT NULL,
  purpose ENUM('register','reset') NOT NULL,
  code_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  consumed_at DATETIME NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_otp_lookup (mobile, purpose, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sms_outbox (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(11) NOT NULL,
  message VARCHAR(300) NOT NULL,
  driver VARCHAR(20) NOT NULL,
  status ENUM('sent','failed','test') NOT NULL,
  response VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rate_limits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rate (bucket, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  entity VARCHAR(40) NULL,
  entity_id INT UNSIGNED NULL,
  details VARCHAR(1000) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_time (created_at),
  KEY idx_audit_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_announcement_public (is_published, published_at),
  CONSTRAINT fk_announcement_staff FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  message VARCHAR(2000) NOT NULL,
  status ENUM('new','responded') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_contact_status (status, created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Seed data ----------
INSERT IGNORE INTO barangays (name, city, active) VALUES
 ('Ayala','Zamboanga City',1),('Baliwasan','Zamboanga City',1),('Baluno','Zamboanga City',1),
 ('Boalan','Zamboanga City',1),('Bolong','Zamboanga City',1),('Buenavista','Zamboanga City',1),
 ('Bunguiao','Zamboanga City',1),('Busay','Zamboanga City',1),('Cabaluay','Zamboanga City',1),
 ('Cacao','Zamboanga City',1),('Calabasa','Zamboanga City',1),('Calarian','Zamboanga City',1),
 ('Camino Nuevo','Zamboanga City',1),('Campo Islam','Zamboanga City',1),('Canelar','Zamboanga City',1),
 ('Capisan','Zamboanga City',1),('Cawit','Zamboanga City',1),('Culianan','Zamboanga City',1),
 ('Curuan','Zamboanga City',1),('Dita','Zamboanga City',1),('Divisoria','Zamboanga City',1),
 ('Dulian (Upper Bunguiao)','Zamboanga City',1),('Dulian (Upper Pasonanca)','Zamboanga City',1),
 ('Guisao','Zamboanga City',1),('Guiwan','Zamboanga City',1),('Isla Vista','Zamboanga City',1),
 ('Kasanyangan','Zamboanga City',1),('La Paz','Zamboanga City',1),('Labuan','Zamboanga City',1),
 ('Lamisahan','Zamboanga City',1),('Landang Gua','Zamboanga City',1),('Landang Laum','Zamboanga City',1),
 ('Lanzones','Zamboanga City',1),('Lapakan','Zamboanga City',1),('Latuan','Zamboanga City',1),
 ('Licomo','Zamboanga City',1),('Limaong','Zamboanga City',1),('Lubigan','Zamboanga City',1),
 ('Lumayang','Zamboanga City',1),('Lumbangan','Zamboanga City',1),('Lunzuran','Zamboanga City',1),
 ('Maasin','Zamboanga City',1),('Malagutay','Zamboanga City',1),('Mampang','Zamboanga City',1),
 ('Manalipa','Zamboanga City',1),('Mangusu','Zamboanga City',1),('Manicahan','Zamboanga City',1),
 ('Mariki','Zamboanga City',1),('Mercedes','Zamboanga City',1),('Muti','Zamboanga City',1),
 ('Pamucutan','Zamboanga City',1),('Pangapuyan','Zamboanga City',1),('Panubigan','Zamboanga City',1),
 ('Pasilmogan','Zamboanga City',1),('Pasobolong','Zamboanga City',1),('Pasonanca','Zamboanga City',1),
 ('Patalon','Zamboanga City',1),('Putik','Zamboanga City',1),('Quiniput','Zamboanga City',1),
 ('Recodo','Zamboanga City',1),('Rio Hondo','Zamboanga City',1),('San Jose Cawa-Cawa','Zamboanga City',1),
 ('San Jose Gusu','Zamboanga City',1),('San Roque','Zamboanga City',1),('Sangali','Zamboanga City',1),
 ('Santa Barbara','Zamboanga City',1),('Santa Catalina','Zamboanga City',1),('Santa Maria','Zamboanga City',1),
 ('Santo Niño','Zamboanga City',1),('Sibulao','Zamboanga City',1),('Sinubong','Zamboanga City',1),
 ('Sinunuc','Zamboanga City',1),('Tagasilay','Zamboanga City',1),('Taguiti','Zamboanga City',1),
 ('Talabaan','Zamboanga City',1),('Talisayan','Zamboanga City',1),('Taluksangay','Zamboanga City',1),
 ('Tetuan','Zamboanga City',1),('Tigbalabag','Zamboanga City',1),('Tigtabon','Zamboanga City',1),
 ('Tolosa','Zamboanga City',1),('Tugbungan','Zamboanga City',1),('Tulungatung','Zamboanga City',1),
 ('Tumaga','Zamboanga City',1),('Tumalutab','Zamboanga City',1),('Tumba-Tutukan','Zamboanga City',1),
 ('Victoria','Zamboanga City',1),('Vitali','Zamboanga City',1),('Zambowood','Zamboanga City',1),
 ('Zone I','Zamboanga City',1),('Zone II','Zamboanga City',1),('Zone III','Zamboanga City',1),
 ('Zone IV','Zamboanga City',1);

INSERT IGNORE INTO roles (id, code, name) VALUES
 (1,'super_admin','Super Admin'),(2,'doctor','Doctor'),(3,'nurse','Nurse / Midwife'),
 (4,'receptionist','Barangay Health Worker / Receptionist'),(5,'resident','Resident / Patient');

INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
 ('center_name','Barangay Health Center'),
 ('center_barangay',''),
 ('center_address',''),
 ('center_phone',''),
 ('center_email',''),
 ('booking_window_days','30'),
 ('cancel_hours_before','2'),
 ('same_day_cutoff_min','30'),
 ('max_active_appointments','3'),
 ('session_timeout_min','30'),
 ('emergency_note','Emergency? Do not wait for an appointment. Go to the nearest hospital or call 911 right away.');

INSERT IGNORE INTO schedules (weekday, is_open, open_time, close_time, break_start, break_end) VALUES
 (0,0,'08:00:00','12:00:00',NULL,NULL),
 (1,1,'08:00:00','17:00:00','12:00:00','13:00:00'),
 (2,1,'08:00:00','17:00:00','12:00:00','13:00:00'),
 (3,1,'08:00:00','17:00:00','12:00:00','13:00:00'),
 (4,1,'08:00:00','17:00:00','12:00:00','13:00:00'),
 (5,1,'08:00:00','17:00:00','12:00:00','13:00:00'),
 (6,0,'08:00:00','12:00:00',NULL,NULL);

INSERT IGNORE INTO health_services (name, description, duration_min, capacity_per_slot, requires_doctor) VALUES
 ('General Consultation','Check-up and consultation for common illnesses.',20,3,1),
 ('Maternal and Child Health','Care for mothers and young children.',20,2,1),
 ('Prenatal Checkup','Regular checkups during pregnancy.',20,2,1),
 ('Postnatal Checkup','Checkups for mothers after childbirth.',20,2,1),
 ('Immunization','Vaccines for infants, children and adults.',15,4,0),
 ('Family Planning','Counselling and family planning services.',20,2,1),
 ('Blood Pressure Monitoring','Blood pressure check and monitoring.',10,5,0),
 ('Medical Certificate Request','Request for a medical certificate (requires consultation).',15,3,1),
 ('Nutrition Services','Nutrition counselling and growth monitoring.',15,3,0),
 ('Laboratory Referral','Consultation for laboratory tests and referral.',15,3,1),
 ('Other Barangay Health Services','Other services offered by the health center.',15,3,1);

INSERT INTO announcements (title, body, published_at)
SELECT 'Welcome to your community health portal', 'You can now review clinic hours, learn about available services, and request an appointment through CURA. Create a resident account to see your personal appointments and visit updates.', NOW()
WHERE NOT EXISTS (SELECT 1 FROM announcements WHERE title = 'Welcome to your community health portal');

INSERT INTO announcements (title, body, published_at)
SELECT 'A few things to bring to your visit', 'If you have one, bring your health card or a valid ID. For a child’s visit, bring the child’s health or vaccination card too. If you take regular medicine, bring its name or packaging so our health workers can help.', NOW()
WHERE NOT EXISTS (SELECT 1 FROM announcements WHERE title = 'A few things to bring to your visit');

INSERT INTO announcements (title, body, published_at)
SELECT 'Please check clinic hours before visiting', 'Our weekly schedule is listed on this page. Hours may change on public holidays or when the clinic team is away, so please call ahead if you are unsure.', NOW()
WHERE NOT EXISTS (SELECT 1 FROM announcements WHERE title = 'Please check clinic hours before visiting');

-- Sample medicine stock (for testing only; edit or remove from Inventory after setup)
INSERT IGNORE INTO medicines (id,name,generic_name,brand,strength,form,unit,reorder_level) VALUES
 (1,'Paracetamol','Paracetamol',NULL,'500 mg','Tablet','tablet',100),
 (2,'Amoxicillin','Amoxicillin',NULL,'500 mg','Capsule','capsule',60),
 (3,'Cetirizine','Cetirizine',NULL,'10 mg','Tablet','tablet',50),
 (4,'Oral Rehydration Salts','ORS',NULL,'1 sachet','Powder','sachet',30),
 (5,'Losartan','Losartan potassium',NULL,'50 mg','Tablet','tablet',60),
 (6,'Amlodipine','Amlodipine',NULL,'5 mg','Tablet','tablet',60),
 (7,'Salbutamol','Salbutamol',NULL,'2 mg','Tablet','tablet',40),
 (8,'Ferrous Sulfate + Folic Acid','Ferrous sulfate / folic acid',NULL,'Standard','Tablet','tablet',100);

INSERT IGNORE INTO medicine_batches (medicine_id,batch_no,expiry_date,qty_received,qty_available,supplier,date_received) VALUES
 (1,'PCM-A1',DATE_ADD(CURDATE(),INTERVAL 14 MONTH),500,500,'Sample supplier',CURDATE()),
 (2,'AMX-A1',DATE_ADD(CURDATE(),INTERVAL 10 MONTH),300,300,'Sample supplier',CURDATE()),
 (3,'CTZ-A1',DATE_ADD(CURDATE(),INTERVAL 12 MONTH),200,200,'Sample supplier',CURDATE()),
 (4,'ORS-A1',DATE_ADD(CURDATE(),INTERVAL 8 MONTH),20,20,'Sample supplier',CURDATE()),
 (5,'LOS-A1',DATE_ADD(CURDATE(),INTERVAL 18 MONTH),400,400,'Sample supplier',CURDATE()),
 (6,'AML-A1',DATE_ADD(CURDATE(),INTERVAL 18 MONTH),400,400,'Sample supplier',CURDATE()),
 (7,'SAL-OLD',DATE_SUB(CURDATE(),INTERVAL 30 DAY),100,100,'Sample supplier (EXPIRED sample)',DATE_SUB(CURDATE(),INTERVAL 400 DAY)),
 (8,'FEF-A1',DATE_ADD(CURDATE(),INTERVAL 15 MONTH),600,600,'Sample supplier',CURDATE());

INSERT INTO inventory_transactions (medicine_id,batch_id,type,quantity,note)
 SELECT b.medicine_id,b.id,'receive',b.qty_received,'Opening stock (sample data)'
 FROM medicine_batches b
 WHERE NOT EXISTS (SELECT 1 FROM inventory_transactions t WHERE t.batch_id=b.id);
