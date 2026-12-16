# CURA database validation

## Deliverables and source files

- `cura.sql` is the original SQL schema and seed-data script. It was left unchanged.
- `cura_fixed.sql` is the corrected import script.
- `cura_erd.html` was not present anywhere in the workspace, so an original ERD could not be compared. `cura_erd_fixed.html` is a new key-focused ERD based on the corrected SQL.

## Findings and changes

- Confirmed 34 distinct tables in the original SQL and retained all 34 in the corrected copy. The original columns and their declared types were preserved.
- The original declared 40 foreign keys. The corrected copy defines 60, adding explicit constraints for existing ID columns with clear targets (for example audit/user, appointment creator/rescheduling, visit staff, and household/family links). No source foreign keys were removed.
- Deferred the two patient-to-household/family-unit constraints until the referenced tables exist. This resolves the circular table dependencies without disabling `FOREIGN_KEY_CHECKS`.
- Removed two redundant prefix indexes: `barangays.idx_barangay_name` is covered by `uq_barangay_city`, and `appointments.idx_appt_patient` is covered by the leading `patient_id` column in `uq_patient_active_slot`.
- Confirmed unique FK constraint names, primary keys on all 34 tables, and no missing FK targets or local/referenced column-type mismatches.
- Every table definition uses InnoDB and `utf8mb4` with `utf8mb4_unicode_ci`. The SQL uses quoted identifiers, and the 32 `AUTO_INCREMENT` columns are primary keys.
- The corrected script contains no `DROP`, `TRUNCATE`, or `FOREIGN_KEY_CHECKS = 0` command. It uses `CREATE DATABASE/TABLE IF NOT EXISTS`; this does not migrate or repair pre-existing tables.

## Validation performed

- Found the installed XAMPP server: **MariaDB 10.4.32**. A MariaDB server was already running, so the earlier schema import test used a disposable instance and did not modify the existing database.
- Initialized a disposable MariaDB 10.4.32 instance in a temporary directory, executed `cura_fixed.sql`, verified the schema counts, then stopped the temporary server and removed its temporary files.
- Import completed without SQL errors. The test database contained 34 base tables, 60 foreign keys, 5 seeded roles, 7 schedules, and 11 health services.
- A structural check against the original and corrected files found no removed source tables or columns, missing primary keys, broken FK references, or FK type mismatches.
- The SQL creates MySQL-compatible InnoDB tables and uses syntax accepted by MariaDB 10.4.32. A MySQL 8 server was not available for runtime testing.
- Workbench 26.10.0.1 previously reported error 1193, `Unknown system variable 'explain_json_format_version'`, during MariaDB introspection. MariaDB 10.4.32 does not provide that variable. In the latest observed Workbench session, a query against the existing `cura` schema returned 34 table names, although the schema navigator still showed no schemas; full Reverse Engineer compatibility remains unverified. This is a Workbench/MariaDB client-server compatibility issue, not an error in the schema script.
- A pre-migration inspection of the existing `cura` database found 34 tables, 34 primary keys, 37 foreign keys, all tables using InnoDB and `utf8mb4_unicode_ci`, and no FK column-type mismatches. The live schema is not identical to the corrected script's 60-FK definition; do not import the fresh-database script over it.

## Remaining limitations

- **Use this script only for a new, empty `cura` database.** It is not a migration script for an existing database. `CREATE TABLE IF NOT EXISTS` leaves pre-existing table definitions untouched, and the deferred `ALTER TABLE` constraints can fail if already present. Back up any existing database and use explicit migrations rather than importing this file over it.
- To use Workbench, connect it to a MySQL Server version supported by that Workbench build. To use the bundled XAMPP MariaDB 10.4.32, import/run the script through XAMPP phpMyAdmin instead; Workbench is currently requesting a MySQL-only system variable that MariaDB does not provide.
- `barangays.health_center_id` has no matching health-center table in the supplied schema. No FK was invented.
- `audit_logs.entity_id` and `inventory_transactions.ref_id` are polymorphic IDs; their target depends on `entity` or `ref_type`, so they are not modeled as ordinary foreign keys.
- Several clinical tables independently reference both a patient and a visit/appointment/consultation. The current schema does not enforce that these IDs all identify the same patient. Enforcing that requires a confirmed data-model rule and additional keys/constraints; it was not added speculatively.
- The ERD groups entities and shows each enforced FK as a link to its target. It omits non-key field-by-field detail for readability; the SQL file remains authoritative for full columns and referential actions.

