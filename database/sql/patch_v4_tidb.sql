-- ============================================================================
-- SoilLab v4 Patch SQL untuk database TiDB Cloud
-- Menambahkan fitur: Aset Alat Lab, Logbook Tambahan Bahan (+), Invoice Lengkap, & Denda Alat
-- ============================================================================

USE `soillab`;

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
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_equipments_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `lab_logbooks`
  ADD COLUMN `lab_equipment_id` bigint unsigned DEFAULT NULL AFTER `activity`,
  ADD COLUMN `equipment_condition` varchar(30) NOT NULL DEFAULT 'baik' AFTER `equipment_used`;

ALTER TABLE `lab_logbooks`
  ADD CONSTRAINT `lab_logbooks_lab_equipment_id_foreign` FOREIGN KEY (`lab_equipment_id`) REFERENCES `lab_equipments` (`id`) ON DELETE SET NULL;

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

ALTER TABLE `invoices`
  ADD COLUMN `extra_chemical_fee` decimal(14,2) NOT NULL DEFAULT 0.00 AFTER `chemical_fee`,
  ADD COLUMN `fine_fee` decimal(14,2) NOT NULL DEFAULT 0.00 AFTER `equipment_fee`;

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

INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(7, '2026_01_04_000001_add_v4_assets_logbook_fines', 4);
