-- ============================================================================
-- SoilLab v6 Patch SQL untuk database TiDB Cloud
-- Menambahkan fitur:
--   1. Master Ruang Lab (3 Ruang) & pilihan ruang di Pendaftaran Lab
--   2. Relasi Parameter Analisis <-> Bahan Kimia (Multi-Parameter)
-- ============================================================================

USE `soillab`;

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

ALTER TABLE `lab_registrations`
  ADD COLUMN `lab_room_id` bigint unsigned DEFAULT NULL AFTER `sample_count`,
  ADD CONSTRAINT `lab_registrations_lab_room_id_foreign` FOREIGN KEY (`lab_room_id`) REFERENCES `lab_rooms` (`id`) ON DELETE SET NULL;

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

ALTER TABLE `analysis_chemical_items`
  ADD COLUMN `analysis_parameter_id` bigint unsigned DEFAULT NULL AFTER `lab_registration_id`,
  ADD CONSTRAINT `analysis_chemical_items_param_foreign` FOREIGN KEY (`analysis_parameter_id`) REFERENCES `analysis_parameters` (`id`) ON DELETE SET NULL;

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

UPDATE `lab_registrations` SET `lab_room_id` = 1 WHERE `id` IN (1, 2) AND `lab_room_id` IS NULL;
UPDATE `lab_registrations` SET `lab_room_id` = 2 WHERE `id` = 3 AND `lab_room_id` IS NULL;
UPDATE `lab_registrations` SET `lab_room_id` = 3 WHERE `id` = 4 AND `lab_room_id` IS NULL;

INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(9, '2026_01_06_000001_add_lab_rooms_and_parameter_chemicals', 6);
