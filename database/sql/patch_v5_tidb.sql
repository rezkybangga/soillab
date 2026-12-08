-- ============================================================================
-- SoilLab v5 Patch SQL untuk database TiDB Cloud
-- Menambahkan fitur: Unggah Foto Aset Alat Lab (lab_equipments.photo)
-- ============================================================================

USE `soillab`;

ALTER TABLE `lab_equipments`
  ADD COLUMN `photo` mediumtext DEFAULT NULL AFTER `notes`;

INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(8, '2026_01_05_000001_add_photo_to_lab_equipments_table', 5);
