-- Body measurements v3 (run once, after update_rider_profile.sql): sternum height, arm length and
-- thigh length, and the two home tests that replace the self-rated flexibility.
USE ride_lab;

ALTER TABLE body_measurements
  ADD COLUMN IF NOT EXISTS sternum_height_cm DECIMAL(5,2) NULL AFTER weight_kg,
  ADD COLUMN IF NOT EXISTS arm_length_cm DECIMAL(5,2) NULL AFTER sternum_height_cm,
  ADD COLUMN IF NOT EXISTS thigh_length_cm DECIMAL(5,2) NULL AFTER arm_length_cm,
  ADD COLUMN IF NOT EXISTS toe_touch VARCHAR(10) NULL AFTER thigh_length_cm,   -- gt20 / 10_20 / lt10 / floor
  ADD COLUMN IF NOT EXISTS plank VARCHAR(10) NULL AFTER toe_touch;             -- lt30 / 30_60 / 60_90 / gt90
