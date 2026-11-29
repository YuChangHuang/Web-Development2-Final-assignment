-- Riding experience and pain/old injuries for the fit check (run once, after update_sizing_report.sql).
-- Pain counts as health data; it is covered by the same consent as the measurements (consent_at).
USE ride_lab;

ALTER TABLE body_measurements
  ADD COLUMN IF NOT EXISTS experience ENUM('new','some','experienced') NOT NULL DEFAULT 'some' AFTER flexibility,
  ADD COLUMN IF NOT EXISTS pain VARCHAR(100) NULL AFTER experience;
