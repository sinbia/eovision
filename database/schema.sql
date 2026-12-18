-- ============================================================
-- EOVISION Chronicle
-- Database schema snapshot: 2026-12-18
-- Target: MySQL 5.6.30 / InnoDB / PHP 7.3
-- 16 tables: initial schema + verified login attempt and transaction DDL
--
-- Notes:
-- 1. Fresh installation only: creates missing tables, never drops data.
--    CREATE TABLE IF NOT EXISTS does NOT migrate existing tables.
-- 2. Run while connected to the eovision_dev database.
-- 3. Application-level validation is required for family ownership,
--    ownership ratios, transfer rules, and authorization.
-- 4. Financial accounts and transactions use soft deactivation; no
--    physical deletion is required for ordinary API operations.
-- 5. Table definitions other than tb_login_attempt and tb_transaction
--    are inherited from the supplied initial schema.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_user (
    user_id         BIGINT NOT NULL AUTO_INCREMENT,
    login_id        VARCHAR(50) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    user_name       VARCHAR(50) NOT NULL,
    email           VARCHAR(100) DEFAULT NULL,
    user_status     VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uk_tb_user_login_id (login_id),
    UNIQUE KEY uk_tb_user_email (email),
    KEY idx_tb_user_status (user_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Family groups
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_family (
    family_id       BIGINT NOT NULL AUTO_INCREMENT,
    family_name     VARCHAR(100) NOT NULL,
    created_by      BIGINT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT NULL,
    PRIMARY KEY (family_id),
    KEY idx_tb_family_created_by (created_by),
    CONSTRAINT fk_tb_family_created_by
        FOREIGN KEY (created_by) REFERENCES tb_user (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Family members
-- A member may exist without a login account (user_id = NULL).
-- When a member later gets an account, link user_id to that account.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_family_member (
    member_id       BIGINT NOT NULL AUTO_INCREMENT,
    family_id       BIGINT NOT NULL,
    user_id         BIGINT DEFAULT NULL,
    member_name     VARCHAR(50) NOT NULL,
    relationship    VARCHAR(30) DEFAULT NULL,
    member_status   VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT NULL,
    PRIMARY KEY (member_id),
    UNIQUE KEY uk_tb_family_member_family_user (family_id, user_id),
    KEY idx_tb_family_member_family (family_id),
    KEY idx_tb_family_member_user (user_id),
    CONSTRAINT fk_tb_family_member_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_family_member_user
        FOREIGN KEY (user_id) REFERENCES tb_user (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Categories
-- family_id NULL = system-wide default category.
-- family_id NOT NULL = category customized for that family.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_category (
    category_id     BIGINT NOT NULL AUTO_INCREMENT,
    family_id       BIGINT DEFAULT NULL,
    category_name   VARCHAR(50) NOT NULL,
    category_type   VARCHAR(20) NOT NULL,
    parent_id       BIGINT DEFAULT NULL,
    sort_order      INT NOT NULL DEFAULT 0,
    use_yn           CHAR(1) NOT NULL DEFAULT 'Y',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT NULL,
    PRIMARY KEY (category_id),
    KEY idx_tb_category_family_type (family_id, category_type),
    KEY idx_tb_category_parent (parent_id),
    CONSTRAINT fk_tb_category_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_category_parent
        FOREIGN KEY (parent_id) REFERENCES tb_category (category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Financial accounts
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_account (
    account_id          BIGINT NOT NULL AUTO_INCREMENT,
    family_id           BIGINT NOT NULL,
    account_name        VARCHAR(100) NOT NULL,
    account_type        VARCHAR(30) NOT NULL,
    institution_name    VARCHAR(100) DEFAULT NULL,
    initial_balance     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    initial_date        DATE NOT NULL,
    account_status      VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
    description         VARCHAR(500) DEFAULT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT NULL,
    PRIMARY KEY (account_id),
    KEY idx_tb_account_family (family_id),
    KEY idx_tb_account_type (family_id, account_type),
    CONSTRAINT fk_tb_account_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Account ownership
-- Ownership ratios for an account should total 100.00.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_account_owner (
    account_owner_id    BIGINT NOT NULL AUTO_INCREMENT,
    account_id          BIGINT NOT NULL,
    member_id           BIGINT NOT NULL,
    ownership_ratio     DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (account_owner_id),
    UNIQUE KEY uk_tb_account_owner_pair (account_id, member_id),
    KEY idx_tb_account_owner_member (member_id),
    CONSTRAINT fk_tb_account_owner_account
        FOREIGN KEY (account_id) REFERENCES tb_account (account_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_account_owner_member
        FOREIGN KEY (member_id) REFERENCES tb_family_member (member_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. Transactions
-- INCOME / EXPENSE / TRANSFER
-- For TRANSFER: account_id = source, target_account_id = destination.
-- A transfer is stored as one row and must not be counted as income
-- or expense. Validate account-family consistency in the API.
-- ACTIVE / INACTIVE: ordinary DELETE changes the status to INACTIVE,
-- records deleted_at and deleted_by, and preserves the original row.
-- Only ACTIVE transactions participate in current balance aggregates.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_transaction (
    transaction_id      BIGINT NOT NULL AUTO_INCREMENT,
    family_id           BIGINT NOT NULL,
    account_id          BIGINT NOT NULL,
    target_account_id   BIGINT DEFAULT NULL,
    category_id         BIGINT DEFAULT NULL,
    transaction_type    VARCHAR(20) NOT NULL,
    transaction_status  VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
    amount              DECIMAL(15,2) NOT NULL,
    transaction_date    DATETIME NOT NULL,
    description         VARCHAR(200) DEFAULT NULL,
    memo                TEXT,
    created_by          BIGINT DEFAULT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT NULL,
    deleted_at          DATETIME DEFAULT NULL,
    deleted_by          BIGINT DEFAULT NULL,
    PRIMARY KEY (transaction_id),
    KEY idx_tb_transaction_family_date (family_id, transaction_date),
    KEY idx_tb_transaction_account_date (account_id, transaction_date),
    KEY idx_tb_transaction_target_account (target_account_id),
    KEY idx_tb_transaction_category_date (category_id, transaction_date),
    KEY idx_tb_transaction_created_by (created_by),
    KEY fk_tb_transaction_deleted_by (deleted_by),
    CONSTRAINT fk_tb_transaction_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_transaction_account
        FOREIGN KEY (account_id) REFERENCES tb_account (account_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_transaction_target_account
        FOREIGN KEY (target_account_id) REFERENCES tb_account (account_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_transaction_category
        FOREIGN KEY (category_id) REFERENCES tb_category (category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_transaction_created_by
        FOREIGN KEY (created_by) REFERENCES tb_user (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_transaction_deleted_by
        FOREIGN KEY (deleted_by) REFERENCES tb_user (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. Assets (non-account assets such as real estate and vehicles)
-- Bank / cash / securities account balances are managed in tb_account
-- and should not be duplicated here.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_asset (
    asset_id            BIGINT NOT NULL AUTO_INCREMENT,
    family_id           BIGINT NOT NULL,
    asset_name          VARCHAR(100) NOT NULL,
    asset_type          VARCHAR(30) NOT NULL,
    acquisition_date    DATE DEFAULT NULL,
    acquisition_amount  DECIMAL(15,2) DEFAULT NULL,
    description         TEXT,
    asset_status        VARCHAR(20) NOT NULL DEFAULT 'OWNED',
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT NULL,
    PRIMARY KEY (asset_id),
    KEY idx_tb_asset_family (family_id),
    KEY idx_tb_asset_type (family_id, asset_type),
    CONSTRAINT fk_tb_asset_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. Asset ownership
-- Ownership ratios for an asset should total 100.00.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_asset_owner (
    asset_owner_id      BIGINT NOT NULL AUTO_INCREMENT,
    asset_id            BIGINT NOT NULL,
    member_id           BIGINT NOT NULL,
    ownership_ratio     DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (asset_owner_id),
    UNIQUE KEY uk_tb_asset_owner_pair (asset_id, member_id),
    KEY idx_tb_asset_owner_member (member_id),
    CONSTRAINT fk_tb_asset_owner_asset
        FOREIGN KEY (asset_id) REFERENCES tb_asset (asset_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_asset_owner_member
        FOREIGN KEY (member_id) REFERENCES tb_family_member (member_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. Asset valuation history
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_asset_history (
    history_id          BIGINT NOT NULL AUTO_INCREMENT,
    asset_id            BIGINT NOT NULL,
    valuation_date      DATE NOT NULL,
    valuation_amount    DECIMAL(15,2) NOT NULL,
    memo                VARCHAR(500) DEFAULT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (history_id),
    UNIQUE KEY uk_tb_asset_history_date (asset_id, valuation_date),
    KEY idx_tb_asset_history_date (valuation_date),
    CONSTRAINT fk_tb_asset_history_asset
        FOREIGN KEY (asset_id) REFERENCES tb_asset (asset_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. Liabilities
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_liability (
    liability_id        BIGINT NOT NULL AUTO_INCREMENT,
    family_id           BIGINT NOT NULL,
    liability_name      VARCHAR(100) NOT NULL,
    liability_type      VARCHAR(30) NOT NULL,
    initial_amount      DECIMAL(15,2) NOT NULL,
    start_date          DATE DEFAULT NULL,
    maturity_date       DATE DEFAULT NULL,
    interest_rate       DECIMAL(5,2) DEFAULT NULL,
    liability_status    VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
    description         TEXT,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT NULL,
    PRIMARY KEY (liability_id),
    KEY idx_tb_liability_family (family_id),
    KEY idx_tb_liability_type (family_id, liability_type),
    CONSTRAINT fk_tb_liability_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12. Liability ownership / responsibility
-- Responsibility ratios should total 100.00.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_liability_owner (
    liability_owner_id      BIGINT NOT NULL AUTO_INCREMENT,
    liability_id            BIGINT NOT NULL,
    member_id               BIGINT NOT NULL,
    responsibility_ratio    DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (liability_owner_id),
    UNIQUE KEY uk_tb_liability_owner_pair (liability_id, member_id),
    KEY idx_tb_liability_owner_member (member_id),
    CONSTRAINT fk_tb_liability_owner_liability
        FOREIGN KEY (liability_id) REFERENCES tb_liability (liability_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_liability_owner_member
        FOREIGN KEY (member_id) REFERENCES tb_family_member (member_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 13. Liability balance history
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_liability_history (
    history_id          BIGINT NOT NULL AUTO_INCREMENT,
    liability_id        BIGINT NOT NULL,
    history_date        DATE NOT NULL,
    remaining_amount    DECIMAL(15,2) NOT NULL,
    memo                VARCHAR(500) DEFAULT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (history_id),
    UNIQUE KEY uk_tb_liability_history_date (liability_id, history_date),
    KEY idx_tb_liability_history_date (history_date),
    CONSTRAINT fk_tb_liability_history_liability
        FOREIGN KEY (liability_id) REFERENCES tb_liability (liability_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 14. Chronicle records
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_chronicle (
    chronicle_id        BIGINT NOT NULL AUTO_INCREMENT,
    family_id           BIGINT NOT NULL,
    member_id           BIGINT DEFAULT NULL,
    transaction_id      BIGINT DEFAULT NULL,
    title               VARCHAR(200) NOT NULL,
    content             TEXT,
    event_date          DATETIME NOT NULL,
    created_by          BIGINT DEFAULT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT NULL,
    PRIMARY KEY (chronicle_id),
    KEY idx_tb_chronicle_family_date (family_id, event_date),
    KEY idx_tb_chronicle_member (member_id),
    KEY idx_tb_chronicle_transaction (transaction_id),
    KEY idx_tb_chronicle_created_by (created_by),
    CONSTRAINT fk_tb_chronicle_family
        FOREIGN KEY (family_id) REFERENCES tb_family (family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_chronicle_member
        FOREIGN KEY (member_id) REFERENCES tb_family_member (member_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_chronicle_transaction
        FOREIGN KEY (transaction_id) REFERENCES tb_transaction (transaction_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tb_chronicle_created_by
        FOREIGN KEY (created_by) REFERENCES tb_user (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 15. User settings
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_user_setting (
    setting_id      BIGINT NOT NULL AUTO_INCREMENT,
    user_id         BIGINT NOT NULL,
    setting_key     VARCHAR(50) NOT NULL,
    setting_value   VARCHAR(500) DEFAULT NULL,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_id),
    UNIQUE KEY uk_tb_user_setting_key (user_id, setting_key),
    CONSTRAINT fk_tb_user_setting_user
        FOREIGN KEY (user_id) REFERENCES tb_user (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 16. Login attempt limits
-- Tracks failures and temporary locks by attempt type and key.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tb_login_attempt (
    attempt_id       BIGINT NOT NULL AUTO_INCREMENT,
    attempt_type     VARCHAR(10) NOT NULL,
    attempt_key      VARCHAR(128) NOT NULL,
    fail_count       INT UNSIGNED NOT NULL DEFAULT 0,
    first_failed_at  DATETIME DEFAULT NULL,
    last_failed_at   DATETIME DEFAULT NULL,
    locked_until     DATETIME DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME DEFAULT NULL,
    PRIMARY KEY (attempt_id),
    UNIQUE KEY uk_tb_login_attempt_type_key (attempt_type, attempt_key),
    KEY idx_tb_login_attempt_locked (locked_until),
    KEY idx_tb_login_attempt_failed (last_failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='로그인 시도 제한 관리';

-- ============================================================
-- End of schema
-- ============================================================
