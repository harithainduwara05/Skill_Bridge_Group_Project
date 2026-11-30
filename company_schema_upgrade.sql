-- Optional upgrade for an EXISTING SkillBridge database (not needed for a fresh dump import).
-- Back up the database before running. Check for duplicates first:
-- SELECT application_id, COUNT(*) FROM internship_interviews GROUP BY application_id HAVING COUNT(*) > 1;
-- Stop if that query returns any rows. Never delete records to make this migration pass.
-- Execute with the mysql/mariadb client without --force, so any error stops the script.
USE `skillbridge_db`;

-- Ensure one interview per application before other schema changes.
SET @ddl = IF(EXISTS (
  SELECT INDEX_NAME FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND NON_UNIQUE = 0
  GROUP BY INDEX_NAME HAVING COUNT(*) = 1 AND MIN(COLUMN_NAME) = 'application_id'
), 'SELECT 1', 'ALTER TABLE `internship_interviews` ADD UNIQUE INDEX `uq_interview_application` (`application_id`)');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internships' AND COLUMN_NAME = 'status'),
  'SELECT 1', 'ALTER TABLE `internships` ADD COLUMN `status` varchar(50) NOT NULL DEFAULT ''Active''');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_applications' AND COLUMN_NAME = 'disqualification_reason'),
  'SELECT 1', 'ALTER TABLE `internship_applications` ADD COLUMN `disqualification_reason` text DEFAULT NULL');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND COLUMN_NAME = 'hire_start_date'),
  'SELECT 1', 'ALTER TABLE `internship_interviews` ADD COLUMN `hire_start_date` date DEFAULT NULL');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND COLUMN_NAME = 'hire_stipend'),
  'SELECT 1', 'ALTER TABLE `internship_interviews` ADD COLUMN `hire_stipend` varchar(100) DEFAULT NULL');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND COLUMN_NAME = 'hire_note'),
  'SELECT 1', 'ALTER TABLE `internship_interviews` ADD COLUMN `hire_note` text DEFAULT NULL');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND COLUMN_NAME = 'disqualification_category'),
  'SELECT 1', 'ALTER TABLE `internship_interviews` ADD COLUMN `disqualification_category` varchar(100) DEFAULT NULL');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND COLUMN_NAME = 'disqualification_feedback'),
  'SELECT 1', 'ALTER TABLE `internship_interviews` ADD COLUMN `disqualification_feedback` text DEFAULT NULL');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

SET @ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'internship_interviews' AND COLUMN_NAME = 'updated_at'),
  'SELECT 1', 'ALTER TABLE `internship_interviews` ADD COLUMN `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
PREPARE company_ddl FROM @ddl;
EXECUTE company_ddl;
DEALLOCATE PREPARE company_ddl;

-- Existing columns are retained, not redefined.
-- Verify column types and index after running.
