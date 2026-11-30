-- Add resident registration data without changing existing patient workflows.
USE cura;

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

INSERT INTO residents (
  patient_id, user_id, household_id, family_unit_id, first_name, middle_initial, last_name, suffix,
  mobile, email, barangay_id, purok_sitio, street_landmark, household_code, living_situation,
  household_role, relation_to_head, stay_duration, families_count, family_label, household_head_name,
  own_family_with_you, own_family_count, place_manager, other_living
)
SELECT
  p.id, p.user_id, p.household_id, p.family_unit_id, p.first_name, NULLIF(LEFT(p.middle_name, 1), ''),
  p.last_name, p.suffix, p.mobile, p.email, b.id, p.purok, p.address, h.household_code,
  COALESCE(p.living_situation, 'other'), p.household_role, p.relation_to_head, p.stay_duration,
  h.families_count, f.label, p.household_head_name, p.own_family_with_you, p.own_family_count,
  p.place_manager, p.other_living
FROM patients p
LEFT JOIN households h ON h.id = p.household_id
LEFT JOIN family_units f ON f.id = p.family_unit_id
LEFT JOIN barangays b ON b.name = p.barangay AND b.city = 'Zamboanga City'
WHERE p.user_id IS NOT NULL
ON DUPLICATE KEY UPDATE patient_id = VALUES(patient_id);
