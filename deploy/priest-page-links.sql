CREATE TABLE IF NOT EXISTS `priest_page_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pujari_profile_id` bigint unsigned DEFAULT NULL,
  `handle` varchar(60) NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `priest_page_links_handle_unique` (`handle`),
  KEY `priest_page_links_pujari_profile_id_is_current_index` (`pujari_profile_id`, `is_current`),
  CONSTRAINT `priest_page_links_pujari_profile_id_foreign` FOREIGN KEY (`pujari_profile_id`) REFERENCES `pujari_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
