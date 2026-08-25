-- Run this ONLY if you already imported the previous version of
-- task_manager.sql (the one without priority/due dates) and don't want to
-- drop your existing data. If you're setting the database up for the first
-- time, just import task_manager.sql directly — you don't need this file.
--
-- Usage:
--   mysql -u root -p task_manager < upgrade_v1_to_v2.sql

ALTER TABLE tasks
  ADD COLUMN priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium' AFTER status,
  ADD COLUMN due_date DATE NULL AFTER priority;
