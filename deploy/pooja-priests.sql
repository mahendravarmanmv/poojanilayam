CREATE TABLE IF NOT EXISTS `pooja_priests` (
  `pooja_id` bigint unsigned NOT NULL,
  `pujari_profile_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`pooja_id`, `pujari_profile_id`),
  KEY `pooja_priests_pujari_profile_id_index` (`pujari_profile_id`),
  CONSTRAINT `pooja_priests_pooja_id_foreign` FOREIGN KEY (`pooja_id`) REFERENCES `poojas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pooja_priests_pujari_profile_id_foreign` FOREIGN KEY (`pujari_profile_id`) REFERENCES `pujari_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
