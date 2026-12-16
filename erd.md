# CURA database ERD

Generated from the current XAMPP schema snapshot and cross-checked against the live `cura` database on 2026-12-16.

- **34 tables**, **333 columns**, **34 primary keys**, and **58 enforced foreign-key constraints**.
- The diagram includes every table column. `PK`, `FK`, and `UK` mark primary-key, foreign-key, and unique-key participation; concise notes show SQL types and nullability. Enum value lists and column defaults are omitted for legibility.
- Relationship labels are the actual foreign-key constraint names. Cardinality reflects FK nullability and whether the child FK columns are unique.
- No inferred relationship lines are added. `audit_logs.user_id` and `family_units.household_id` are not enforced foreign keys in the live schema; both have orphan references. `barangays.health_center_id` has no referenced table.

## ER diagram

```mermaid
erDiagram
  direction LR
  announcements {
    int id PK "int(10) unsigned NOT NULL"
    string title "varchar(160) NOT NULL"
    string body "text NOT NULL"
    datetime published_at "datetime NOT NULL"
    int is_published "tinyint(1) NOT NULL"
    int updated_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
  }
  appointment_history {
    int id PK "int(10) unsigned NOT NULL"
    int appointment_id FK "int(10) unsigned NOT NULL"
    string old_status "varchar(30) NULL"
    string new_status "varchar(30) NOT NULL"
    string note "varchar(255) NULL"
    int user_id FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
  }
  appointments {
    int id PK "int(10) unsigned NOT NULL"
    string appt_code UK "varchar(20) NULL"
    int patient_id FK, UK "int(10) unsigned NOT NULL"
    int service_id FK "int(10) unsigned NOT NULL"
    date appt_date UK "date NOT NULL"
    time appt_time UK "time NOT NULL"
    int active_slot_key UK "tinyint(3) unsigned NULL"
    string reason "text NOT NULL"
    string status "enum NOT NULL"
    string source "enum NOT NULL"
    int assigned_user_id FK "int(10) unsigned NULL"
    string cancel_reason "varchar(255) NULL"
    int resched_requested "tinyint(1) NOT NULL"
    string resched_note "varchar(255) NULL"
    int rescheduled_from FK "int(10) unsigned NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
  }
  audit_logs {
    bigint id PK "bigint(20) unsigned NOT NULL"
    int user_id "int(10) unsigned NULL"
    string action "varchar(60) NOT NULL"
    string entity "varchar(40) NULL"
    int entity_id "int(10) unsigned NULL"
    string details "varchar(1000) NULL"
    string ip "varchar(45) NULL"
    datetime created_at "datetime NOT NULL"
  }
  barangays {
    int id PK "int(10) unsigned NOT NULL"
    string psgc_code "varchar(20) NULL"
    string name UK "varchar(120) NOT NULL"
    string city UK "varchar(120) NOT NULL"
    int health_center_id "int(10) unsigned NULL"
    int active "tinyint(1) NOT NULL"
  }
  closures {
    int id PK "int(10) unsigned NOT NULL"
    date closure_date "date NOT NULL"
    time start_time "time NULL"
    time end_time "time NULL"
    string reason "varchar(150) NOT NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
  }
  consultation_amendments {
    int id PK "int(10) unsigned NOT NULL"
    int consultation_id FK "int(10) unsigned NOT NULL"
    int amended_by FK "int(10) unsigned NOT NULL"
    string reason "varchar(255) NOT NULL"
    string snapshot "mediumtext NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  consultations {
    int id PK "int(10) unsigned NOT NULL"
    int visit_id FK, UK "int(10) unsigned NOT NULL"
    int patient_id FK "int(10) unsigned NOT NULL"
    int doctor_id FK "int(10) unsigned NOT NULL"
    string chief_complaint "text NULL"
    string history_present_illness "text NULL"
    string medical_history "text NULL"
    string physical_exam "text NULL"
    string observations "text NULL"
    string treatment_plan "text NULL"
    string doctor_notes "text NULL"
    string followup_instructions "text NULL"
    string status "enum NOT NULL"
    datetime started_at "datetime NOT NULL"
    datetime finalized_at "datetime NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
  }
  contact_requests {
    bigint id PK "bigint(20) unsigned NOT NULL"
    string name "varchar(100) NOT NULL"
    string email "varchar(190) NOT NULL"
    string phone "varchar(30) NULL"
    string message "varchar(2000) NOT NULL"
    string status "enum NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  diagnoses {
    int id PK "int(10) unsigned NOT NULL"
    int consultation_id FK "int(10) unsigned NOT NULL"
    string description "varchar(255) NOT NULL"
    string icd_code "varchar(20) NULL"
    string findings "text NULL"
  }
  family_units {
    int id PK "int(10) unsigned NOT NULL"
    int household_id "int(10) unsigned NOT NULL"
    string label "varchar(80) NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  follow_ups {
    int id PK "int(10) unsigned NOT NULL"
    int consultation_id FK "int(10) unsigned NOT NULL"
    int patient_id FK "int(10) unsigned NOT NULL"
    date recommended_date "date NOT NULL"
    string instructions "text NULL"
    int appointment_id FK "int(10) unsigned NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
  }
  health_services {
    int id PK "int(10) unsigned NOT NULL"
    string name UK "varchar(120) NOT NULL"
    string description "varchar(255) NULL"
    int duration_min "smallint(5) unsigned NOT NULL"
    int capacity_per_slot "smallint(5) unsigned NOT NULL"
    int requires_doctor "tinyint(1) NOT NULL"
    int assigned_user_id FK "int(10) unsigned NULL"
    int is_active "tinyint(1) NOT NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
  }
  households {
    int id PK "int(10) unsigned NOT NULL"
    string household_code UK "varchar(24) NOT NULL"
    int barangay_id FK "int(10) unsigned NULL"
    string purok_sitio "varchar(80) NULL"
    string address_note "varchar(255) NULL"
    int head_resident_id FK "int(10) unsigned NULL"
    int families_count "tinyint(3) unsigned NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  inventory_transactions {
    int id PK "int(10) unsigned NOT NULL"
    int medicine_id FK "int(10) unsigned NOT NULL"
    int batch_id FK "int(10) unsigned NULL"
    string type "enum NOT NULL"
    int quantity "int(11) NOT NULL"
    string ref_type "varchar(30) NULL"
    int ref_id "int(10) unsigned NULL"
    string note "varchar(255) NULL"
    int user_id FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
  }
  medicine_batches {
    int id PK "int(10) unsigned NOT NULL"
    int medicine_id FK, UK "int(10) unsigned NOT NULL"
    string batch_no UK "varchar(60) NOT NULL"
    date expiry_date "date NOT NULL"
    int qty_received "int(10) unsigned NOT NULL"
    int qty_available "int(10) unsigned NOT NULL"
    string supplier "varchar(120) NULL"
    date date_received "date NOT NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
  }
  medicine_dispensations {
    int id PK "int(10) unsigned NOT NULL"
    int prescription_item_id FK "int(10) unsigned NOT NULL"
    int batch_id FK "int(10) unsigned NOT NULL"
    int quantity "int(10) unsigned NOT NULL"
    int dispensed_by FK "int(10) unsigned NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  medicines {
    int id PK "int(10) unsigned NOT NULL"
    string name UK "varchar(120) NOT NULL"
    string generic_name "varchar(120) NOT NULL"
    string brand "varchar(120) NULL"
    string strength UK "varchar(50) NOT NULL"
    string form UK "varchar(40) NOT NULL"
    string unit "varchar(20) NOT NULL"
    int reorder_level "int(10) unsigned NOT NULL"
    int is_active "tinyint(1) NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  notifications {
    int id PK "int(10) unsigned NOT NULL"
    int user_id FK "int(10) unsigned NOT NULL"
    string title "varchar(150) NOT NULL"
    string message "varchar(500) NOT NULL"
    string link "varchar(200) NULL"
    int is_read "tinyint(1) NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  otp_verifications {
    int id PK "int(10) unsigned NOT NULL"
    string mobile "varchar(11) NOT NULL"
    string purpose "enum NOT NULL"
    string code_hash "char(64) NOT NULL"
    datetime expires_at "datetime NOT NULL"
    int attempts "tinyint(3) unsigned NOT NULL"
    datetime consumed_at "datetime NULL"
    string ip "varchar(45) NULL"
    datetime created_at "datetime NOT NULL"
  }
  patients {
    int id PK "int(10) unsigned NOT NULL"
    string patient_code UK "varchar(20) NULL"
    int user_id FK, UK "int(10) unsigned NULL"
    string first_name "varchar(80) NOT NULL"
    string middle_name "varchar(80) NULL"
    string last_name "varchar(80) NOT NULL"
    string suffix "varchar(10) NULL"
    date birth_date "date NOT NULL"
    string sex "enum NOT NULL"
    string mobile "varchar(11) NULL"
    string email "varchar(150) NULL"
    string address "varchar(255) NOT NULL"
    string purok "varchar(80) NULL"
    string barangay "varchar(100) NOT NULL"
    string civil_status "enum NULL"
    string emergency_name "varchar(120) NULL"
    string emergency_mobile "varchar(20) NULL"
    string emergency_relation "varchar(60) NULL"
    string allergies "text NULL"
    string medical_conditions "text NULL"
    string current_medications "text NULL"
    datetime consent_at "datetime NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
    int household_id FK "int(10) unsigned NULL"
    int family_unit_id FK "int(10) unsigned NULL"
    string household_role "enum NULL"
    string living_situation "enum NULL"
    string relation_to_head "varchar(80) NULL"
    string stay_duration "varchar(40) NULL"
    string household_head_name "varchar(120) NULL"
    string own_family_with_you "enum NULL"
    int own_family_count "tinyint(3) unsigned NULL"
    string place_manager "varchar(120) NULL"
    string other_living "varchar(120) NULL"
    string qr_token UK "varchar(64) NULL"
  }
  prescription_items {
    int id PK "int(10) unsigned NOT NULL"
    int prescription_id FK "int(10) unsigned NOT NULL"
    int medicine_id FK "int(10) unsigned NULL"
    string medicine_name "varchar(150) NOT NULL"
    string dosage "varchar(60) NOT NULL"
    string frequency "varchar(80) NOT NULL"
    string route "varchar(40) NOT NULL"
    string duration "varchar(60) NOT NULL"
    int quantity "int(10) unsigned NOT NULL"
    string instructions "varchar(255) NULL"
    int qty_dispensed "int(10) unsigned NOT NULL"
  }
  prescriptions {
    int id PK "int(10) unsigned NOT NULL"
    int consultation_id FK "int(10) unsigned NOT NULL"
    int patient_id FK "int(10) unsigned NOT NULL"
    int doctor_id FK "int(10) unsigned NOT NULL"
    string status "enum NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  rate_limits {
    int id PK "int(10) unsigned NOT NULL"
    string bucket "varchar(120) NOT NULL"
    datetime created_at "datetime NOT NULL"
  }
  referrals {
    int id PK "int(10) unsigned NOT NULL"
    int consultation_id FK "int(10) unsigned NOT NULL"
    int patient_id FK "int(10) unsigned NOT NULL"
    string type "enum NOT NULL"
    string destination "varchar(150) NOT NULL"
    string reason "text NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
  }
  residents {
    int id PK "int(10) unsigned NOT NULL"
    int patient_id FK, UK "int(10) unsigned NOT NULL"
    int user_id FK, UK "int(10) unsigned NOT NULL"
    int household_id FK "int(10) unsigned NULL"
    int family_unit_id FK "int(10) unsigned NULL"
    string first_name "varchar(80) NOT NULL"
    string middle_initial "varchar(1) NULL"
    string last_name "varchar(80) NOT NULL"
    string suffix "varchar(10) NULL"
    string mobile "varchar(11) NULL"
    string email "varchar(150) NULL"
    int barangay_id FK "int(10) unsigned NULL"
    string purok_sitio "varchar(80) NULL"
    string street_landmark "varchar(255) NULL"
    string household_code "varchar(24) NULL"
    string living_situation "enum NOT NULL"
    string household_role "enum NULL"
    string relation_to_head "varchar(80) NULL"
    string stay_duration "varchar(40) NULL"
    int families_count "tinyint(3) unsigned NULL"
    string family_label "varchar(80) NULL"
    string household_head_name "varchar(120) NULL"
    string own_family_with_you "enum NULL"
    int own_family_count "tinyint(3) unsigned NULL"
    string place_manager "varchar(120) NULL"
    string other_living "varchar(120) NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
  }
  roles {
    int id PK "tinyint(3) unsigned NOT NULL"
    string code UK "varchar(30) NOT NULL"
    string name "varchar(60) NOT NULL"
  }
  schedules {
    int id PK "int(10) unsigned NOT NULL"
    int weekday UK "tinyint(3) unsigned NOT NULL"
    int is_open "tinyint(1) NOT NULL"
    time open_time "time NOT NULL"
    time close_time "time NOT NULL"
    time break_start "time NULL"
    time break_end "time NULL"
  }
  sms_outbox {
    int id PK "int(10) unsigned NOT NULL"
    string mobile "varchar(11) NOT NULL"
    string message "varchar(300) NOT NULL"
    string driver "varchar(20) NOT NULL"
    string status "enum NOT NULL"
    string response "varchar(500) NULL"
    datetime created_at "datetime NOT NULL"
  }
  staff_profiles {
    int user_id PK, FK "int(10) unsigned NOT NULL"
    string position "varchar(80) NULL"
    string license_no "varchar(60) NULL"
    string specialization "varchar(100) NULL"
  }
  system_settings {
    string setting_key PK "varchar(60) NOT NULL"
    string setting_value "text NULL"
  }
  users {
    int id PK "int(10) unsigned NOT NULL"
    int role_id FK "tinyint(3) unsigned NOT NULL"
    string first_name "varchar(80) NOT NULL"
    string middle_name "varchar(80) NULL"
    string last_name "varchar(80) NOT NULL"
    string suffix "varchar(10) NULL"
    string mobile UK "varchar(11) NULL"
    string email UK "varchar(150) NULL"
    string password_hash "varchar(255) NOT NULL"
    int is_active "tinyint(1) NOT NULL"
    datetime mobile_verified_at "datetime NULL"
    int failed_attempts "tinyint(3) unsigned NOT NULL"
    datetime locked_until "datetime NULL"
    datetime last_login_at "datetime NULL"
    int must_change_password "tinyint(1) NOT NULL"
    int created_by FK "int(10) unsigned NULL"
    datetime created_at "datetime NOT NULL"
    datetime updated_at "datetime NOT NULL"
  }
  visits {
    int id PK "int(10) unsigned NOT NULL"
    int patient_id FK "int(10) unsigned NOT NULL"
    int appointment_id FK, UK "int(10) unsigned NOT NULL"
    date visit_date UK "date NOT NULL"
    int queue_no UK "smallint(5) unsigned NOT NULL"
    string priority "enum NOT NULL"
    datetime arrived_at "datetime NOT NULL"
    int nurse_id FK "int(10) unsigned NULL"
    int doctor_id FK "int(10) unsigned NULL"
    string triage_note "varchar(255) NULL"
    datetime completed_at "datetime NULL"
  }
  vital_signs {
    int id PK "int(10) unsigned NOT NULL"
    int visit_id FK "int(10) unsigned NOT NULL"
    int patient_id FK "int(10) unsigned NOT NULL"
    int bp_systolic "smallint(5) unsigned NULL"
    int bp_diastolic "smallint(5) unsigned NULL"
    decimal temperature "decimal(4,1) NULL"
    decimal weight_kg "decimal(5,1) NULL"
    decimal height_cm "decimal(5,1) NULL"
    decimal bmi "decimal(4,1) NULL"
    int pulse "smallint(5) unsigned NULL"
    int resp_rate "smallint(5) unsigned NULL"
    int spo2 "smallint(5) unsigned NULL"
    string chief_complaint "text NULL"
    string nursing_notes "text NULL"
    string flags "varchar(255) NULL"
    int recorded_by FK "int(10) unsigned NOT NULL"
    datetime recorded_at "datetime NOT NULL"
  }
  users |o--o{ announcements : fk_announcement_staff
  appointments ||--o{ appointment_history : fk_hist_appt
  users |o--o{ appointment_history : fk_hist_user
  users |o--o{ appointments : fk_appt_created_by
  patients ||--o{ appointments : fk_appt_patient
  appointments |o--o{ appointments : fk_appt_rescheduled_from
  health_services ||--o{ appointments : fk_appt_service
  users |o--o{ appointments : fk_appt_staff
  users |o--o{ closures : fk_closure_created_by
  consultations ||--o{ consultation_amendments : fk_amend_consult
  users ||--o{ consultation_amendments : fk_amend_user
  users ||--o{ consultations : fk_consult_doctor
  patients ||--o{ consultations : fk_consult_patient
  visits ||--o| consultations : fk_consult_visit
  consultations ||--o{ diagnoses : fk_dx_consult
  appointments |o--o{ follow_ups : fk_fu_appt
  consultations ||--o{ follow_ups : fk_fu_consult
  users |o--o{ follow_ups : fk_fu_created_by
  patients ||--o{ follow_ups : fk_fu_patient
  users |o--o{ health_services : fk_service_staff
  barangays |o--o{ households : fk_household_barangay
  patients |o--o{ households : fk_household_head
  medicine_batches |o--o{ inventory_transactions : fk_txn_batch
  medicines ||--o{ inventory_transactions : fk_txn_med
  users |o--o{ inventory_transactions : fk_txn_user
  users |o--o{ medicine_batches : fk_batch_created_by
  medicines ||--o{ medicine_batches : fk_batch_med
  medicine_batches ||--o{ medicine_dispensations : fk_disp_batch
  prescription_items ||--o{ medicine_dispensations : fk_disp_item
  users ||--o{ medicine_dispensations : fk_disp_user
  users ||--o{ notifications : fk_notif_user
  users |o--o{ patients : fk_patient_created_by
  family_units |o--o{ patients : fk_patient_family_unit
  households |o--o{ patients : fk_patient_household
  users |o--o| patients : fk_patient_user
  medicines |o--o{ prescription_items : fk_rxi_med
  prescriptions ||--o{ prescription_items : fk_rxi_rx
  consultations ||--o{ prescriptions : fk_rx_consult
  users ||--o{ prescriptions : fk_rx_doctor
  patients ||--o{ prescriptions : fk_rx_patient
  consultations ||--o{ referrals : fk_ref_consult
  users |o--o{ referrals : fk_ref_created_by
  patients ||--o{ referrals : fk_ref_patient
  barangays |o--o{ residents : fk_resident_barangay
  family_units |o--o{ residents : fk_resident_family
  households |o--o{ residents : fk_resident_household
  patients ||--o| residents : fk_resident_patient
  users ||--o| residents : fk_resident_user
  users ||--o| staff_profiles : fk_staff_user
  users |o--o{ users : fk_users_created_by
  roles ||--o{ users : fk_users_role
  appointments ||--o| visits : fk_visit_appt
  users |o--o{ visits : fk_visit_doctor
  users |o--o{ visits : fk_visit_nurse
  patients ||--o{ visits : fk_visit_patient
  patients ||--o{ vital_signs : fk_vs_patient
  users ||--o{ vital_signs : fk_vs_user
  visits ||--o{ vital_signs : fk_vs_visit
```