## Current local database state (2026-12-16)

- The existing `cura` database was backed up before changes to `cura_backup_20261216_0940.sql` in the project root (69,787 bytes). `mysqldump` exited successfully.
- The live server is XAMPP MariaDB 10.4.32 on port 3306. `mysql.exe` accepted `root` without a password; no password was printed or stored.
- `cura_fixed.sql` was not imported. It explicitly requires an empty database, and its unconditional `ALTER TABLE ... ADD CONSTRAINT` is not safe to rerun against an existing schema.
- A read-only structural comparison found all 34 expected tables, all 333 expected columns, matching primary keys, and no column type/nullability/AUTO_INCREMENT mismatches.
- The database initially had 37 foreign keys. After checking types and orphan rows, 21 missing constraints with no orphan rows were added. It now has 58 foreign keys. Two intended constraints remain blocked by existing orphan references: `audit_logs.user_id` has 40 rows without matching users, and `family_units.household_id` has 40 rows without matching households. No user/clinical row values were inspected or changed; only metadata, aggregate counts, and barangay seed names were read. Resolving the two relationships requires deciding how to repair the orphan references.
- Post-migration query results: 34 tables (PASS), 58 foreign keys (FAIL; 60 expected), 94 barangays (FAIL; 93 expected), 11 health services (PASS), 5 roles (PASS), and 0 FK column-type mismatches (PASS). The seed file has 93 barangay entries; the existing database has one expected seed name missing and two additional names. No barangay rows were inserted or deleted.
- The project `.env` already points to `127.0.0.1:3306`, database `cura`, user `root`; `config/config.php` uses `utf8mb4`. A temporary PHP PDO check returned `roles_count=5` and was deleted.
- The source project is in `C:\Users\loret\OneDrive\Documents\cura`; an XAMPP-served copy is present at `C:\xampp\htdocs\cura`. The home, login, installation-check, and first-time setup routes returned HTTP 200 at `http://localhost/cura`. The installation check passed all 8 checks.
- The existing database has 4 user accounts and 0 users assigned the `super_admin` role. The first Super Admin can be created at `/cura/setup.php`.
- A schema-only snapshot was created at `database/cura_existing_schema.sql` for offline Workbench import. It contains 34 `CREATE TABLE` definitions and 58 foreign keys, with no row data, `DROP TABLE`, or `INSERT` statements.
- The live database remains at 34 tables and 58 foreign keys. There are 0 FK column-type mismatches. The expected seed counts differ: 94 barangays are present (93 expected), 11 health services, and 5 roles. The two missing foreign keys remain blocked by 40 orphan references each in `audit_logs.user_id` and `family_units.household_id`; no orphan rows were changed.
- Web/application validation: `tests/register_login_test.php` passed 15/15 checks; `tests/smoke_test.php` passed 9/9 checks; PHP syntax passed for 47 files; JavaScript syntax passed for 6 files. The live install check passed 8/8. Aggregate counts for users, patients, residents, households, family units, appointments, history, OTP verifications, and audit logs returned to their pre-test values. The registration test cleanup was corrected to remove only its own temporary audit and family-unit rows.
- No user email addresses, password hashes, or passwords were retrieved. Existing passwords are stored as hashes and cannot be recovered; 0 Super Admin accounts exist, and the first one must be created through `/cura/setup.php`.
- Workbench 26.10.0.1 still has the MariaDB introspection compatibility issue described above. No separate MySQL Server was found, so full live reverse engineering and a Workbench `.mwb`/blue PNG were not completed.
