-- LOCAL XAMPP DEMO DATA ONLY.
-- Do not import this file into a production or real-patient database.
-- Import database/cura.sql first. All patient names and records below are synthetic.
USE cura;

INSERT IGNORE INTO patients
    (patient_code, first_name, last_name, birth_date, sex, address, purok, barangay)
SELECT
    CONCAT('DEMO-P', LPAD(n, 3, '0')),
    'Demo',
    CONCAT('Patient ', LPAD(n, 2, '0')),
    DATE_SUB(CURDATE(), INTERVAL MOD(n * 13, 80) YEAR),
    IF(MOD(n, 2) = 0, 'female', 'male'),
    CONCAT('Sample address ', LPAD(n, 2, '0')),
    CONCAT('Purok ', MOD(n - 1, 8) + 1),
    'Sample Barangay'
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
    ) AS tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) AS units
) AS sample_numbers
WHERE n <= 30;

INSERT IGNORE INTO medicines
    (name, generic_name, strength, form, unit, reorder_level)
VALUES
    ('Ibuprofen', 'Ibuprofen', '200 mg', 'Tablet', 'tablet', 40),
    ('Metformin', 'Metformin hydrochloride', '500 mg', 'Tablet', 'tablet', 50),
    ('Omeprazole', 'Omeprazole', '20 mg', 'Capsule', 'capsule', 30),
    ('Zinc Sulfate', 'Zinc sulfate', '20 mg', 'Dispersible tablet', 'tablet', 40),
    ('Vitamin A', 'Retinol', '100000 IU', 'Capsule', 'capsule', 30),
    ('Multivitamins', 'Multivitamins', '120 ml', 'Syrup', 'bottle', 20),
    ('Mupirocin', 'Mupirocin', '2%', 'Ointment', 'tube', 10),
    ('Hydrocortisone', 'Hydrocortisone', '1%', 'Cream', 'tube', 10),
    ('Dextromethorphan', 'Dextromethorphan hydrobromide', '15 mg/5 ml', 'Syrup', 'bottle', 10),
    ('Chlorphenamine', 'Chlorphenamine maleate', '4 mg', 'Tablet', 'tablet', 30),
    ('Co-trimoxazole', 'Sulfamethoxazole / trimethoprim', '400 mg / 80 mg', 'Tablet', 'tablet', 30),
    ('Oral Contraceptive', 'Levonorgestrel / ethinylestradiol', '0.15 mg / 0.03 mg', 'Tablet', 'pack', 30);

INSERT IGNORE INTO medicine_batches
    (medicine_id, batch_no, expiry_date, qty_received, qty_available, supplier, date_received)
SELECT m.id, sample.batch_no, DATE_ADD(CURDATE(), INTERVAL sample.expiry_days DAY),
       sample.qty_received, sample.qty_available, 'Local demo stock', CURDATE()
FROM (
    SELECT 'Ibuprofen' AS name, '200 mg' AS strength, 'DEMO-IBU-01' AS batch_no, 240 AS expiry_days, 80 AS qty_received, 12 AS qty_available
    UNION ALL SELECT 'Metformin', '500 mg', 'DEMO-MET-01', 300, 240, 240
    UNION ALL SELECT 'Omeprazole', '20 mg', 'DEMO-OME-01', 210, 0, 0
    UNION ALL SELECT 'Zinc Sulfate', '20 mg', 'DEMO-ZIN-01', 18, 80, 80
    UNION ALL SELECT 'Vitamin A', '100000 IU', 'DEMO-VITA-01', 190, 45, 45
    UNION ALL SELECT 'Multivitamins', '120 ml', 'DEMO-MULTI-01', 155, 25, 25
    UNION ALL SELECT 'Mupirocin', '2%', 'DEMO-MUP-01', 130, 18, 18
    UNION ALL SELECT 'Hydrocortisone', '1%', 'DEMO-HYD-01', 170, 6, 6
    UNION ALL SELECT 'Dextromethorphan', '15 mg/5 ml', 'DEMO-DEX-01', 200, 40, 40
    UNION ALL SELECT 'Chlorphenamine', '4 mg', 'DEMO-CHL-01', 185, 55, 55
    UNION ALL SELECT 'Co-trimoxazole', '400 mg / 80 mg', 'DEMO-COT-01', 160, 35, 35
    UNION ALL SELECT 'Oral Contraceptive', '0.15 mg / 0.03 mg', 'DEMO-OC-01', 220, 50, 50
) AS sample
JOIN medicines m ON m.name = sample.name AND m.strength = sample.strength;

