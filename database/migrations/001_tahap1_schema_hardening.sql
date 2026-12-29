-- ============================================================================
-- SORAIWEB - MIGRATION 001: TAHAP 1 SCHEMA HARDENING
-- Target: Existing `soraiweb_erd` MySQL 8.0+ database (backup DB before run!)
-- Safe: Adds missing table, columns, FKs, and CHECK constraints only.
-- ============================================================================

USE `soraiweb_erd`;

-- ----------------------------------------------------------------------------
-- 1. Helper: Add column / FK / check cleanly only when absent
-- ----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS `sp_soraiweb_mig001`;
DELIMITER $$
CREATE PROCEDURE `sp_soraiweb_mig001`()
BEGIN
  -- 1a. Missing columns on existing tables
  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'base_salary') THEN
    ALTER TABLE `employees` ADD COLUMN `base_salary` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `employment_type`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employees' AND column_name = 'updated_at') THEN
    ALTER TABLE `employees` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'communications' AND column_name = 'client_contact_id') THEN
    ALTER TABLE `communications` ADD COLUMN `client_contact_id` BIGINT UNSIGNED DEFAULT NULL AFTER `client_id`,
      ADD KEY `idx_comm_contact` (`client_contact_id`),
      ADD CONSTRAINT `fk_comm_contact` FOREIGN KEY (`client_contact_id`) REFERENCES `client_contacts` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'documents' AND column_name = 'version') THEN
    ALTER TABLE `documents` ADD COLUMN `version` VARCHAR(30) NOT NULL DEFAULT '1.0' AFTER `document_number`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'documents' AND column_name = 'summary') THEN
    ALTER TABLE `documents` ADD COLUMN `summary` TEXT DEFAULT NULL AFTER `version`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'documents' AND column_name = 'status') THEN
    ALTER TABLE `documents` ADD COLUMN `status` ENUM('draft','active','superseded','archived') NOT NULL DEFAULT 'active' AFTER `expiry_date`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'documents' AND column_name = 'updated_at') THEN
    ALTER TABLE `documents` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'contracts' AND column_name = 'document_id') THEN
    ALTER TABLE `contracts` ADD COLUMN `document_id` BIGINT UNSIGNED DEFAULT NULL AFTER `proposal_id`,
      ADD KEY `idx_contracts_document` (`document_id`),
      ADD CONSTRAINT `fk_contracts_document` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'progress_percent') THEN
    ALTER TABLE `projects` ADD COLUMN `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `priority`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'project_tasks' AND column_name = 'updated_at') THEN
    ALTER TABLE `project_tasks` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'bills' AND column_name = 'project_id') THEN
    ALTER TABLE `bills` ADD COLUMN `project_id` BIGINT UNSIGNED DEFAULT NULL AFTER `vendor_id`,
      ADD KEY `idx_bills_project` (`project_id`),
      ADD CONSTRAINT `fk_bills_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'budgets' AND column_name = 'category_id') THEN
    ALTER TABLE `budgets` ADD COLUMN `category_id` BIGINT UNSIGNED DEFAULT NULL AFTER `id`,
      ADD KEY `idx_budgets_category` (`category_id`),
      ADD CONSTRAINT `fk_budgets_category` FOREIGN KEY (`category_id`) REFERENCES `transaction_categories` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'budgets' AND column_name = 'project_id') THEN
    ALTER TABLE `budgets` ADD COLUMN `project_id` BIGINT UNSIGNED DEFAULT NULL AFTER `category_id`,
      ADD KEY `idx_budgets_project` (`project_id`),
      ADD CONSTRAINT `fk_budgets_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'payroll' AND column_name = 'created_at') THEN
    ALTER TABLE `payroll` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `notes`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'company_profile' AND column_name = 'tagline') THEN
    ALTER TABLE `company_profile` ADD COLUMN `tagline` VARCHAR(200) DEFAULT NULL AFTER `brand_name`;
  END IF;

  -- 1b. Widen project_evaluations.score from DECIMAL(4,2) to DECIMAL(5,2) for 0..100 scale
  ALTER TABLE `project_evaluations` MODIFY COLUMN `score` DECIMAL(5,2) DEFAULT NULL;

  -- 1c. Four missing transaction_id FKs
  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'payments' AND constraint_name = 'fk_payments_transaction') THEN
    ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'bill_payments' AND constraint_name = 'fk_bill_payments_transaction') THEN
    ALTER TABLE `bill_payments` ADD CONSTRAINT `fk_bill_payments_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'payroll_payments' AND constraint_name = 'fk_payroll_payment_transaction') THEN
    ALTER TABLE `payroll_payments` ADD CONSTRAINT `fk_payroll_payment_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'profit_distributions' AND constraint_name = 'fk_distribution_transaction') THEN
    ALTER TABLE `profit_distributions` ADD CONSTRAINT `fk_distribution_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL;
  END IF;

  -- 1d. Restored CHECK constraints (idempotent)
  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'employees' AND constraint_name = 'chk_employees_base_salary') THEN
    ALTER TABLE `employees` ADD CONSTRAINT `chk_employees_base_salary` CHECK (`base_salary` >= 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'founder_ownership' AND constraint_name = 'chk_ownership_percent') THEN
    ALTER TABLE `founder_ownership` ADD CONSTRAINT `chk_ownership_percent` CHECK (`ownership_percent` > 0 AND `ownership_percent` <= 100);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'founder_ownership' AND constraint_name = 'chk_ownership_dates') THEN
    ALTER TABLE `founder_ownership` ADD CONSTRAINT `chk_ownership_dates` CHECK (`effective_until` IS NULL OR `effective_until` >= `effective_from`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'transactions' AND constraint_name = 'chk_transactions_amount') THEN
    ALTER TABLE `transactions` ADD CONSTRAINT `chk_transactions_amount` CHECK (`amount` > 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'founder_capital' AND constraint_name = 'chk_capital_amount') THEN
    ALTER TABLE `founder_capital` ADD CONSTRAINT `chk_capital_amount` CHECK (`amount` > 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'payroll' AND constraint_name = 'chk_payroll_period') THEN
    ALTER TABLE `payroll` ADD CONSTRAINT `chk_payroll_period` CHECK (`period_end` >= `period_start`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'payroll_details' AND constraint_name = 'chk_payroll_details_amounts') THEN
    ALTER TABLE `payroll_details` ADD CONSTRAINT `chk_payroll_details_amounts` CHECK (`base_salary` >= 0 AND `bonus` >= 0 AND `deduction` >= 0 AND `net_salary` >= 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'payroll_payments' AND constraint_name = 'chk_payroll_payment_amount') THEN
    ALTER TABLE `payroll_payments` ADD CONSTRAINT `chk_payroll_payment_amount` CHECK (`amount` > 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'profit_distributions' AND constraint_name = 'chk_distribution_valid') THEN
    ALTER TABLE `profit_distributions` ADD CONSTRAINT `chk_distribution_valid` CHECK (`amount` > 0 AND `period_end` >= `period_start`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'company_reserve_allocations' AND constraint_name = 'chk_reserve_valid') THEN
    ALTER TABLE `company_reserve_allocations` ADD CONSTRAINT `chk_reserve_valid` CHECK (`amount` > 0 AND `period_end` >= `period_start`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'bills' AND constraint_name = 'chk_bills_total') THEN
    ALTER TABLE `bills` ADD CONSTRAINT `chk_bills_total` CHECK (`total` >= 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'bill_payments' AND constraint_name = 'chk_bill_payments_amount') THEN
    ALTER TABLE `bill_payments` ADD CONSTRAINT `chk_bill_payments_amount` CHECK (`amount` > 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'payments' AND constraint_name = 'chk_payments_amount') THEN
    ALTER TABLE `payments` ADD CONSTRAINT `chk_payments_amount` CHECK (`amount` > 0);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'budgets' AND constraint_name = 'chk_budgets_valid') THEN
    ALTER TABLE `budgets` ADD CONSTRAINT `chk_budgets_valid` CHECK (`amount` > 0 AND `period_end` >= `period_start`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'projects' AND constraint_name = 'chk_projects_valid') THEN
    ALTER TABLE `projects` ADD CONSTRAINT `chk_projects_valid` CHECK (`budget` >= 0 AND `progress_percent` <= 100);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'project_evaluations' AND constraint_name = 'chk_evaluations_score') THEN
    ALTER TABLE `project_evaluations` ADD CONSTRAINT `chk_evaluations_score` CHECK (`score` IS NULL OR (`score` >= 0 AND `score` <= 100));
  END IF;
