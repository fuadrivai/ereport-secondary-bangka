-- Add optional essay follow-ups to radio questions.
-- Apply after upgrade_stakeholder_survey.sql and back up the target database first.
-- This migration is additive and is not run automatically by the application.

SET @stakeholder_radio_comment_required_migration = IF(
  EXISTS(
    SELECT 1
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'stakeholder_survey_questions'
      AND COLUMN_NAME = 'comment_required'
  ),
  'SELECT 1',
  'ALTER TABLE `stakeholder_survey_questions` ADD COLUMN `comment_required` enum(''Y'',''N'') NOT NULL DEFAULT ''N'' AFTER `comment_prompt_indonesian`'
);
PREPARE stakeholder_radio_comment_required_statement FROM @stakeholder_radio_comment_required_migration;
EXECUTE stakeholder_radio_comment_required_statement;
DEALLOCATE PREPARE stakeholder_radio_comment_required_statement;

SET @stakeholder_radio_comment_answer_migration = IF(
  EXISTS(
    SELECT 1
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'stakeholder_survey_answers'
      AND COLUMN_NAME = 'comment'
  ),
  'SELECT 1',
  'ALTER TABLE `stakeholder_survey_answers` ADD COLUMN `comment` longtext NULL AFTER `answer`'
);
PREPARE stakeholder_radio_comment_answer_statement FROM @stakeholder_radio_comment_answer_migration;
EXECUTE stakeholder_radio_comment_answer_statement;
DEALLOCATE PREPARE stakeholder_radio_comment_answer_statement;
