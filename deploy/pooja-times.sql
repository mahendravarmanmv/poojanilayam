-- Each pooja booking keeps the time it was made with. Run once, before uploading the files.
ALTER TABLE `bookings` ADD COLUMN `duration_minutes` smallint unsigned NULL AFTER `end_time`;

-- Bookings made until now keep the time their pooja had.
UPDATE `bookings` b
LEFT JOIN `temple_poojas` t ON t.`id` = b.`temple_pooja_id`
JOIN `poojas` p ON p.`id` = COALESCE(b.`pooja_id`, t.`pooja_id`)
SET b.`duration_minutes` = p.`duration_minutes`, b.`updated_at` = b.`updated_at`;
