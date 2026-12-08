-- ============================================================================
-- SoilLab - Aplikasi Laboratorium Ilmu Tanah
-- Standalone SQL Script untuk TiDB Cloud / MySQL 8.0+ / MariaDB
-- Default Admin Login: username = admin | password = qwerty
-- Semua akun demo menggunakan password: qwerty
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `soillab`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `soillab`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Tabel Sistem Laravel
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'mahasiswa',
  `nim_nip` varchar(40) DEFAULT NULL,
  `prodi` varchar(100) NOT NULL DEFAULT 'Ilmu Tanah',
  `university` varchar(150) NOT NULL DEFAULT 'Universitas Jember',
  `phone` varchar(30) DEFAULT NULL,
  `profile_photo` mediumtext DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `approval_status` varchar(20) NOT NULL DEFAULT 'approved',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  CONSTRAINT `users_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel Domain Laboratorium Ilmu Tanah (SoilLab)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `analysis_parameters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(255) NOT NULL,
  `method` varchar(255) NOT NULL,
  `unit` varchar(40) NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estimated_days` int unsigned NOT NULL DEFAULT 3,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `analysis_parameters_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `capacity` int unsigned NOT NULL DEFAULT 10,
  `location` varchar(150) DEFAULT NULL,
  `description` text,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_rooms_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `registration_code` varchar(40) NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `student_nim` varchar(40) NOT NULL,
  `prodi` varchar(100) NOT NULL DEFAULT 'Ilmu Tanah',
  `university` varchar(150) NOT NULL DEFAULT 'Universitas Jember',
  `phone` varchar(30) DEFAULT NULL,
  `research_title` varchar(255) NOT NULL,
  `supervisor_name` varchar(255) NOT NULL,
  `sample_type` varchar(100) NOT NULL,
  `sample_origin` varchar(255) NOT NULL,
  `sample_count` int unsigned NOT NULL DEFAULT 1,
  `lab_room_id` bigint unsigned DEFAULT NULL,
  `planned_start_date` date NOT NULL,
  `planned_end_date` date NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'pending_plp',
  `plp_approved_by` bigint unsigned DEFAULT NULL,
  `plp_approved_at` timestamp NULL DEFAULT NULL,
  `plp_note` text,
  `kps_approved_by` bigint unsigned DEFAULT NULL,
  `kps_approved_at` timestamp NULL DEFAULT NULL,
  `kps_note` text,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text,
  `form_submitted_at` timestamp NULL DEFAULT NULL,
  `analysis_summary` text,
  `certificate_number` varchar(60) DEFAULT NULL,
  `analysis_completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_registrations_registration_code_unique` (`registration_code`),
  UNIQUE KEY `lab_registrations_certificate_number_unique` (`certificate_number`),
  CONSTRAINT `lab_registrations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_registrations_lab_room_id_foreign` FOREIGN KEY (`lab_room_id`) REFERENCES `lab_rooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_registrations_plp_approved_by_foreign` FOREIGN KEY (`plp_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_registrations_kps_approved_by_foreign` FOREIGN KEY (`kps_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_registrations_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_form_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_registration_id` bigint unsigned NOT NULL,
  `analysis_parameter_id` bigint unsigned NOT NULL,
  `sample_code` varchar(60) NOT NULL,
  `sample_quantity` int unsigned NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `result_value` varchar(255) DEFAULT NULL,
  `result_unit` varchar(40) DEFAULT NULL,
  `result_interpretation` varchar(100) DEFAULT NULL,
  `tested_by` bigint unsigned DEFAULT NULL,
  `tested_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `analysis_form_items_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `analysis_form_items_analysis_parameter_id_foreign` FOREIGN KEY (`analysis_parameter_id`) REFERENCES `analysis_parameters` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `analysis_form_items_tested_by_foreign` FOREIGN KEY (`tested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chemicals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `formula` varchar(80) DEFAULT NULL,
  `category` varchar(80) NOT NULL,
  `stock_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `min_stock` decimal(12,2) NOT NULL DEFAULT 10.00,
  `unit` varchar(30) NOT NULL,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `storage_location` varchar(255) DEFAULT NULL,
  `expired_at` date DEFAULT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chemicals_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chemical_stock_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chemical_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `stock_before` decimal(12,2) NOT NULL,
  `stock_after` decimal(12,2) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `chemical_stock_logs_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chemical_stock_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_equipments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(80) NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT 1,
  `available_qty` int unsigned NOT NULL DEFAULT 1,
  `condition` varchar(30) NOT NULL DEFAULT 'baik',
  `location` varchar(150) DEFAULT NULL,
  `replacement_cost` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text,
  `photo` mediumtext,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_equipments_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lab_logbooks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `log_date` date NOT NULL,
  `check_in_time` time NOT NULL,
  `check_out_time` time DEFAULT NULL,
  `activity` text NOT NULL,
  `lab_equipment_id` bigint unsigned DEFAULT NULL,
  `equipment_used` text,
  `equipment_condition` varchar(30) NOT NULL DEFAULT 'baik',
  `chemicals_used` text,
  `chemical_id` bigint unsigned DEFAULT NULL,
  `chemical_qty_used` decimal(10,2) DEFAULT NULL,
  `lab_condition` varchar(100) NOT NULL DEFAULT 'Bersih & Rapi',
  `plp_verified_by` bigint unsigned DEFAULT NULL,
  `plp_verified_at` timestamp NULL DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `lab_logbooks_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_logbooks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lab_logbooks_lab_equipment_id_foreign` FOREIGN KEY (`lab_equipment_id`) REFERENCES `lab_equipments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_logbooks_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_logbooks_plp_verified_by_foreign` FOREIGN KEY (`plp_verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logbook_extra_chemicals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_logbook_id` bigint unsigned NOT NULL,
  `lab_registration_id` bigint unsigned NOT NULL,
  `chemical_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(30) NOT NULL,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `logbook_extra_chemicals_lab_logbook_id_foreign` FOREIGN KEY (`lab_logbook_id`) REFERENCES `lab_logbooks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `logbook_extra_chemicals_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `logbook_extra_chemicals_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `equipment_fines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fine_code` varchar(50) NOT NULL,
  `lab_registration_id` bigint unsigned NOT NULL,
  `lab_equipment_id` bigint unsigned DEFAULT NULL,
  `equipment_name` varchar(255) NOT NULL,
  `damage_level` varchar(30) NOT NULL DEFAULT 'rusak_ringan',
  `description` text NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `issued_by` bigint unsigned NOT NULL,
  `issued_at` timestamp NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `payment_method` varchar(60) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_fines_fine_code_unique` (`fine_code`),
  CONSTRAINT `equipment_fines_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_fines_lab_equipment_id_foreign` FOREIGN KEY (`lab_equipment_id`) REFERENCES `lab_equipments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `equipment_fines_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_fines_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) NOT NULL,
  `lab_registration_id` bigint unsigned NOT NULL,
  `issued_by` bigint unsigned NOT NULL,
  `issued_at` date NOT NULL,
  `due_date` date NOT NULL,
  `analysis_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `chemical_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `extra_chemical_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `equipment_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `fine_fee` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_at` timestamp NULL DEFAULT NULL,
  `payment_method` varchar(60) DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  CONSTRAINT `invoices_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `equipment_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_registration_id` bigint unsigned NOT NULL,
  `submitted_by` bigint unsigned NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `equipment_name` varchar(255) NOT NULL,
  `equipment_code` varchar(60) DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT 1,
  `condition_before` varchar(40) NOT NULL DEFAULT 'baik',
  `condition_after` varchar(40) NOT NULL DEFAULT 'baik',
  `condition_notes` text,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `equipment_reports_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_reports_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_reports_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clearance_forms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clearance_number` varchar(50) NOT NULL,
  `lab_registration_id` bigint unsigned NOT NULL,
  `requested_at` timestamp NOT NULL,
  `plp_signed_by` bigint unsigned DEFAULT NULL,
  `plp_signed_at` timestamp NULL DEFAULT NULL,
  `plp_paraf_code` varchar(60) DEFAULT NULL,
  `plp_note` text,
  `bendahara_signed_by` bigint unsigned DEFAULT NULL,
  `bendahara_signed_at` timestamp NULL DEFAULT NULL,
  `bendahara_paraf_code` varchar(60) DEFAULT NULL,
  `bendahara_note` text,
  `kps_signed_by` bigint unsigned DEFAULT NULL,
  `kps_signed_at` timestamp NULL DEFAULT NULL,
  `kps_paraf_code` varchar(60) DEFAULT NULL,
  `kps_note` text,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clearance_forms_clearance_number_unique` (`clearance_number`),
  UNIQUE KEY `clearance_forms_lab_registration_id_unique` (`lab_registration_id`),
  CONSTRAINT `clearance_forms_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clearance_forms_plp_signed_by_foreign` FOREIGN KEY (`plp_signed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clearance_forms_bendahara_signed_by_foreign` FOREIGN KEY (`bendahara_signed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clearance_forms_kps_signed_by_foreign` FOREIGN KEY (`kps_signed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'catatan',
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `related_module` varchar(60) DEFAULT NULL,
  `related_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `user_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_parameter_chemicals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `analysis_parameter_id` bigint unsigned NOT NULL,
  `chemical_id` bigint unsigned NOT NULL,
  `default_quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `param_chem_unique` (`analysis_parameter_id`, `chemical_id`),
  CONSTRAINT `apc_param_foreign` FOREIGN KEY (`analysis_parameter_id`) REFERENCES `analysis_parameters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `apc_chem_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_chemical_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lab_registration_id` bigint unsigned NOT NULL,
  `analysis_parameter_id` bigint unsigned DEFAULT NULL,
  `chemical_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(30) NOT NULL,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `analysis_chemical_items_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `analysis_chemical_items_param_foreign` FOREIGN KEY (`analysis_parameter_id`) REFERENCES `analysis_parameters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `analysis_chemical_items_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Data Awal (Seed) - Password semua user: qwerty
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_01_01_000001_create_soillab_tables', 1),
(5, '2026_01_02_000001_add_v2_soillab_features', 2),
(6, '2026_01_03_000001_add_profile_photo_to_users_table', 3),
(7, '2026_01_04_000001_add_v4_assets_logbook_fines', 4),
(8, '2026_01_05_000001_add_photo_to_lab_equipments_table', 5),
(9, '2026_01_06_000001_add_lab_rooms_and_parameter_chemicals', 6);

INSERT INTO `users` (`id`, `name`, `username`, `email`, `role`, `nim_nip`, `prodi`, `phone`, `is_active`, `password`, `created_at`, `updated_at`) VALUES
(1, 'Administrator SoilLab', 'admin', 'admin@soillab.id', 'admin', '198501012010011001', 'Ilmu Tanah', '081200000001', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW()),
(2, 'Budi Santoso, S.P. (PLP)', 'plp', 'plp@soillab.id', 'plp', '198803122014041002', 'Ilmu Tanah', '081200000002', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW()),
(3, 'Dr. Ir. Sari Wulandari, M.P.', 'kalab', 'kalab@soillab.id', 'kepala_lab', '197609212003122001', 'Ilmu Tanah', '081200000003', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW()),
(4, 'Prof. Dr. Hendra Wijaya, M.Si.', 'kps', 'kps@soillab.id', 'kps', '197205141999031001', 'Ilmu Tanah', '081200000004', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW()),
(5, 'Rina Kartika, S.E. (Bendahara)', 'bendahara', 'bendahara@soillab.id', 'bendahara', '199011052018012003', 'Ilmu Tanah', '081200000005', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW()),
(6, 'Andi Pratama', 'mahasiswa1', 'mhs1@soillab.id', 'mahasiswa', '210301001', 'Ilmu Tanah', '081311112222', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW()),
(7, 'Siti Rahmawati', 'mahasiswa2', 'mhs2@soillab.id', 'mahasiswa', '210301014', 'Ilmu Tanah', '081333334444', 1, '$2y$12$3.OoxGwLrIomoMcs6HwR4.TW58hMRVhVcLwpu0GJPw/Y0pvV4Xgke', NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `analysis_parameters` (`id`, `code`, `name`, `method`, `unit`, `price`, `estimated_days`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'SL-PH', 'pH Tanah (H2O & KCl 1N)', 'Elektrometri pH Meter (1:2.5)', 'pH', 35000.00, 1, 1, NOW(), NOW()),
(2, 'SL-NTOT', 'Nitrogen Total (N-Total)', 'Destruksi & Destilasi Kjeldahl', '%', 85000.00, 3, 1, NOW(), NOW()),
(3, 'SL-PBRAY', 'Fosfor Tersedia (P2O5)', 'Bray & Kurtz I / Olsen Spektrofotometri', 'ppm', 75000.00, 3, 1, NOW(), NOW()),
(4, 'SL-KDD', 'Kalium Dapat Ditukar (K-dd)', 'Ekstraksi NH4OAc 1N pH 7.0 (Flame/AAS)', 'me/100g', 70000.00, 3, 1, NOW(), NOW()),
(5, 'SL-CORG', 'Karbon Organik (C-Organik)', 'Walkley & Black (Spektro/Titrasi)', '%', 65000.00, 2, 1, NOW(), NOW()),
(6, 'SL-TEK', 'Tekstur Tanah (Pasir, Debu, Liat)', 'Metode Pipet / Hidrometer Bouyoucos', '% Fraksi', 95000.00, 5, 1, NOW(), NOW()),
(7, 'SL-KTK', 'Kapasitas Tukar Kation (KTK)', 'Perkolasi NH4OAc 1N pH 7.0', 'cmol(+)/kg', 110000.00, 4, 1, NOW(), NOW()),
(8, 'SL-BD', 'Bulk Density & Kadar Air Tanah', 'Gravimetri Ring Sampel', 'g/cm3', 45000.00, 2, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `chemicals` (`id`, `code`, `name`, `formula`, `category`, `stock_qty`, `min_stock`, `unit`, `unit_price`, `storage_location`, `expired_at`, `supplier`, `created_at`, `updated_at`) VALUES
(1, 'CHM-001', 'Asam Sulfat Pekat', 'H2SO4 (98%)', 'Asam Kuat', 4500.00, 1500.00, 'mL', 450.00, 'Lemari Asam A1', '2028-06-30', 'Merck Indonesia', NOW(), NOW()),
(2, 'CHM-002', 'Kalium Dikromat', 'K2Cr2O7 p.a.', 'Oksidator', 320.00, 500.00, 'gram', 2800.00, 'Rak Oksidator B2', '2027-12-31', 'Merck Indonesia', NOW(), NOW()),
(3, 'CHM-003', 'Natrium Hidroksida', 'NaOH Pellet p.a.', 'Basa Kuat', 2500.00, 1000.00, 'gram', 950.00, 'Rak Basa C1', '2028-03-15', 'SmartLab', NOW(), NOW()),
(4, 'CHM-004', 'Amonium Asetat', 'CH3COONH4', 'Garam Ekstraktan', 1800.00, 800.00, 'gram', 1250.00, 'Rak Garam D1', '2027-10-20', 'Merck Indonesia', NOW(), NOW()),
(5, 'CHM-005', 'Asam Klorida Pekat', 'HCl (37%)', 'Asam Kuat', 3000.00, 1000.00, 'mL', 380.00, 'Lemari Asam A2', '2028-08-01', 'SmartLab', NOW(), NOW()),
(6, 'CHM-006', 'Amonium Fluorida', 'NH4F', 'Pereaksi Bray', 180.00, 250.00, 'gram', 3400.00, 'Rak Pereaksi E1', '2027-09-15', 'Merck Indonesia', NOW(), NOW()),
(7, 'CHM-007', 'Asam Borat', 'H3BO3', 'Penangkap Destilasi', 1400.00, 500.00, 'gram', 820.00, 'Rak Pereaksi E2', '2028-11-30', 'Pudak Scientific', NOW(), NOW()),
(8, 'CHM-008', 'Kalium Klorida', 'KCl p.a.', 'Elektrolit pH', 2200.00, 500.00, 'gram', 760.00, 'Rak Garam D2', '2029-01-10', 'Merck Indonesia', NOW(), NOW()),
(9, 'CHM-009', 'Hidrogen Peroksida', 'H2O2 (30%)', 'Oksidator', 2000.00, 1000.00, 'mL', 410.00, 'Kulkas Reagen F1', '2027-05-01', 'SmartLab', NOW(), NOW()),
(10, 'CHM-010', 'Aquades / Air Bebas Ion', 'H2O', 'Pelarut', 80.00, 25.00, 'Liter', 12000.00, 'Gudang Pelarut G1', '2028-12-31', 'Lab Internal', NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `lab_rooms` (`id`, `code`, `name`, `capacity`, `location`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'RL-01', 'Ruang Lab 1 — Kimia & Kesuburan Tanah', 12, 'Gedung Lab Ilmu Tanah Lt. 1', 'Ruang pengujian pH, N-Total, P, K, C-Organik, dan KTK tanah.', 1, NOW(), NOW()),
(2, 'RL-02', 'Ruang Lab 2 — Fisika & Konservasi Tanah', 10, 'Gedung Lab Ilmu Tanah Lt. 1', 'Ruang analisis tekstur tanah, bulk density, permeabilitas, dan kadar air.', 1, NOW(), NOW()),
(3, 'RL-03', 'Ruang Lab 3 — Biologi & Preparasi Sampel Tanah', 12, 'Gedung Lab Ilmu Tanah Lt. 2', 'Ruang pengeringan, pengayakan, preparasi sampel, dan analisis biologi tanah.', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT IGNORE INTO `analysis_parameter_chemicals` (`analysis_parameter_id`, `chemical_id`, `default_quantity`, `notes`, `created_at`, `updated_at`) VALUES
(1, 8, 10.00, 'Larutan pengekstrak KCl 1N per sampel', NOW(), NOW()),
(1, 10, 0.25, 'Aquades pembilas elektroda & pengencer', NOW(), NOW()),
(2, 1, 15.00, 'Destruksi Kjeldahl H2SO4 pekat', NOW(), NOW()),
(2, 3, 10.00, 'Destilasi NaOH', NOW(), NOW()),
(2, 7, 5.00, 'Penangkap amonia H3BO3', NOW(), NOW()),
(3, 6, 2.00, 'Pereaksi Bray I NH4F', NOW(), NOW()),
(3, 5, 10.00, 'Pengasaman larutan pengekstrak HCl', NOW(), NOW()),
(4, 4, 15.00, 'Ekstraktan NH4OAc 1N', NOW(), NOW()),
(5, 2, 3.00, 'Oksidator K2Cr2O7 Walkley & Black', NOW(), NOW()),
(5, 1, 10.00, 'Asam Sulfat pekat reaksi eksoterm', NOW(), NOW()),
(6, 9, 20.00, 'Penghancur bahan organik H2O2', NOW(), NOW()),
(6, 10, 0.50, 'Aquades dispersi hidrometer/pipet', NOW(), NOW()),
(7, 4, 20.00, 'Perkolasi NH4OAc 1N', NOW(), NOW()),
(7, 3, 5.00, 'Destilasi penetapan KTK', NOW(), NOW());

INSERT INTO `lab_equipments` (`id`, `code`, `name`, `category`, `quantity`, `available_qty`, `condition`, `location`, `replacement_cost`, `created_at`, `updated_at`) VALUES
(1, 'ALT-PH-01', 'pH Meter Digital Hanna HI-2211', 'Instrumen Elektrometri', 3, 3, 'baik', 'Meja Instrumen A1', 4500000.00, NOW(), NOW()),
(2, 'ALT-SPK-01', 'Spektrofotometer UV-Vis Shimadzu', 'Instrumen Optik', 1, 1, 'baik', 'Ruang Instrumen B1', 15000000.00, NOW(), NOW()),
(3, 'ALT-KJD-01', 'Unit Destruksi & Destilasi Kjeldahl', 'Alat Analisis Nitrogen', 2, 2, 'baik', 'Ruang Asam C1', 8500000.00, NOW(), NOW()),
(4, 'ALT-NRC-01', 'Neraca Analitik Ketelitian 0.1 mg', 'Timbangan Presisi', 4, 4, 'baik', 'Ruang Timbang D1', 6000000.00, NOW(), NOW()),
(5, 'ALT-SHK-01', 'Orbital / Reciprocal Shaker Mekanik', 'Alat Ekstraksi', 2, 2, 'baik', 'Meja Ekstraksi E1', 5200000.00, NOW(), NOW()),
(6, 'ALT-OVN-01', 'Oven Pengering Memmert 105°C', 'Alat Fisika Tanah', 2, 2, 'baik', 'Ruang Fisika F1', 7500000.00, NOW(), NOW()),
(7, 'ALT-AYK-01', 'Set Ayakan Tanah 2 mm & 0.5 mm', 'Alat Preparasi', 6, 6, 'baik', 'Ruang Preparasi G1', 750000.00, NOW(), NOW()),
(8, 'ALT-BRT-01', 'Buret Kaca 50 mL & Erlenmeyer Set', 'Alat Gelas Titrasi', 10, 9, 'rusak_ringan', 'Lemari Alat Gelas H1', 350000.00, NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `lab_registrations` (`id`, `registration_code`, `user_id`, `student_name`, `student_nim`, `prodi`, `phone`, `research_title`, `supervisor_name`, `sample_type`, `sample_origin`, `sample_count`, `planned_start_date`, `planned_end_date`, `status`, `plp_approved_by`, `plp_approved_at`, `plp_note`, `kps_approved_by`, `kps_approved_at`, `kps_note`, `form_submitted_at`, `analysis_summary`, `certificate_number`, `analysis_completed_at`, `created_at`, `updated_at`) VALUES
(1, 'SL-2026-0001', 6, 'Andi Pratama', '210301001', 'Ilmu Tanah', '081311112222', 'Karakterisasi Sifat Kimia dan Kesuburan Tanah Ultisol pada Lahan Agroforestri Kopi', 'Dr. Ir. Ahmad Fauzi, M.Sc.', 'Tanah Terganggu & Utuh', 'Kec. Sumberjaya, Lampung Barat', 6, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'completed', 2, DATE_SUB(NOW(), INTERVAL 24 DAY), 'Jadwal ruang kimia & alat tersedia, disetujui masuk lab.', 4, DATE_SUB(NOW(), INTERVAL 23 DAY), 'Sesuai topik skripsi, lanjutkan pengisian FORM analisis.', DATE_SUB(NOW(), INTERVAL 22 DAY), 'Tanah tergolong masam (pH 4.85) dengan kandungan C-Organik sedang (2.14%) dan N-Total rendah (0.16%). Disarankan pengapuran dolomit dan penambahan bahan organik.', 'SERT/SL-IT/2026/0001', DATE_SUB(NOW(), INTERVAL 8 DAY), NOW(), NOW()),
(2, 'SL-2026-0002', 7, 'Siti Rahmawati', '210301014', 'Ilmu Tanah', '081333334444', 'Dinamika Ketersediaan Fosfor dan KTK Tanah Sawah Intensif dengan Aplikasi Biochar', 'Dr. Ir. Sari Wulandari, M.P.', 'Tanah Sawah Komposit', 'Kec. Kalasan, Sleman', 8, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'in_lab', 3, DATE_SUB(NOW(), INTERVAL 4 DAY), 'Disetujui Kepala Lab, gunakan lemari asam B saat ekstraksi.', 4, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Disetujui KPS.', DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, NULL, NULL, NOW(), NOW()),
(3, 'SL-2026-0003', 6, 'Andi Pratama', '210301001', 'Ilmu Tanah', '081311112222', 'Evaluasi Tekstur dan Bulk Density Tanah Lahan Reklamasi Pasca Tambang', 'Dr. Ir. Ahmad Fauzi, M.Sc.', 'Tanah Utuh (Ring Sample)', 'Kab. Tanjung Enim', 10, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 16 DAY), 'pending_kps', 2, DATE_SUB(NOW(), INTERVAL 6 HOUR), 'Ring sampel dan oven pengering siap digunakan.', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW(), NOW()),
(4, 'SL-2026-0004', 7, 'Siti Rahmawati', '210301014', 'Ilmu Tanah', '081333334444', 'Analisis Retensi Kalium Tanah Andisol di Lereng Merapi', 'Dr. Ir. Sari Wulandari, M.P.', 'Tanah Andisol Komposit', 'Kec. Cangkringan, Sleman', 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'pending_plp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NOW(), NOW())
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

INSERT IGNORE INTO `analysis_form_items` (`id`, `lab_registration_id`, `analysis_parameter_id`, `sample_code`, `sample_quantity`, `unit_price`, `subtotal`, `result_value`, `result_unit`, `result_interpretation`, `tested_by`, `tested_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'ULT-K1..K6', 6, 35000.00, 210000.00, '4.85', 'pH', 'Masam', 2, DATE_SUB(NOW(), INTERVAL 12 DAY), NOW(), NOW()),
(2, 1, 2, 'ULT-K1..K6', 6, 85000.00, 510000.00, '0.16', '%', 'Rendah', 2, DATE_SUB(NOW(), INTERVAL 10 DAY), NOW(), NOW()),
(3, 1, 5, 'ULT-K1..K6', 6, 65000.00, 390000.00, '2.14', '%', 'Sedang', 2, DATE_SUB(NOW(), INTERVAL 9 DAY), NOW(), NOW()),
(4, 2, 3, 'SWH-B1..B8', 8, 75000.00, 600000.00, NULL, NULL, NULL, NULL, NULL, NOW(), NOW()),
(5, 2, 7, 'SWH-B1..B8', 8, 110000.00, 880000.00, NULL, NULL, NULL, NULL, NULL, NOW(), NOW());

INSERT IGNORE INTO `lab_logbooks` (`id`, `lab_registration_id`, `user_id`, `log_date`, `check_in_time`, `check_out_time`, `activity`, `equipment_used`, `chemicals_used`, `chemical_id`, `chemical_qty_used`, `lab_condition`, `plp_verified_by`, `plp_verified_at`, `created_at`, `updated_at`) VALUES
(1, 1, 6, DATE_SUB(CURDATE(), INTERVAL 18 DAY), '08:30:00', '12:00:00', 'Preparasi sampel tanah kering angin, pengayakan lolos 2 mm & 0.5 mm, serta kalibrasi pH meter.', 'Ayakan 2mm, Ayakan 0.5mm, pH Meter Digital Hanna, Neraca Analitik', 'Larutan Buffer pH 4 & 7, KCl 1N', 8, 50.00, 'Bersih & Rapi', 2, DATE_SUB(NOW(), INTERVAL 18 DAY), NOW(), NOW()),
(2, 1, 6, DATE_SUB(CURDATE(), INTERVAL 15 DAY), '09:00:00', '15:30:00', 'Destruksi sampel N-Total metode Kjeldahl dan analisis C-Organik Walkley & Black.', 'Labu Kjeldahl, Blok Digester, Unit Destilasi, Spektrofotometer UV-Vis', 'H2SO4 Pekat 120 mL, K2Cr2O7 25 g', 1, 120.00, 'Lemari asam dibilas bersih', 2, DATE_SUB(NOW(), INTERVAL 15 DAY), NOW(), NOW()),
(3, 2, 7, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:00:00', '13:30:00', 'Penimbangan sampel 5 gram dan ekstraksi P-Tersedia Bray I menggunakan shaker mekanik.', 'Shaker Mekanik, Erlenmeyer 100 mL, Neraca Analitik', 'NH4F + HCl', 6, 15.00, 'Bersih & Rapi', NULL, NULL, NOW(), NOW());

INSERT IGNORE INTO `invoices` (`id`, `invoice_number`, `lab_registration_id`, `issued_by`, `issued_at`, `due_date`, `analysis_fee`, `chemical_fee`, `equipment_fee`, `discount`, `total_amount`, `status`, `paid_amount`, `paid_at`, `payment_method`, `verified_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'INV/PRODI-IT/2026/0001', 1, 4, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), 1110000.00, 150000.00, 50000.00, 100000.00, 1210000.00, 'paid', 1210000.00, DATE_SUB(NOW(), INTERVAL 7 DAY), 'Transfer Virtual Account Prodi', 5, 'Lunas diverifikasi Bendahara Prodi.', NOW(), NOW()),
(2, 'INV/PRODI-IT/2026/0002', 2, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), 1480000.00, 100000.00, 0.00, 0.00, 1580000.00, 'unpaid', 0.00, NULL, NULL, NULL, 'Tagihan resmi Prodi Ilmu Tanah untuk analisis sampel penelitian.', NOW(), NOW());

INSERT IGNORE INTO `equipment_reports` (`id`, `lab_registration_id`, `submitted_by`, `submitted_at`, `equipment_name`, `equipment_code`, `quantity`, `condition_before`, `condition_after`, `condition_notes`, `verified_by`, `verified_at`, `verification_status`, `created_at`, `updated_at`) VALUES
(1, 1, 6, DATE_SUB(NOW(), INTERVAL 7 DAY), 'pH Meter Digital & Labu Kjeldahl Set', 'ALT-PH-02 / ALT-KJ-05', 6, 'baik', 'baik', 'Seluruh alat dikembalikan lengkap, dicuci bersih, dan elektroda pH direndam KCl 3M.', 2, DATE_SUB(NOW(), INTERVAL 6 DAY), 'verified', NOW(), NOW());

INSERT IGNORE INTO `clearance_forms` (`id`, `clearance_number`, `lab_registration_id`, `requested_at`, `plp_signed_by`, `plp_signed_at`, `plp_paraf_code`, `plp_note`, `bendahara_signed_by`, `bendahara_signed_at`, `bendahara_paraf_code`, `bendahara_note`, `kps_signed_by`, `kps_signed_at`, `kps_paraf_code`, `kps_note`, `status`, `created_at`, `updated_at`) VALUES
(1, 'BT/SL-IT/2026/0001', 1, DATE_SUB(NOW(), INTERVAL 6 DAY), 2, DATE_SUB(NOW(), INTERVAL 6 DAY), 'PRF-PLP-20260001', 'Alat lengkap & kondisi baik, ruang bersih.', 5, DATE_SUB(NOW(), INTERVAL 5 DAY), 'PRF-BND-20260001', 'Invoice INV/PRODI-IT/2026/0001 telah lunas.', 4, DATE_SUB(NOW(), INTERVAL 5 DAY), 'PRF-KPS-20260001', 'Disetujui bebas tanggungan laboratorium.', 'approved', NOW(), NOW());

INSERT IGNORE INTO `user_notes` (`id`, `user_id`, `category`, `title`, `content`, `priority`, `is_pinned`, `created_at`, `updated_at`) VALUES
(1, 3, 'pengumuman', 'Kewajiban Pengisian Logbook & SOP Keselamatan Lab', 'Setiap mahasiswa yang telah disetujui masuk ke Laboratorium Ilmu Tanah wajib mengisi Logbook harian setiap kali bekerja, memakai jas lab, dan melaporkan kondisi alat saat selesai.', 'urgent', 1, NOW(), NOW()),
(2, 2, 'peringatan', 'Stok K2Cr2O7 dan NH4F Menipis', 'Stok Kalium Dikromat (320 g) dan Amonium Fluorida (180 g) berada di bawah batas minimum. Mohon segera ajukan pengadaan ke Bendahara Prodi.', 'high', 1, NOW(), NOW()),
(3, 1, 'catatan', 'Kalibrasi Spektrofotometer & pH Meter Jadwal Rutin', 'Kalibrasi rutin alat analitik dijadwalkan setiap hari Senin pukul 08.00 WIB oleh PLP.', 'normal', 0, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
