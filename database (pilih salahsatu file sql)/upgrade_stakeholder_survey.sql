-- Additive schema for stakeholder surveys. Apply manually after backing up the target database.
-- This file is not run automatically by the application.

CREATE TABLE IF NOT EXISTS `stakeholder_surveys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tahun_id` int(11) NOT NULL,
  `report_type` enum('MIDTERM','FINAL') NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` enum('Y','N') NOT NULL DEFAULT 'N',
  `is_mandatory` enum('Y','N') NOT NULL DEFAULT 'N',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stakeholder_survey_year_type` (`tahun_id`,`report_type`),
  KEY `idx_stakeholder_survey_period` (`is_active`,`start_date`,`end_date`),
  CONSTRAINT `fk_stakeholder_survey_year` FOREIGN KEY (`tahun_id`) REFERENCES `tahun` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stakeholder_survey_creator` FOREIGN KEY (`created_by`) REFERENCES `m_admin` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `survey_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `question_indonesian` text NULL,
  `comment_prompt` text NULL,
  `comment_prompt_indonesian` text NULL,
  `question_type` enum('RATING','RADIO','CHECKBOX','ESSAY','RATING_MATRIX') NOT NULL,
  `is_required` enum('Y','N') NOT NULL DEFAULT 'N',
  `max_length` int(11) DEFAULT NULL,
  `min_choices` int(11) DEFAULT NULL,
  `max_choices` int(11) DEFAULT NULL,
  `is_ranked` enum('Y','N') NOT NULL DEFAULT 'N',
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `is_active` enum('Y','N') NOT NULL DEFAULT 'Y',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_stakeholder_question_survey_order` (`survey_id`,`sort_order`,`id`),
  CONSTRAINT `fk_stakeholder_question_survey` FOREIGN KEY (`survey_id`) REFERENCES `stakeholder_surveys` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_question_options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `option_label` varchar(255) NOT NULL,
  `option_label_indonesian` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_stakeholder_option_question_order` (`question_id`,`sort_order`,`id`),
  CONSTRAINT `fk_stakeholder_option_question` FOREIGN KEY (`question_id`) REFERENCES `stakeholder_survey_questions` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_question_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `item_label` varchar(255) NOT NULL,
  `item_label_indonesian` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_stakeholder_item_question_order` (`question_id`,`sort_order`,`id`),
  CONSTRAINT `fk_stakeholder_item_question` FOREIGN KEY (`question_id`) REFERENCES `stakeholder_survey_questions` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_question_classes` (
  `question_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  PRIMARY KEY (`question_id`,`class_id`),
  KEY `idx_stakeholder_question_class` (`class_id`),
  CONSTRAINT `fk_stakeholder_question_class_question` FOREIGN KEY (`question_id`) REFERENCES `stakeholder_survey_questions` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_stakeholder_question_class_class` FOREIGN KEY (`class_id`) REFERENCES `m_kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_responses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `survey_id` int(11) NOT NULL,
  `report_type` enum('MIDTERM','FINAL') NOT NULL,
  `semester` tinyint(1) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `tahun_id` int(11) NOT NULL,
  `response_snapshot` longtext NULL,
  `status` enum('DRAFT','COMPLETED') NOT NULL DEFAULT 'COMPLETED',
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stakeholder_response_student` (`survey_id`,`student_id`),
  KEY `idx_stakeholder_response_status_time` (`survey_id`,`status`,`submitted_at`),
  KEY `idx_stakeholder_response_class` (`class_id`),
  CONSTRAINT `fk_stakeholder_response_survey` FOREIGN KEY (`survey_id`) REFERENCES `stakeholder_surveys` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stakeholder_response_account` FOREIGN KEY (`parent_id`) REFERENCES `m_admin` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stakeholder_response_student` FOREIGN KEY (`student_id`) REFERENCES `m_siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_stakeholder_response_class` FOREIGN KEY (`class_id`) REFERENCES `m_kelas` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_stakeholder_response_year` FOREIGN KEY (`tahun_id`) REFERENCES `tahun` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `response_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer` longtext NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stakeholder_answer_question` (`response_id`,`question_id`),
  KEY `idx_stakeholder_answer_question` (`question_id`),
  CONSTRAINT `fk_stakeholder_answer_response` FOREIGN KEY (`response_id`) REFERENCES `stakeholder_survey_responses` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_stakeholder_answer_question` FOREIGN KEY (`question_id`) REFERENCES `stakeholder_survey_questions` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stakeholder_survey_matrix_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `response_id` int(11) NOT NULL,
  `question_item_id` int(11) NOT NULL,
  `rating_value` tinyint(3) unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stakeholder_matrix_answer_item` (`response_id`,`question_item_id`),
  KEY `idx_stakeholder_matrix_item` (`question_item_id`),
  CONSTRAINT `fk_stakeholder_matrix_response` FOREIGN KEY (`response_id`) REFERENCES `stakeholder_survey_responses` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_stakeholder_matrix_item` FOREIGN KEY (`question_item_id`) REFERENCES `stakeholder_survey_question_items` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @stakeholder_snapshot_migration = IF(
  EXISTS(
    SELECT 1
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'stakeholder_survey_responses'
      AND COLUMN_NAME = 'response_snapshot'
  ),
  'SELECT 1',
  'ALTER TABLE `stakeholder_survey_responses` ADD COLUMN `response_snapshot` LONGTEXT NULL AFTER `tahun_id`'
);
PREPARE stakeholder_snapshot_statement FROM @stakeholder_snapshot_migration;
EXECUTE stakeholder_snapshot_statement;
DEALLOCATE PREPARE stakeholder_snapshot_statement;