END$$
DELIMITER ;

CALL `sp_soraiweb_mig001`();
DROP PROCEDURE IF EXISTS `sp_soraiweb_mig001`;

-- ----------------------------------------------------------------------------
-- 2. New table: client_feedbacks (Modul Layanan Klien & CRM)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `client_feedbacks` (
  `id`                BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `client_id`         BIGINT UNSIGNED  NOT NULL,
  `project_id`        BIGINT UNSIGNED  DEFAULT NULL,
  `client_contact_id` BIGINT UNSIGNED  DEFAULT NULL,
  `handled_by`        BIGINT UNSIGNED  DEFAULT NULL,
  `feedback_type`     ENUM('feedback','complaint','testimonial') NOT NULL DEFAULT 'feedback',
  `rating`            TINYINT UNSIGNED DEFAULT NULL,
  `subject`           VARCHAR(180)     NOT NULL,
  `message`           TEXT             NOT NULL,
  `status`            ENUM('open','in_review','resolved','closed') NOT NULL DEFAULT 'open',
  `resolution_notes`  TEXT             DEFAULT NULL,
  `submitted_at`      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at`       DATETIME         DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_feedbacks_client_status` (`client_id`, `status`),
  KEY `idx_feedbacks_project` (`project_id`),
  KEY `idx_feedbacks_contact` (`client_contact_id`),
  KEY `idx_feedbacks_handler` (`handled_by`),
  CONSTRAINT `chk_feedbacks_rating`  CHECK (`rating` IS NULL OR (`rating` >= 1 AND `rating` <= 5)),
  CONSTRAINT `fk_feedbacks_client`   FOREIGN KEY (`client_id`)         REFERENCES `clients` (`id`)         ON DELETE RESTRICT,
  CONSTRAINT `fk_feedbacks_project`  FOREIGN KEY (`project_id`)        REFERENCES `projects` (`id`)        ON DELETE SET NULL,
  CONSTRAINT `fk_feedbacks_contact`  FOREIGN KEY (`client_contact_id`) REFERENCES `client_contacts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_feedbacks_handler`  FOREIGN KEY (`handled_by`)        REFERENCES `users` (`id`)           ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
