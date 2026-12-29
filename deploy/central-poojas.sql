-- Central pooja list with each priest's own price packages.
-- Run this ONCE in phpMyAdmin (live database) BEFORE uploading the files.
-- It only adds columns and one table. Nothing that is saved now is changed or removed.

ALTER TABLE `poojas`
  ADD COLUMN `requested_by_pujari_id` bigint unsigned NULL,
  ADD COLUMN `review_note` varchar(500) NULL,
  ADD KEY `poojas_status_is_active_index` (`status`, `is_active`),
  ADD CONSTRAINT `poojas_requested_by_pujari_id_foreign` FOREIGN KEY (`requested_by_pujari_id`) REFERENCES `pujari_profiles` (`id`) ON DELETE SET NULL;

ALTER TABLE `pujari_services`
  ADD COLUMN `pooja_id` bigint unsigned NULL AFTER `pujari_profile_id`,
  ADD CONSTRAINT `pujari_services_pooja_id_foreign` FOREIGN KEY (`pooja_id`) REFERENCES `poojas` (`id`) ON DELETE SET NULL;

CREATE TABLE `pujari_service_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pujari_service_id` bigint unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `title` varchar(60) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `discount_price` decimal(10,2) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `includes_samagri` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pujari_service_packages_pujari_service_id_title_unique` (`pujari_service_id`, `title`),
  CONSTRAINT `pujari_service_packages_pujari_service_id_foreign` FOREIGN KEY (`pujari_service_id`) REFERENCES `pujari_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `priest_bookings`
  ADD COLUMN `pujari_service_package_id` bigint unsigned NULL AFTER `pujari_service_id`,
  ADD COLUMN `sankalpam` varchar(500) NULL AFTER `pincode`,
  ADD CONSTRAINT `priest_bookings_pujari_service_package_id_foreign` FOREIGN KEY (`pujari_service_package_id`) REFERENCES `pujari_service_packages` (`id`) ON DELETE SET NULL;
