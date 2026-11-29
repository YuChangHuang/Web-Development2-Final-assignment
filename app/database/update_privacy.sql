-- Privacy changes for existing databases (run once, after update_body_measurements.sql):
--  * remember when a user agreed to us storing their body measurements
--  * keep payment records (without the user) when an account is deleted, as tax law requires
USE ride_lab;

ALTER TABLE body_measurements
  ADD COLUMN IF NOT EXISTS consent_at TIMESTAMP NULL DEFAULT NULL AFTER flexibility;

-- Existing measurements were saved before the consent question existed; ask again on the next save.

-- The foreign key had no name in older schemas, so MariaDB called it stripe_payments_ibfk_1.
ALTER TABLE stripe_payments DROP FOREIGN KEY IF EXISTS stripe_payments_ibfk_1;
ALTER TABLE stripe_payments DROP FOREIGN KEY IF EXISTS fk_stripe_payments_user;
ALTER TABLE stripe_payments MODIFY user_id INT NULL;
ALTER TABLE stripe_payments
  ADD CONSTRAINT fk_stripe_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
