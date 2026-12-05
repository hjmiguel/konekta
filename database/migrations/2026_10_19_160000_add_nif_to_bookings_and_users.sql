-- Add nullable NIF fields to existing Konekta databases.
ALTER TABLE `bc_bookings` ADD COLUMN `nif` VARCHAR(14) NULL;
ALTER TABLE `users` ADD COLUMN `nif` VARCHAR(14) NULL;

-- Move legacy "NIF: value" first lines into bc_bookings.nif and remove them from notes.
-- Run only after both columns are added; this syntax works on modern MySQL/MariaDB.
UPDATE `bc_bookings`
SET `nif` = COALESCE(NULLIF(`nif`, ''), UPPER(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(`customer_notes`, '\n', 1), ':', -1)))),
    `customer_notes` = CASE
        WHEN LOCATE('\n', `customer_notes`) > 0 THEN NULLIF(TRIM(SUBSTRING(`customer_notes`, LOCATE('\n', `customer_notes`) + 1)), '')
        ELSE NULL
    END
WHERE `customer_notes` REGEXP '^[[:space:]]*NIF:[[:space:]]*[A-Za-z0-9]{9,14}([[:space:]]|$)';
