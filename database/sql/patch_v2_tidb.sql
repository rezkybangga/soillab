-- ============================================================================
-- SoilLab v2 Patch SQL untuk database TiDB Cloud yang sudah terpasang
-- Menambahkan fitur: Approval Mahasiswa, Multi-Universitas, & Bahan Kimia di FORM Analisis
-- ============================================================================

USE `soillab`;

ALTER TABLE `users`
  ADD COLUMN `university` varchar(150) NOT NULL DEFAULT 'Universitas Jember' AFTER `prodi`,
  ADD COLUMN `approval_status` varchar(20) NOT NULL DEFAULT 'approved' AFTER `is_active`,
  ADD COLUMN `approved_by` bigint unsigned DEFAULT NULL AFTER `approval_status`,
  ADD COLUMN `approved_at` timestamp NULL DEFAULT NULL AFTER `approved_by`;

ALTER TABLE `users`
  ADD CONSTRAINT `users_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `lab_registrations`
  ADD COLUMN `university` varchar(150) NOT NULL DEFAULT 'Universitas Jember' AFTER `prodi`;

CREATE TABLE IF NOT EXISTS `analysis_chemical_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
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
  CONSTRAINT `analysis_chemical_items_lab_registration_id_foreign` FOREIGN KEY (`lab_registration_id`) REFERENCES `lab_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `analysis_chemical_items_chemical_id_foreign` FOREIGN KEY (`chemical_id`) REFERENCES `chemicals` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(5, '2026_01_02_000001_add_v2_soillab_features', 2);
