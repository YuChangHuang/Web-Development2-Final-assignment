-- Body measurement changes for existing databases (run once):
--  * riding style and flexibility, used by the fit check
--  * arm span and shoulder width become optional (the fit check estimates them from height)
USE ride_lab;

ALTER TABLE body_measurements
  ADD COLUMN IF NOT EXISTS riding_style ENUM('race','sport','comfort') NOT NULL DEFAULT 'sport' AFTER weight_kg,
  ADD COLUMN IF NOT EXISTS flexibility ENUM('low','medium','high') NOT NULL DEFAULT 'medium' AFTER riding_style,
  MODIFY arm_span_cm DECIMAL(5,2) NULL,
  MODIFY shoulder_width_cm DECIMAL(5,2) NULL;
