-- ============================================================================
-- SoilLab v3 Patch SQL untuk database TiDB Cloud
-- Menambahkan fitur: Unggah Foto Profil untuk semua level pengguna
-- ============================================================================

USE `soillab`;

ALTER TABLE `users`
  ADD COLUMN `profile_photo` mediumtext DEFAULT NULL AFTER `phone`;

INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
(6, '2026_01_03_000001_add_profile_photo_to_users_table', 3);
