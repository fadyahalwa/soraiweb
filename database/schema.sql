-- ============================================================================
-- SORAIWEB INTERNAL MANAGEMENT SYSTEM - MYSQL 8.0+ SCHEMA (FRESH INSTALL)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Total: 53 Tables + Minimal Master Seeds (NO user passwords/hashes)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `soraiweb_erd`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `soraiweb_erd`;

-- ============================================================================
-- A. AUTENTIKASI & HAK AKSES (RBAC)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `roles` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(60)     NOT NULL,
  `description` VARCHAR(255)    DEFAULT NULL,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(100)    NOT NULL,
  `description` VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id`       BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_role`       FOREIGN KEY (`role_id`)       REFERENCES `roles` (`id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id`       BIGINT UNSIGNED NOT NULL,
  `username`      VARCHAR(60)     NOT NULL,
  `email`         VARCHAR(190)    NOT NULL,
  `password_hash` VARCHAR(255)    NOT NULL,
  `full_name`     VARCHAR(150)    NOT NULL,
  `phone`         VARCHAR(30)     DEFAULT NULL,
  `avatar_path`   VARCHAR(255)    DEFAULT NULL,
  `is_active`     TINYINT(1)      NOT NULL DEFAULT 1,
  `last_login_at` DATETIME        DEFAULT NULL,
  `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- B. ORGANISASI, SDM, FOUNDER & PAYROLL
-- ============================================================================

CREATE TABLE IF NOT EXISTS `departments` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100)    NOT NULL,
  `description` TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `positions` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` BIGINT UNSIGNED DEFAULT NULL,
  `title`         VARCHAR(100)    NOT NULL,
  `description`   TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_position_department_title` (`department_id`, `title`),
  CONSTRAINT `fk_positions_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employees` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`           BIGINT UNSIGNED DEFAULT NULL,
  `position_id`       BIGINT UNSIGNED DEFAULT NULL,
  `employee_code`     VARCHAR(40)     NOT NULL,
  `employment_type`   ENUM('founder','full_time','part_time','contract','intern') NOT NULL DEFAULT 'full_time',
  `base_salary`       DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `hire_date`         DATE            DEFAULT NULL,
  `employment_status` ENUM('active','inactive','resigned') NOT NULL DEFAULT 'active',
  `address`           TEXT            DEFAULT NULL,
  `emergency_contact` VARCHAR(150)    DEFAULT NULL,
  `created_at`        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employees_code` (`employee_code`),
  UNIQUE KEY `uq_employees_user` (`user_id`),
  KEY `idx_employees_position` (`position_id`),
  CONSTRAINT `chk_employees_base_salary` CHECK (`base_salary` >= 0),
  CONSTRAINT `fk_employees_user`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`)     ON DELETE SET NULL,
  CONSTRAINT `fk_employees_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_positions` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` BIGINT UNSIGNED NOT NULL,
  `position_id` BIGINT UNSIGNED NOT NULL,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_position` (`employee_id`, `position_id`),
  KEY `idx_ep_position` (`position_id`),
  CONSTRAINT `fk_ep_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ep_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `founders` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id`   BIGINT UNSIGNED NOT NULL,
  `founder_since` DATE            DEFAULT NULL,
  `notes`         TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_founders_employee` (`employee_id`),
  CONSTRAINT `fk_founders_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `founder_ownership` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `founder_id`        BIGINT UNSIGNED NOT NULL,
  `ownership_percent` DECIMAL(5,2)    NOT NULL,
  `effective_from`    DATE            NOT NULL,
  `effective_until`   DATE            DEFAULT NULL,
  `notes`             VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ownership_founder` (`founder_id`),
  KEY `idx_ownership_effective` (`effective_from`, `effective_until`),
  CONSTRAINT `chk_ownership_percent` CHECK (`ownership_percent` > 0 AND `ownership_percent` <= 100),
  CONSTRAINT `chk_ownership_dates`   CHECK (`effective_until` IS NULL OR `effective_until` >= `effective_from`),
  CONSTRAINT `fk_ownership_founder`  FOREIGN KEY (`founder_id`) REFERENCES `founders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- C. INTI BUKU BESAR KEUANGAN
-- ============================================================================