## Table index

| Table | Columns | Primary key |
| --- | ---: | --- |
| `announcements` | 8 | `id` |
| `appointment_history` | 7 | `id` |
| `appointments` | 18 | `id` |
| `audit_logs` | 8 | `id` |
| `barangays` | 6 | `id` |
| `closures` | 7 | `id` |
| `consultation_amendments` | 6 | `id` |
| `consultations` | 17 | `id` |
| `contact_requests` | 7 | `id` |
| `diagnoses` | 5 | `id` |
| `family_units` | 4 | `id` |
| `follow_ups` | 8 | `id` |
| `health_services` | 10 | `id` |
| `households` | 8 | `id` |
| `inventory_transactions` | 10 | `id` |
| `medicine_batches` | 10 | `id` |
| `medicine_dispensations` | 6 | `id` |
| `medicines` | 10 | `id` |
| `notifications` | 7 | `id` |
| `otp_verifications` | 9 | `id` |
| `patients` | 37 | `id` |
| `prescription_items` | 11 | `id` |
| `prescriptions` | 6 | `id` |
| `rate_limits` | 3 | `id` |
| `referrals` | 8 | `id` |
| `residents` | 28 | `id` |
| `roles` | 3 | `id` |
| `schedules` | 7 | `id` |
| `sms_outbox` | 7 | `id` |
| `staff_profiles` | 4 | `user_id` |
| `system_settings` | 2 | `setting_key` |
| `users` | 18 | `id` |
| `visits` | 11 | `id` |
| `vital_signs` | 17 | `id` |
