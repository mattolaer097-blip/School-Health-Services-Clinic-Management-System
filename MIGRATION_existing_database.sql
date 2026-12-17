-- BACK UP school_clinic_db before running this migration.
-- Run only if your current clinic_visits table has `id` and `complaint`
-- and does NOT already have `visit_id` and `symptoms`.
USE school_clinic_db;
ALTER TABLE clinic_visits
  CHANGE COLUMN id visit_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  CHANGE COLUMN complaint symptoms VARCHAR(255) NOT NULL;
-- If your table already has visit_id/symptoms, DO NOT run the ALTER above.
-- If notes is missing and the updated visit_form.php is used, add it:
-- ALTER TABLE clinic_visits ADD COLUMN notes TEXT NULL;