INSERT IGNORE INTO appointments
    (appt_code, patient_id, service_id, appt_date, appt_time, reason, status, source)
SELECT
    CONCAT('DEMO-A', LPAD(sample.n, 4, '0')),
    p.id,
    s.id,
    CASE
        WHEN sample.n <= 8 THEN DATE_ADD(CURDATE(), INTERVAL sample.n DAY)
        ELSE DATE_SUB(CURDATE(), INTERVAL MOD(sample.n * 17, 330) DAY)
    END,
    SEC_TO_TIME(28800 + MOD(sample.n, 18) * 1800),
    'Dashboard demonstration appointment',
    CASE
        WHEN sample.n <= 8 THEN IF(MOD(sample.n, 2) = 0, 'confirmed', 'pending')
        WHEN MOD(sample.n, 9) = 0 THEN 'cancelled'
        WHEN MOD(sample.n, 11) = 0 THEN 'no_show'
        WHEN MOD(sample.n, 7) = 0 THEN 'confirmed'
        ELSE 'completed'
    END,
    'staff'
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
    ) AS tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) AS units
) AS sample
JOIN patients p ON p.patient_code = CONCAT('DEMO-P', LPAD(MOD(sample.n - 1, 30) + 1, 3, '0'))
JOIN health_services s ON s.id = (
    SELECT id FROM health_services WHERE is_active = 1 ORDER BY id LIMIT 1
)
WHERE sample.n <= 50;

INSERT IGNORE INTO visits
    (patient_id, appointment_id, visit_date, queue_no, priority, arrived_at, completed_at)
SELECT
    a.patient_id,
    a.id,
    a.appt_date,
    30000 + MOD(a.id, 30000),
    'normal',
    TIMESTAMP(a.appt_date, a.appt_time),
    DATE_ADD(TIMESTAMP(a.appt_date, a.appt_time), INTERVAL 20 MINUTE)
FROM appointments a
WHERE a.appt_code LIKE 'DEMO-A%'
  AND a.status = 'completed'
  AND a.appt_date < CURDATE()
  AND NOT EXISTS (SELECT 1 FROM visits v WHERE v.appointment_id = a.id);

INSERT INTO inventory_transactions (medicine_id, batch_id, type, quantity, note)
SELECT b.medicine_id, b.id, 'receive', b.qty_received, 'Local dashboard demo opening stock'
FROM medicine_batches b
WHERE b.batch_no LIKE 'DEMO-%'
  AND b.qty_received > 0
  AND NOT EXISTS (SELECT 1 FROM inventory_transactions t WHERE t.batch_id = b.id);

INSERT INTO audit_logs (action, entity, details)
SELECT sample.action, 'system', sample.details
FROM (
    SELECT 'demo_sample_data_loaded' AS action, 'Local-only synthetic dashboard dataset imported.' AS details
    UNION ALL SELECT 'demo_patients_loaded', 'Synthetic patient profiles imported for local dashboard testing.'
    UNION ALL SELECT 'demo_appointments_loaded', 'Synthetic appointment and visit records imported for local dashboard testing.'
    UNION ALL SELECT 'demo_inventory_loaded', 'Synthetic medicine inventory imported for local dashboard testing.'
) AS sample
WHERE NOT EXISTS (
    SELECT 1 FROM audit_logs a WHERE a.action = sample.action AND a.entity = 'system' AND a.details = sample.details
);
