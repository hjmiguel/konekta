-- Revert Konekta verified booking review additions.
DROP TABLE IF EXISTS `bc_booking_status_history`;
ALTER TABLE `bc_review` DROP INDEX `bc_review_booking_id_unique`, DROP COLUMN `booking_id`;
ALTER TABLE `bc_bookings` DROP COLUMN `completed_at`, DROP COLUMN `review_request_sent_at`, DROP COLUMN `review_reminder_sent_at`;
