-- Konekta daily reservation-price history and optional manual badge.
CREATE TABLE `kn_price_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `object_model` VARCHAR(20) NOT NULL,
  `object_id` BIGINT UNSIGNED NOT NULL,
  `date` DATE NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kn_price_history_listing_day_unique` (`object_model`,`object_id`,`date`),
  KEY `kn_price_history_model_date_index` (`object_model`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `bc_hotels` ADD COLUMN `kn_special_price` TINYINT(1) NULL DEFAULT 0;
ALTER TABLE `bc_spaces` ADD COLUMN `kn_special_price` TINYINT(1) NULL DEFAULT 0;
ALTER TABLE `bc_tours` ADD COLUMN `kn_special_price` TINYINT(1) NULL DEFAULT 0;
ALTER TABLE `bc_boats` ADD COLUMN `kn_special_price` TINYINT(1) NULL DEFAULT 0;
ALTER TABLE `bc_events` ADD COLUMN `kn_special_price` TINYINT(1) NULL DEFAULT 0;
ALTER TABLE `bc_cars` ADD COLUMN `kn_special_price` TINYINT(1) NULL DEFAULT 0;