CREATE TABLE IF NOT EXISTS `financial_accounts` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(100)    NOT NULL,
  `account_type`    ENUM('cash','bank','ewallet','other') NOT NULL,
  `account_number`  VARCHAR(100)    DEFAULT NULL,
  `institution`     VARCHAR(100)    DEFAULT NULL,
  `opening_balance` DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `is_active`       TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transaction_categories` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`             VARCHAR(100)    NOT NULL,
  `transaction_type` ENUM('income','expense','equity','transfer') NOT NULL,
  `description`      VARCHAR(255)    DEFAULT NULL,
  `is_active`        TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name_type` (`name`, `transaction_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transactions` (
  `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `account_id`         BIGINT UNSIGNED NOT NULL,
  `category_id`        BIGINT UNSIGNED NOT NULL,
  `created_by`         BIGINT UNSIGNED DEFAULT NULL,
  `transaction_date`   DATE            NOT NULL,
  `transaction_type`   ENUM('income','expense','equity','transfer') NOT NULL,
  `amount`             DECIMAL(15,2)   NOT NULL,
  `description`        VARCHAR(255)    NOT NULL,
  `reference_number`   VARCHAR(100)    DEFAULT NULL,
  `counter_account_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at`         TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_transactions_account` (`account_id`),
  KEY `idx_transactions_category` (`category_id`),
  KEY `idx_transactions_creator` (`created_by`),
  KEY `idx_transactions_counter_account` (`counter_account_id`),
  KEY `idx_transactions_date_type` (`transaction_date`, `transaction_type`),
  CONSTRAINT `chk_transactions_amount`          CHECK (`amount` > 0),
  CONSTRAINT `fk_transactions_account`          FOREIGN KEY (`account_id`)         REFERENCES `financial_accounts` (`id`)     ON DELETE RESTRICT,
  CONSTRAINT `fk_transactions_category`         FOREIGN KEY (`category_id`)        REFERENCES `transaction_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_transactions_creator`          FOREIGN KEY (`created_by`)         REFERENCES `users` (`id`)                  ON DELETE SET NULL,
  CONSTRAINT `fk_transactions_counter_account`  FOREIGN KEY (`counter_account_id`) REFERENCES `financial_accounts` (`id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- D. MODAL FOUNDER, PAYROLL, DISTRIBUSI LABA & DANA CADANGAN
-- ============================================================================

