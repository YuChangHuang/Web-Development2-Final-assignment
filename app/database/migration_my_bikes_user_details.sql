-- Add user-editable geometry, dates, and component details to my_bikes (run once on existing DBs).
USE ride_lab;

ALTER TABLE my_bikes
  ADD COLUMN stack_mm INT NULL DEFAULT NULL AFTER notes,
  ADD COLUMN reach_mm INT NULL DEFAULT NULL AFTER stack_mm,
  ADD COLUMN head_tube_angle DECIMAL(4,1) NULL DEFAULT NULL AFTER reach_mm,
  ADD COLUMN seat_tube_angle DECIMAL(4,1) NULL DEFAULT NULL AFTER head_tube_angle,
  ADD COLUMN purchased_on DATE NULL DEFAULT NULL AFTER seat_tube_angle,
  ADD COLUMN last_service_on DATE NULL DEFAULT NULL AFTER purchased_on,
  ADD COLUMN weight_kg DECIMAL(5,2) NULL DEFAULT NULL AFTER last_service_on,
  ADD COLUMN groupset VARCHAR(150) NULL DEFAULT NULL AFTER weight_kg,
  ADD COLUMN wheelset VARCHAR(150) NULL DEFAULT NULL AFTER groupset,
  ADD COLUMN tires VARCHAR(120) NULL DEFAULT NULL AFTER wheelset,
  ADD COLUMN crank_length_mm DECIMAL(4,1) NULL DEFAULT NULL AFTER tires,
  ADD COLUMN stem_length_mm INT NULL DEFAULT NULL AFTER crank_length_mm,
  ADD COLUMN handlebar_width_mm INT NULL DEFAULT NULL AFTER stem_length_mm;
