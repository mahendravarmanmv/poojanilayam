CREATE TABLE IF NOT EXISTS `google_meet_connections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `account_email` varchar(191) NOT NULL,
  `refresh_token` text NOT NULL,
  `connected_by` bigint unsigned DEFAULT NULL,
  `connected_at` timestamp NULL DEFAULT NULL,
  `last_error` varchar(100) DEFAULT NULL,
  `last_error_at` timestamp NULL DEFAULT NULL,
  `alerted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `booking_meetings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_type` varchar(20) NOT NULL,
  `booking_id` bigint unsigned NOT NULL,
  `pujari_profile_id` bigint unsigned DEFAULT NULL,
  `space_name` varchar(191) DEFAULT NULL,
  `meeting_uri` varchar(191) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempts` smallint unsigned NOT NULL DEFAULT 0,
  `next_attempt_at` timestamp NULL DEFAULT NULL,
  `claim_token` char(32) DEFAULT NULL,
  `last_error` varchar(100) DEFAULT NULL,
  `customer_emailed_at` timestamp NULL DEFAULT NULL,
  `priest_emailed_at` timestamp NULL DEFAULT NULL,
  `alerted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_meetings_booking_type_booking_id_unique` (`booking_type`, `booking_id`),
  KEY `booking_meetings_status_next_attempt_at_index` (`status`, `next_attempt_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