CREATE TABLE IF NOT EXISTS `founder_capital` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `founder_id`        BIGINT UNSIGNED NOT NULL,
  `account_id`        BIGINT UNSIGNED DEFAULT NULL,
  `transaction_id`    BIGINT UNSIGNED DEFAULT NULL,
  `contribution_date` DATE            NOT NULL,
  `amount`            DECIMAL(15,2)   NOT NULL,
  `contribution_type` ENUM('cash','asset','other') NOT NULL DEFAULT 'cash',
  `description`       VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_capital_transaction` (`transaction_id`),
  KEY `idx_capital_founder` (`founder_id`),
  KEY `idx_capital_account` (`account_id`),
  CONSTRAINT `chk_capital_amount`      CHECK (`amount` > 0),
  CONSTRAINT `fk_capital_founder`      FOREIGN KEY (`founder_id`)     REFERENCES `founders` (`id`)           ON DELETE RESTRICT,
  CONSTRAINT `fk_capital_account`      FOREIGN KEY (`account_id`)     REFERENCES `financial_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_capital_transaction`  FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `period_start` DATE            NOT NULL,
  `period_end`   DATE            NOT NULL,
  `payment_date` DATE            DEFAULT NULL,
  `status`       ENUM('draft','approved','paid','cancelled') NOT NULL DEFAULT 'draft',
  `created_by`   BIGINT UNSIGNED DEFAULT NULL,
  `notes`        TEXT            DEFAULT NULL,
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payroll_period` (`period_start`, `period_end`),
  KEY `idx_payroll_creator` (`created_by`),
  CONSTRAINT `chk_payroll_period`  CHECK (`period_end` >= `period_start`),
  CONSTRAINT `fk_payroll_creator`  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll_details` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payroll_id`  BIGINT UNSIGNED NOT NULL,
  `employee_id` BIGINT UNSIGNED NOT NULL,
  `base_salary` DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `bonus`       DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `deduction`   DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `net_salary`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `notes`       VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payroll_employee` (`payroll_id`, `employee_id`),
  KEY `idx_payroll_details_employee` (`employee_id`),
  CONSTRAINT `chk_payroll_details_amounts` CHECK (`base_salary` >= 0 AND `bonus` >= 0 AND `deduction` >= 0 AND `net_salary` >= 0),
  CONSTRAINT `fk_payroll_details_payroll`  FOREIGN KEY (`payroll_id`)  REFERENCES `payroll` (`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_payroll_details_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll_payments` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payroll_detail_id` BIGINT UNSIGNED NOT NULL,
  `account_id`        BIGINT UNSIGNED DEFAULT NULL,
  `transaction_id`    BIGINT UNSIGNED DEFAULT NULL,
  `paid_at`           DATE            NOT NULL,
  `amount`            DECIMAL(15,2)   NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payroll_payment_transaction` (`transaction_id`),
  KEY `idx_payroll_payment_detail` (`payroll_detail_id`),
  KEY `idx_payroll_payment_account` (`account_id`),
  CONSTRAINT `chk_payroll_payment_amount`      CHECK (`amount` > 0),
  CONSTRAINT `fk_payroll_payment_detail`       FOREIGN KEY (`payroll_detail_id`) REFERENCES `payroll_details` (`id`)    ON DELETE RESTRICT,
  CONSTRAINT `fk_payroll_payment_account`      FOREIGN KEY (`account_id`)        REFERENCES `financial_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payroll_payment_transaction`  FOREIGN KEY (`transaction_id`)    REFERENCES `transactions` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profit_distributions` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `founder_id`        BIGINT UNSIGNED NOT NULL,
  `account_id`        BIGINT UNSIGNED DEFAULT NULL,
  `transaction_id`    BIGINT UNSIGNED DEFAULT NULL,
  `period_start`      DATE            NOT NULL,
  `period_end`        DATE            NOT NULL,
  `amount`            DECIMAL(15,2)   NOT NULL,
  `distribution_date` DATE            DEFAULT NULL,
  `status`            ENUM('planned','paid','cancelled') NOT NULL DEFAULT 'planned',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_distribution_founder_period` (`founder_id`, `period_start`, `period_end`),
  UNIQUE KEY `uq_distribution_transaction` (`transaction_id`),
  KEY `idx_distribution_account` (`account_id`),
  CONSTRAINT `chk_distribution_valid`       CHECK (`amount` > 0 AND `period_end` >= `period_start`),
  CONSTRAINT `fk_distribution_founder`      FOREIGN KEY (`founder_id`)     REFERENCES `founders` (`id`)           ON DELETE RESTRICT,
  CONSTRAINT `fk_distribution_account`      FOREIGN KEY (`account_id`)     REFERENCES `financial_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_distribution_transaction`  FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profit_distribution_approvals` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `distribution_id` BIGINT UNSIGNED NOT NULL,
  `founder_id`      BIGINT UNSIGNED NOT NULL,
  `status`          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `notes`           VARCHAR(255)    DEFAULT NULL,
  `approved_at`     DATETIME        DEFAULT NULL,
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_approval_distribution_founder` (`distribution_id`, `founder_id`),
  KEY `idx_approval_founder` (`founder_id`),
  CONSTRAINT `fk_approval_distribution` FOREIGN KEY (`distribution_id`) REFERENCES `profit_distributions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_approval_founder`      FOREIGN KEY (`founder_id`)      REFERENCES `founders` (`id`)             ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `company_reserve_allocations` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `period_start`    DATE            NOT NULL,
  `period_end`      DATE            NOT NULL,
  `amount`          DECIMAL(15,2)   NOT NULL,
  `account_id`      BIGINT UNSIGNED DEFAULT NULL,
  `transaction_id`  BIGINT UNSIGNED DEFAULT NULL,
  `allocation_date` DATE            DEFAULT NULL,
  `status`          ENUM('planned','transferred','cancelled') NOT NULL DEFAULT 'planned',
  `created_by`      BIGINT UNSIGNED DEFAULT NULL,
  `notes`           VARCHAR(255)    DEFAULT NULL,
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reserve_period` (`period_start`, `period_end`),
  UNIQUE KEY `uq_reserve_transaction` (`transaction_id`),
  KEY `idx_reserve_account` (`account_id`),
  KEY `idx_reserve_creator` (`created_by`),
  CONSTRAINT `chk_reserve_valid`        CHECK (`amount` > 0 AND `period_end` >= `period_start`),
  CONSTRAINT `fk_reserve_account`       FOREIGN KEY (`account_id`)     REFERENCES `financial_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reserve_transaction`   FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`)       ON DELETE SET NULL,
  CONSTRAINT `fk_reserve_creator`       FOREIGN KEY (`created_by`)     REFERENCES `users` (`id`)              ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- E. LAYANAN KLIEN, CRM & WIKI LEGAL (DOKUMEN)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `clients` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_code`  VARCHAR(40)     NOT NULL,
  `client_type`  ENUM('individual','company','organization') NOT NULL DEFAULT 'individual',
  `name`         VARCHAR(160)    NOT NULL,
  `email`        VARCHAR(190)    DEFAULT NULL,
  `phone`        VARCHAR(30)     DEFAULT NULL,
  `company_name` VARCHAR(160)    DEFAULT NULL,
  `tax_number`   VARCHAR(60)     DEFAULT NULL,
  `address`      TEXT            DEFAULT NULL,
  `source`       VARCHAR(100)    DEFAULT NULL,
  `status`       ENUM('prospect','active','inactive','archived') NOT NULL DEFAULT 'prospect',
  `notes`        TEXT            DEFAULT NULL,
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clients_code` (`client_code`),
  KEY `idx_clients_name` (`name`),
  KEY `idx_clients_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_contacts` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`  BIGINT UNSIGNED NOT NULL,
  `name`       VARCHAR(150)    NOT NULL,
  `role_title` VARCHAR(100)    DEFAULT NULL,
  `email`      VARCHAR(190)    DEFAULT NULL,
  `phone`      VARCHAR(30)     DEFAULT NULL,
  `is_primary` TINYINT(1)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_contacts_client` (`client_id`),
  CONSTRAINT `fk_contacts_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `communications` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`         BIGINT UNSIGNED NOT NULL,
  `client_contact_id` BIGINT UNSIGNED DEFAULT NULL,
  `user_id`           BIGINT UNSIGNED DEFAULT NULL,
  `channel`           ENUM('email','whatsapp','phone','meeting','other') NOT NULL,
  `direction`         ENUM('inbound','outbound','internal') NOT NULL DEFAULT 'outbound',
  `subject`           VARCHAR(180)    DEFAULT NULL,
  `summary`           TEXT            NOT NULL,
  `communicated_at`   DATETIME        NOT NULL,
  `follow_up_at`      DATETIME        DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_comm_client_date` (`client_id`, `communicated_at`),
  KEY `idx_comm_contact` (`client_contact_id`),
  KEY `idx_comm_user` (`user_id`),
  CONSTRAINT `fk_comm_client`  FOREIGN KEY (`client_id`)         REFERENCES `clients` (`id`)         ON DELETE CASCADE,
  CONSTRAINT `fk_comm_contact` FOREIGN KEY (`client_contact_id`) REFERENCES `client_contacts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comm_user`    FOREIGN KEY (`user_id`)           REFERENCES `users` (`id`)           ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120)    NOT NULL,
  `description` TEXT            DEFAULT NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_packages` (
  `id`             BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `service_id`     BIGINT UNSIGNED   NOT NULL,
  `name`           VARCHAR(120)      NOT NULL,
  `description`    TEXT              DEFAULT NULL,
  `base_price`     DECIMAL(15,2)     NOT NULL DEFAULT 0.00,
  `estimated_days` SMALLINT UNSIGNED DEFAULT NULL,
  `is_active`      TINYINT(1)        NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_package_service_name` (`service_id`, `name`),
  CONSTRAINT `chk_package_base_price` CHECK (`base_price` >= 0),
  CONSTRAINT `fk_packages_service`    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_requests` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`        BIGINT UNSIGNED NOT NULL,
  `service_id`       BIGINT UNSIGNED DEFAULT NULL,
  `package_id`       BIGINT UNSIGNED DEFAULT NULL,
  `request_title`    VARCHAR(180)    NOT NULL,
  `description`      TEXT            DEFAULT NULL,
  `budget_min`       DECIMAL(15,2)   DEFAULT NULL,
  `budget_max`       DECIMAL(15,2)   DEFAULT NULL,
  `desired_deadline` DATE            DEFAULT NULL,
  `status`           ENUM('new','reviewing','quoted','approved','rejected','converted') NOT NULL DEFAULT 'new',
  `created_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_requests_client` (`client_id`),
  KEY `idx_requests_service` (`service_id`),
  KEY `idx_requests_package` (`package_id`),
  CONSTRAINT `chk_requests_budget` CHECK (
    (`budget_min` IS NULL OR `budget_min` >= 0) AND
    (`budget_max` IS NULL OR `budget_max` >= 0) AND
    (`budget_min` IS NULL OR `budget_max` IS NULL OR `budget_max` >= `budget_min`)
  ),
  CONSTRAINT `fk_requests_client`  FOREIGN KEY (`client_id`)  REFERENCES `clients` (`id`)          ON DELETE RESTRICT,
  CONSTRAINT `fk_requests_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)         ON DELETE SET NULL,
  CONSTRAINT `fk_requests_package` FOREIGN KEY (`package_id`) REFERENCES `service_packages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposals` (
  `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`          BIGINT UNSIGNED NOT NULL,
  `service_request_id` BIGINT UNSIGNED DEFAULT NULL,
  `proposal_number`    VARCHAR(50)     NOT NULL,
  `title`              VARCHAR(180)    NOT NULL,
  `issued_at`          DATE            NOT NULL,
  `valid_until`        DATE            DEFAULT NULL,
  `subtotal`           DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `discount`           DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `tax_amount`         DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `total`              DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `status`             ENUM('draft','sent','accepted','rejected','expired') NOT NULL DEFAULT 'draft',
  `notes`              TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_proposals_number` (`proposal_number`),
  KEY `idx_proposals_client` (`client_id`),
  KEY `idx_proposals_request` (`service_request_id`),
  CONSTRAINT `chk_proposals_amounts` CHECK (`subtotal` >= 0 AND `discount` >= 0 AND `tax_amount` >= 0 AND `total` >= 0),
  CONSTRAINT `fk_proposals_client`   FOREIGN KEY (`client_id`)          REFERENCES `clients` (`id`)          ON DELETE RESTRICT,
  CONSTRAINT `fk_proposals_request`  FOREIGN KEY (`service_request_id`) REFERENCES `service_requests` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposal_items` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `proposal_id` BIGINT UNSIGNED NOT NULL,
  `service_id`  BIGINT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255)    NOT NULL,
  `quantity`    DECIMAL(12,2)   NOT NULL DEFAULT 1.00,
  `unit_price`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `line_total`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_proposal_items_proposal` (`proposal_id`),
  KEY `idx_proposal_items_service` (`service_id`),
  CONSTRAINT `chk_proposal_items_values` CHECK (`quantity` > 0 AND `unit_price` >= 0 AND `line_total` >= 0),
  CONSTRAINT `fk_proposal_items_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_proposal_items_service`  FOREIGN KEY (`service_id`)  REFERENCES `services` (`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_categories` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100)    NOT NULL,
  `description` VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doc_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `documents` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`     BIGINT UNSIGNED NOT NULL,
  `uploaded_by`     BIGINT UNSIGNED DEFAULT NULL,
  `title`           VARCHAR(180)    NOT NULL,
  `document_number` VARCHAR(100)    DEFAULT NULL,
  `version`         VARCHAR(30)     NOT NULL DEFAULT '1.0',
  `summary`         TEXT            DEFAULT NULL,
  `file_path`       VARCHAR(500)    NOT NULL,
  `mime_type`       VARCHAR(120)    DEFAULT NULL,
  `file_size`       BIGINT UNSIGNED DEFAULT NULL,
  `related_type`    ENUM('company','client','project','employee','founder','finance','other') NOT NULL DEFAULT 'company',
  `related_id`      BIGINT UNSIGNED DEFAULT NULL,
  `issue_date`      DATE            DEFAULT NULL,
  `expiry_date`     DATE            DEFAULT NULL,
  `status`          ENUM('draft','active','superseded','archived') NOT NULL DEFAULT 'active',
  `access_level`    ENUM('all','founder_only','management') NOT NULL DEFAULT 'management',
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_documents_category` (`category_id`),
  KEY `idx_documents_uploader` (`uploaded_by`),
  KEY `idx_documents_related` (`related_type`, `related_id`),
  CONSTRAINT `fk_documents_category` FOREIGN KEY (`category_id`) REFERENCES `document_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_documents_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)               ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contracts` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`       BIGINT UNSIGNED NOT NULL,
  `proposal_id`     BIGINT UNSIGNED DEFAULT NULL,
  `document_id`     BIGINT UNSIGNED DEFAULT NULL,
  `contract_number` VARCHAR(50)     NOT NULL,
  `title`           VARCHAR(180)    NOT NULL,
  `start_date`      DATE            DEFAULT NULL,
  `end_date`        DATE            DEFAULT NULL,
  `signed_date`     DATE            DEFAULT NULL,
  `contract_value`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `status`          ENUM('draft','review','active','completed','terminated','expired') NOT NULL DEFAULT 'draft',
  `document_path`   VARCHAR(255)    DEFAULT NULL,
  `notes`           TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contracts_number` (`contract_number`),
  KEY `idx_contracts_client` (`client_id`),
  KEY `idx_contracts_proposal` (`proposal_id`),
  KEY `idx_contracts_document` (`document_id`),
  CONSTRAINT `chk_contracts_valid`     CHECK (`contract_value` >= 0 AND (`end_date` IS NULL OR `start_date` IS NULL OR `end_date` >= `start_date`)),
  CONSTRAINT `fk_contracts_client`     FOREIGN KEY (`client_id`)   REFERENCES `clients` (`id`)   ON DELETE RESTRICT,
  CONSTRAINT `fk_contracts_proposal`   FOREIGN KEY (`proposal_id`) REFERENCES `proposals` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_contracts_document`   FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- F. PROYEK, OPERASIONAL & FEEDBACK KLIEN
-- ============================================================================

CREATE TABLE IF NOT EXISTS `projects` (
  `id`               BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `client_id`        BIGINT UNSIGNED  NOT NULL,
  `contract_id`      BIGINT UNSIGNED  DEFAULT NULL,
  `service_id`       BIGINT UNSIGNED  DEFAULT NULL,
  `project_code`     VARCHAR(50)      NOT NULL,
  `name`             VARCHAR(180)     NOT NULL,
  `description`      TEXT             DEFAULT NULL,
  `start_date`       DATE             DEFAULT NULL,
  `deadline`         DATE             DEFAULT NULL,
  `completed_at`     DATETIME         DEFAULT NULL,
  `status`           ENUM('planning','in_progress','on_hold','review','completed','cancelled') NOT NULL DEFAULT 'planning',
  `priority`         ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `budget`           DECIMAL(15,2)    NOT NULL DEFAULT 0.00,
  `created_at`       TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_code` (`project_code`),
  KEY `idx_projects_client` (`client_id`),
  KEY `idx_projects_contract` (`contract_id`),
  KEY `idx_projects_service` (`service_id`),
  KEY `idx_projects_status_deadline` (`status`, `deadline`),
  CONSTRAINT `chk_projects_valid`     CHECK (`budget` >= 0 AND `progress_percent` <= 100),
  CONSTRAINT `fk_projects_client`     FOREIGN KEY (`client_id`)   REFERENCES `clients` (`id`)   ON DELETE RESTRICT,
  CONSTRAINT `fk_projects_contract`   FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_service`    FOREIGN KEY (`service_id`)  REFERENCES `services` (`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `project_members` (
  `project_id`   BIGINT UNSIGNED NOT NULL,
  `employee_id`  BIGINT UNSIGNED NOT NULL,
  `project_role` VARCHAR(100)    DEFAULT NULL,
  `assigned_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`project_id`, `employee_id`),
  KEY `idx_pm_employee` (`employee_id`),
  CONSTRAINT `fk_pm_project`  FOREIGN KEY (`project_id`)  REFERENCES `projects` (`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_pm_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_tasks` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`     BIGINT UNSIGNED NOT NULL,
  `parent_task_id` BIGINT UNSIGNED DEFAULT NULL,
  `assigned_to`    BIGINT UNSIGNED DEFAULT NULL,
  `created_by`     BIGINT UNSIGNED DEFAULT NULL,
  `title`          VARCHAR(180)    NOT NULL,
  `description`    TEXT            DEFAULT NULL,
  `status`         ENUM('todo','in_progress','review','done','blocked') NOT NULL DEFAULT 'todo',
  `priority`       ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `start_date`     DATE            DEFAULT NULL,
  `due_date`       DATE            DEFAULT NULL,
  `completed_at`   DATETIME        DEFAULT NULL,
  `sort_order`     INT             NOT NULL DEFAULT 0,
  `created_at`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasks_project_status` (`project_id`, `status`),
  KEY `idx_tasks_parent` (`parent_task_id`),
  KEY `idx_tasks_assignee` (`assigned_to`),
  KEY `idx_tasks_creator` (`created_by`),
  CONSTRAINT `fk_tasks_project`  FOREIGN KEY (`project_id`)     REFERENCES `projects` (`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_parent`   FOREIGN KEY (`parent_task_id`) REFERENCES `project_tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_assignee` FOREIGN KEY (`assigned_to`)    REFERENCES `employees` (`id`)     ON DELETE SET NULL,
  CONSTRAINT `fk_tasks_creator`  FOREIGN KEY (`created_by`)     REFERENCES `users` (`id`)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `task_comments` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id`    BIGINT UNSIGNED NOT NULL,
  `user_id`    BIGINT UNSIGNED DEFAULT NULL,
  `comment`    TEXT            NOT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_task_comments_task` (`task_id`),
  KEY `idx_task_comments_user` (`user_id`),
  CONSTRAINT `fk_task_comments_task` FOREIGN KEY (`task_id`) REFERENCES `project_tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_task_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_revisions` (
  `id`                             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`                     BIGINT UNSIGNED NOT NULL,
  `requested_by_client_contact_id` BIGINT UNSIGNED DEFAULT NULL,
  `handled_by_employee_id`         BIGINT UNSIGNED DEFAULT NULL,
  `revision_number`                INT UNSIGNED    NOT NULL,
  `description`                    TEXT            NOT NULL,
  `status`                         ENUM('requested','in_progress','completed','rejected') NOT NULL DEFAULT 'requested',
  `requested_at`                   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at`                   DATETIME        DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_revision_number` (`project_id`, `revision_number`),
  KEY `idx_revisions_contact` (`requested_by_client_contact_id`),
  KEY `idx_revisions_employee` (`handled_by_employee_id`),
  CONSTRAINT `fk_revisions_project`  FOREIGN KEY (`project_id`)                     REFERENCES `projects` (`id`)        ON DELETE CASCADE,
  CONSTRAINT `fk_revisions_contact`  FOREIGN KEY (`requested_by_client_contact_id`) REFERENCES `client_contacts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_revisions_employee` FOREIGN KEY (`handled_by_employee_id`)         REFERENCES `employees` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_files` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`    BIGINT UNSIGNED NOT NULL,
  `uploaded_by`   BIGINT UNSIGNED DEFAULT NULL,
  `file_name`     VARCHAR(255)    NOT NULL,
  `file_path`     VARCHAR(500)    NOT NULL,
  `mime_type`     VARCHAR(120)    DEFAULT NULL,
  `file_size`     BIGINT UNSIGNED DEFAULT NULL,
  `file_category` ENUM('brief','design','source_code','delivery','reference','other') NOT NULL DEFAULT 'other',
  `uploaded_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_files_project` (`project_id`),
  KEY `idx_project_files_user` (`uploaded_by`),
  CONSTRAINT `fk_project_files_project` FOREIGN KEY (`project_id`)  REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_project_files_user`    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_evaluations` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`      BIGINT UNSIGNED NOT NULL,
  `evaluated_by`    BIGINT UNSIGNED DEFAULT NULL,
  `score`           DECIMAL(5,2)    DEFAULT NULL,
  `strengths`       TEXT            DEFAULT NULL,
  `issues`          TEXT            DEFAULT NULL,
  `lessons_learned` TEXT            DEFAULT NULL,
  `evaluated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_evaluations_project` (`project_id`),
  KEY `idx_evaluations_user` (`evaluated_by`),
  CONSTRAINT `chk_evaluations_score`   CHECK (`score` IS NULL OR (`score` >= 0 AND `score` <= 100)),
  CONSTRAINT `fk_evaluations_project`  FOREIGN KEY (`project_id`)   REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evaluations_user`     FOREIGN KEY (`evaluated_by`) REFERENCES `users` (`id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- G. PIUTANG (INVOICE), UTANG (BILL), ANGGARAN, KEUANGAN PROYEK & ASET
-- ============================================================================

CREATE TABLE IF NOT EXISTS `invoices` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`      BIGINT UNSIGNED NOT NULL,
  `project_id`     BIGINT UNSIGNED DEFAULT NULL,
  `invoice_number` VARCHAR(50)     NOT NULL,
  `issued_at`      DATE            NOT NULL,
  `due_date`       DATE            DEFAULT NULL,
  `subtotal`       DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `discount`       DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `tax_amount`     DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `total`          DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `status`         ENUM('draft','sent','partial','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
  `notes`          TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_number` (`invoice_number`),
  KEY `idx_invoices_client_status` (`client_id`, `status`),
  KEY `idx_invoices_project` (`project_id`),
  CONSTRAINT `chk_invoices_amounts` CHECK (`subtotal` >= 0 AND `discount` >= 0 AND `tax_amount` >= 0 AND `total` >= 0),
  CONSTRAINT `fk_invoices_client`   FOREIGN KEY (`client_id`)  REFERENCES `clients` (`id`)  ON DELETE RESTRICT,
  CONSTRAINT `fk_invoices_project`  FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_details` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`  BIGINT UNSIGNED NOT NULL,
  `description` VARCHAR(255)    NOT NULL,
  `quantity`    DECIMAL(12,2)   NOT NULL DEFAULT 1.00,
  `unit_price`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `line_total`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_invoice_details_invoice` (`invoice_id`),
  CONSTRAINT `chk_invoice_details_values` CHECK (`quantity` > 0 AND `unit_price` >= 0 AND `line_total` >= 0),
  CONSTRAINT `fk_invoice_details_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`       BIGINT UNSIGNED NOT NULL,
  `account_id`       BIGINT UNSIGNED DEFAULT NULL,
  `transaction_id`   BIGINT UNSIGNED DEFAULT NULL,
  `payment_date`     DATE            NOT NULL,
  `amount`           DECIMAL(15,2)   NOT NULL,
  `payment_method`   ENUM('cash','bank_transfer','ewallet','other') NOT NULL,
  `reference_number` VARCHAR(120)    DEFAULT NULL,
  `notes`            VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_transaction` (`transaction_id`),
  KEY `idx_payments_invoice` (`invoice_id`),
  KEY `idx_payments_account` (`account_id`),
  CONSTRAINT `chk_payments_amount`      CHECK (`amount` > 0),
  CONSTRAINT `fk_payments_invoice`      FOREIGN KEY (`invoice_id`)     REFERENCES `invoices` (`id`)           ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_account`      FOREIGN KEY (`account_id`)     REFERENCES `financial_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_transaction`  FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendors` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(160)    NOT NULL,
  `email`      VARCHAR(190)    DEFAULT NULL,
  `phone`      VARCHAR(30)     DEFAULT NULL,
  `address`    TEXT            DEFAULT NULL,
  `tax_number` VARCHAR(60)     DEFAULT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vendors_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bills` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vendor_id`   BIGINT UNSIGNED DEFAULT NULL,
  `project_id`  BIGINT UNSIGNED DEFAULT NULL,
  `bill_number` VARCHAR(50)     NOT NULL,
  `bill_date`   DATE            NOT NULL,
  `due_date`    DATE            DEFAULT NULL,
  `description` VARCHAR(255)    NOT NULL,
  `total`       DECIMAL(15,2)   NOT NULL,
  `status`      ENUM('unpaid','partial','paid','cancelled') NOT NULL DEFAULT 'unpaid',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bills_number` (`bill_number`),
  KEY `idx_bills_vendor` (`vendor_id`),
  KEY `idx_bills_project` (`project_id`),
  CONSTRAINT `chk_bills_total`    CHECK (`total` >= 0),
  CONSTRAINT `fk_bills_vendor`    FOREIGN KEY (`vendor_id`)  REFERENCES `vendors` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_bills_project`   FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bill_details` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bill_id`     BIGINT UNSIGNED NOT NULL,
  `description` VARCHAR(255)    NOT NULL,
  `quantity`    DECIMAL(12,2)   NOT NULL DEFAULT 1.00,
  `unit_price`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `line_total`  DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_bill_details_bill` (`bill_id`),
  CONSTRAINT `chk_bill_details_values` CHECK (`quantity` > 0 AND `unit_price` >= 0 AND `line_total` >= 0),
  CONSTRAINT `fk_bill_details_bill`    FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bill_payments` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bill_id`        BIGINT UNSIGNED NOT NULL,
  `account_id`     BIGINT UNSIGNED DEFAULT NULL,
  `transaction_id` BIGINT UNSIGNED DEFAULT NULL,
  `paid_at`        DATE            NOT NULL,
  `amount`         DECIMAL(15,2)   NOT NULL,
  `payment_method` ENUM('cash','bank_transfer','ewallet','other') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bill_payments_transaction` (`transaction_id`),
  KEY `idx_bill_payments_bill` (`bill_id`),
  KEY `idx_bill_payments_account` (`account_id`),
  CONSTRAINT `chk_bill_payments_amount`      CHECK (`amount` > 0),
  CONSTRAINT `fk_bill_payments_bill`         FOREIGN KEY (`bill_id`)        REFERENCES `bills` (`id`)              ON DELETE RESTRICT,
  CONSTRAINT `fk_bill_payments_account`      FOREIGN KEY (`account_id`)     REFERENCES `financial_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_bill_payments_transaction`  FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `budgets` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`  BIGINT UNSIGNED DEFAULT NULL,
  `project_id`   BIGINT UNSIGNED DEFAULT NULL,
  `created_by`   BIGINT UNSIGNED DEFAULT NULL,
  `name`         VARCHAR(150)    NOT NULL,
  `period_start` DATE            NOT NULL,
  `period_end`   DATE            NOT NULL,
  `amount`       DECIMAL(15,2)   NOT NULL,
  `budget_type`  ENUM('operational','project','marketing','payroll','other') NOT NULL DEFAULT 'operational',
  `notes`        TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_budgets_category` (`category_id`),
  KEY `idx_budgets_project` (`project_id`),
  KEY `idx_budgets_creator` (`created_by`),
  KEY `idx_budgets_period` (`period_start`, `period_end`),
  CONSTRAINT `chk_budgets_valid`    CHECK (`amount` > 0 AND `period_end` >= `period_start`),
  CONSTRAINT `fk_budgets_category`  FOREIGN KEY (`category_id`) REFERENCES `transaction_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_budgets_project`   FOREIGN KEY (`project_id`)  REFERENCES `projects` (`id`)               ON DELETE SET NULL,
  CONSTRAINT `fk_budgets_creator`   FOREIGN KEY (`created_by`)  REFERENCES `users` (`id`)                  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_finances` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`     BIGINT UNSIGNED NOT NULL,
  `transaction_id` BIGINT UNSIGNED NOT NULL,
  `finance_role`   ENUM('project_income','project_expense') NOT NULL,
  `notes`          VARCHAR(255)    DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_finances_transaction` (`transaction_id`),
  KEY `idx_project_finances_project` (`project_id`),
  CONSTRAINT `fk_project_finances_project`     FOREIGN KEY (`project_id`)     REFERENCES `projects` (`id`)     ON DELETE CASCADE,
  CONSTRAINT `fk_project_finances_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `company_assets` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(160)    NOT NULL,
  `asset_type`    ENUM('equipment','software','subscription','other') NOT NULL,
  `purchase_date` DATE            DEFAULT NULL,
  `purchase_cost` DECIMAL(15,2)   NOT NULL DEFAULT 0.00,
  `current_value` DECIMAL(15,2)   DEFAULT NULL,
  `status`        ENUM('active','maintenance','disposed') NOT NULL DEFAULT 'active',
  `notes`         TEXT            DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_assets_values` CHECK (`purchase_cost` >= 0 AND (`current_value` IS NULL OR `current_value` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- H. BRAND, IDENTITAS PERUSAHAAN, AKTIVITAS & NOTIFIKASI
-- ============================================================================

CREATE TABLE IF NOT EXISTS `company_profile` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `legal_name` VARCHAR(180)    NOT NULL,
  `brand_name` VARCHAR(120)    NOT NULL,
  `tagline`    VARCHAR(200)    DEFAULT NULL,
  `email`      VARCHAR(190)    DEFAULT NULL,
  `phone`      VARCHAR(30)     DEFAULT NULL,
  `website`    VARCHAR(190)    DEFAULT NULL,
  `tax_number` VARCHAR(60)     DEFAULT NULL,
  `address`    TEXT            DEFAULT NULL,
  `logo_path`  VARCHAR(255)    DEFAULT NULL,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brand_assets` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uploaded_by` BIGINT UNSIGNED DEFAULT NULL,
  `name`        VARCHAR(160)    NOT NULL,
  `asset_type`  ENUM('logo','color_palette','typography','guideline','template','graphic','other') NOT NULL,
  `file_path`   VARCHAR(500)    DEFAULT NULL,
  `value_text`  TEXT            DEFAULT NULL,
  `version`     VARCHAR(40)     DEFAULT NULL,
  `is_current`  TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_brand_assets_user` (`uploaded_by`),
  KEY `idx_brand_assets_type_current` (`asset_type`, `is_current`),
  CONSTRAINT `fk_brand_assets_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activities` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     BIGINT UNSIGNED DEFAULT NULL,
  `action`      VARCHAR(100)    NOT NULL,
  `entity_type` VARCHAR(80)     NOT NULL,
  `entity_id`   BIGINT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255)    NOT NULL,
  `ip_address`  VARCHAR(45)     DEFAULT NULL,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activities_user` (`user_id`),
  KEY `idx_activities_entity` (`entity_type`, `entity_id`),
  KEY `idx_activities_created` (`created_at`),
  CONSTRAINT `fk_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`           BIGINT UNSIGNED NOT NULL,
  `title`             VARCHAR(180)    NOT NULL,
  `message`           TEXT            NOT NULL,
  `notification_type` VARCHAR(60)     NOT NULL DEFAULT 'general',
  `related_type`      VARCHAR(80)     DEFAULT NULL,
  `related_id`        BIGINT UNSIGNED DEFAULT NULL,
  `read_at`           DATETIME        DEFAULT NULL,
  `created_at`        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `read_at`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MASTER SEED DATA (Idempotent, WITHOUT user accounts/passwords)
-- ============================================================================

INSERT IGNORE INTO `roles` (`id`, `name`, `description`) VALUES
  (1, 'super_admin', 'Akses penuh untuk pengelola sistem'),
  (2, 'founder', 'Akses founder'),
  (3, 'admin', 'Administrasi operasional'),
  (4, 'staff', 'Akses anggota tim');

INSERT IGNORE INTO `financial_accounts` (`id`, `name`, `account_type`, `opening_balance`, `is_active`) VALUES
  (1, 'Kas Operasional', 'cash', 0.00, 1),
  (2, 'Dana Cadangan', 'other', 0.00, 1);

INSERT IGNORE INTO `transaction_categories` (`name`, `transaction_type`, `description`, `is_active`) VALUES
  ('Pendapatan Jasa', 'income', 'Pendapatan dari layanan dan proyek website', 1),
  ('Pendapatan Lainnya', 'income', 'Pendapatan perusahaan di luar jasa utama', 1),
  ('Biaya Operasional', 'expense', 'Pengeluaran operasional perusahaan', 1),
  ('Biaya Proyek', 'expense', 'Pengeluaran untuk pengerjaan proyek', 1),
  ('Pembagian Laba Founder', 'expense', 'Pembayaran pembagian laba kepada pendiri', 1),
  ('Modal Pendiri', 'equity', 'Setoran modal dari para pendiri', 1),
  ('Transfer Antar Akun', 'transfer', 'Pemindahan dana antar akun perusahaan', 1);

INSERT IGNORE INTO `document_categories` (`id`, `name`, `description`) VALUES
  (1, 'Founder Agreement', 'Perjanjian dan kesepakatan antarpendiri SORAIWEB.'),
  (2, 'Brand Guidelines', 'Panduan identitas visual dan penggunaan merek SORAIWEB.'),
  (3, 'Legal Documents', 'Dokumen legal dan administrasi perusahaan.'),
  (4, 'SOP & Policies', 'Standar operasional dan kebijakan internal.'),
  (5, 'Internal Documents', 'Dokumen dan arsip internal perusahaan.');
