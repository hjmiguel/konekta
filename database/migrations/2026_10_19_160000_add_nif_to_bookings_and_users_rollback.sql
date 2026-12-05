-- Back up the database before rollback. This preserves booking NIF values in customer_notes.
UPDATE `bc_bookings`
SET `customer_notes` = CASE
    WHEN `nif` IS NULL OR TRIM(`nif`) = '' THEN `customer_notes`
    WHEN `customer_notes` IS NULL OR TRIM(`customer_notes`) = '' THEN CONCAT('NIF: ', `nif`)
    ELSE CONCAT('NIF: ', `nif`, CHAR(10), `customer_notes`)
END
WHERE `nif` IS NOT NULL AND TRIM(`nif`) <> '';
ALTER TABLE `bc_bookings` DROP COLUMN `nif`;
ALTER TABLE `users` DROP COLUMN `nif`;
