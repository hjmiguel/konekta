-- Rollback for the manual SQL above
ALTER TABLE bc_events DROP INDEX bc_events_event_date_index, DROP COLUMN event_date;
