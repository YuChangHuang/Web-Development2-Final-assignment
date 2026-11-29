-- Adds riding style and flexibility to body measurements (run once on existing databases).
-- The fit check uses them to decide how long and low the riding position should be.
USE ride_lab;

ALTER TABLE body_measurements
  ADD COLUMN IF NOT EXISTS riding_style ENUM('race','sport','comfort') NOT NULL DEFAULT 'sport' AFTER weight_kg,
  ADD COLUMN IF NOT EXISTS flexibility ENUM('low','medium','high') NOT NULL DEFAULT 'medium' AFTER riding_style;
