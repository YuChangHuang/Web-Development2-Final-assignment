-- Current bike setup for the personal sizing report (run once, after update_next_level.sql).
-- The report now checks the rider's own bike part by part, so My bikes stores the rest of the fit setup.
USE ride_lab;

ALTER TABLE my_bikes
  ADD COLUMN IF NOT EXISTS stem_angle_deg DECIMAL(4,1) NULL AFTER handlebar_width_mm,
  ADD COLUMN IF NOT EXISTS spacers_mm INT NULL AFTER stem_angle_deg,
  ADD COLUMN IF NOT EXISTS saddle_height_mm INT NULL AFTER spacers_mm,
  ADD COLUMN IF NOT EXISTS saddle_setback_mm INT NULL AFTER saddle_height_mm,
  ADD COLUMN IF NOT EXISTS bar_reach_mm INT NULL AFTER saddle_setback_mm,
  ADD COLUMN IF NOT EXISTS cockpit VARCHAR(20) NULL AFTER bar_reach_mm;
