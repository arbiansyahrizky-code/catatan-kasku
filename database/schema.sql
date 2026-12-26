-- =====================================================================
-- Aplikasi Pencatatan Keuangan Pribadi / Instansi (BRI & BTN)
-- Skema Database MySQL / MariaDB (InnoDB, utf8mb4)
-- Zona waktu aplikasi: Asia/Jakarta (WIB / +07:00)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `catatan_keuangan`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `catatan_keuangan`;

-- ---------------------------------------------------------------------
-- 1. Tabel users (Multi-user / Admin)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'operator', 'viewer') NOT NULL DEFAULT 'operator',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Tabel accounts (Rekening Bank: BRI & BTN)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `accounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bank_code` VARCHAR(16) NOT NULL COMMENT 'Kode unik bank, mis. BRI, BTN',
  `bank_name` VARCHAR(60) NOT NULL COMMENT 'Label tampilan, mis. Bank BRI',
  `account_holder` VARCHAR(100) DEFAULT NULL COMMENT 'Nama pemilik / unit / instansi',
  `account_number` VARCHAR(40) DEFAULT NULL COMMENT 'Opsional, ditampilkan tersamar di UI',
  `initial_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `color_hex` VARCHAR(7) NOT NULL DEFAULT '#1d4ed8',
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_accounts_bank_code` (`bank_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Tabel categories (Kategori Pemasukan & Pengeluaran per Rekening)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `account_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `type` ENUM('income', 'expense') NOT NULL,
  `slug` VARCHAR(64) NOT NULL COMMENT 'Identifier stabil untuk rekap khusus (mis. siplah, gaji_bri, sertifikasi_btn)',
  `is_transfer` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = kategori internal transfer antar rekening',
  `is_system` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = kategori bawaan',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_account_type_name` (`account_id`, `type`, `name`),
  KEY `idx_categories_account_type` (`account_id`, `type`),
  KEY `idx_categories_slug` (`slug`),
  CONSTRAINT `fk_categories_account`
    FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Tabel transactions (Transaksi Pemasukan, Pengeluaran & Transfer)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `account_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `type` ENUM('income', 'expense') NOT NULL,
  `transaction_date` DATE NOT NULL COMMENT 'Tanggal transaksi (WIB)',
  `transaction_time` TIME DEFAULT NULL COMMENT 'Opsional, jam transaksi WIB',
  `amount` DECIMAL(15,2) NOT NULL COMMENT 'Selalu positif > 0',
  `reference_no` VARCHAR(100) DEFAULT NULL COMMENT 'Mis. No. Invoice / SP2D SIPLah / Kode Ref Transfer',
  `description` VARCHAR(500) NOT NULL COMMENT 'Uraian atau catatan transaksi',
  `receipt_path` VARCHAR(255) DEFAULT NULL COMMENT 'Nama file relatif aman di uploads/receipts/',
  `receipt_original_name` VARCHAR(255) DEFAULT NULL,
  `receipt_mime` VARCHAR(100) DEFAULT NULL,
  `transfer_group_id` CHAR(36) DEFAULT NULL COMMENT 'UUID penghubung mutasi keluar & masuk transfer antar bank',
  `counterparty_account_id` INT UNSIGNED DEFAULT NULL COMMENT 'Rekening lawan untuk mutasi transfer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tx_date` (`transaction_date`, `id`),
  KEY `idx_tx_account_date` (`account_id`, `transaction_date`),
  KEY `idx_tx_category_date` (`category_id`, `transaction_date`),
  KEY `idx_tx_type_date` (`type`, `transaction_date`),
  KEY `idx_tx_transfer_group` (`transfer_group_id`),
  KEY `idx_tx_reference` (`reference_no`),
  CONSTRAINT `fk_tx_account`
    FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_tx_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_tx_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_tx_counterparty`
    FOREIGN KEY (`counterparty_account_id`) REFERENCES `accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_tx_amount_positive` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Tabel app_sessions (Opsional untuk SESSION_DRIVER=database)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `app_sessions` (
  `id` VARCHAR(128) NOT NULL,
  `payload` MEDIUMTEXT NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_last_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Tabel activity_logs (Audit Trail / Log Aktivitas)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) NOT NULL,
  `user_name` VARCHAR(100) NOT NULL,
  `action` VARCHAR(60) NOT NULL,
  `module` VARCHAR(32) NOT NULL,
  `target_id` VARCHAR(64) DEFAULT NULL,
  `description` VARCHAR(500) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created_at` (`created_at`, `id`),
  KEY `idx_activity_user_created` (`user_id`, `created_at`),
  KEY `idx_activity_module_created` (`module`, `created_at`),
  KEY `idx_activity_action` (`action`),
  CONSTRAINT `fk_activity_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- SEED DATA AWAL
-- ---------------------------------------------------------------------

-- Akun Default:
--   Username: admin | Password: Admin123!
--   (Segera ganti password setelah login pertama!)
INSERT INTO `users` (`name`, `username`, `email`, `password_hash`, `role`, `is_active`)
VALUES
  (
    'Administrator Keuangan',
    'admin',
    'admin@keuangan.local',
    '$2y$10$RIHx4PqDyFajlNuctz4C3uLRFGpax8gsOwfwP6xj4FqozFQ3t.Yym',
    'admin',
    1
  )
ON DUPLICATE KEY UPDATE `username` = `username`;

-- Anda juga dapat menjalankan `php tools/set_admin_password.php` kapan saja
-- jika ingin mereset password admin langsung dari CLI.

-- Rekening Bank Default (BRI & BTN)
INSERT INTO `accounts` (`bank_code`, `bank_name`, `account_holder`, `account_number`, `initial_balance`, `color_hex`, `description`, `is_active`, `sort_order`)
VALUES
  ('BRI', 'Bank BRI', 'Bendahara / Operasional', '0012-01-004567-53-8', 0.00, '#0f2b5b', 'Rekening pencairan Dana SIPLah, Gaji, dan operasional', 1, 1),
  ('BTN', 'Bank BTN', 'Rekening Sertifikasi & Tabungan', '00045-01-50-012345-6', 0.00, '#f97316', 'Rekening Gaji Sertifikasi, tabungan/investasi, dan kebutuhan pokok', 1, 2)
ON DUPLICATE KEY UPDATE `bank_name` = VALUES(`bank_name`);

-- Kategori Default Bank BRI
INSERT INTO `categories` (`account_id`, `name`, `type`, `slug`, `is_transfer`, `is_system`, `sort_order`)
SELECT a.id, c.name, c.type, c.slug, c.is_transfer, 1, c.sort_order
FROM `accounts` a
JOIN (
  SELECT 'Pencairan Dana SIPLah' AS name, 'income' AS type, 'siplah' AS slug, 0 AS is_transfer, 1 AS sort_order
  UNION ALL SELECT 'Gaji', 'income', 'gaji_bri', 0, 2
  UNION ALL SELECT 'Transfer Masuk', 'income', 'transfer_in_bri', 1, 90
  UNION ALL SELECT 'Operasional', 'expense', 'operasional_bri', 0, 1
  UNION ALL SELECT 'Belanja Barang/Jasa', 'expense', 'belanja_barang_jasa', 0, 2
  UNION ALL SELECT 'Transfer', 'expense', 'transfer_out_bri', 1, 3
  UNION ALL SELECT 'Pajak/Biaya Admin', 'expense', 'pajak_admin_bri', 0, 4
  UNION ALL SELECT 'Lainnya', 'expense', 'lainnya_bri', 0, 5
) c
WHERE a.bank_code = 'BRI'
ON DUPLICATE KEY UPDATE `slug` = VALUES(`slug`), `is_transfer` = VALUES(`is_transfer`);

-- Kategori Default Bank BTN
INSERT INTO `categories` (`account_id`, `name`, `type`, `slug`, `is_transfer`, `is_system`, `sort_order`)
SELECT a.id, c.name, c.type, c.slug, c.is_transfer, 1, c.sort_order
FROM `accounts` a
JOIN (
  SELECT 'Gaji Sertifikasi' AS name, 'income' AS type, 'sertifikasi_btn' AS slug, 0 AS is_transfer, 1 AS sort_order
  UNION ALL SELECT 'Transfer Masuk', 'income', 'transfer_in_btn', 1, 90
  UNION ALL SELECT 'Tabungan/Investasi', 'expense', 'tabungan_btn', 0, 1
  UNION ALL SELECT 'Cicilan', 'expense', 'cicilan_btn', 0, 2
  UNION ALL SELECT 'Kebutuhan Pokok', 'expense', 'kebutuhan_pokok_btn', 0, 3
  UNION ALL SELECT 'Transfer', 'expense', 'transfer_out_btn', 1, 4
  UNION ALL SELECT 'Biaya Admin', 'expense', 'biaya_admin_btn', 0, 5
  UNION ALL SELECT 'Lainnya', 'expense', 'lainnya_btn', 0, 6
) c
WHERE a.bank_code = 'BTN'
ON DUPLICATE KEY UPDATE `slug` = VALUES(`slug`), `is_transfer` = VALUES(`is_transfer`);
