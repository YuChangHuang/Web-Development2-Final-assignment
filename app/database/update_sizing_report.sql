-- Premium becomes the personal sizing report (run once, after update_privacy.sql):
--  * a single report (EUR 9.99) adds a report credit; the 6-month pass (EUR 19) extends premium_until
--  * payments remember which product they were for and their payment intent, to handle refunds
--  * saved reports
USE ride_lab;

ALTER TABLE users ADD COLUMN IF NOT EXISTS report_credits INT NOT NULL DEFAULT 0 AFTER premium_until;

ALTER TABLE stripe_payments
  ADD COLUMN IF NOT EXISTS product VARCHAR(20) NULL AFTER status,
  ADD COLUMN IF NOT EXISTS stripe_payment_intent VARCHAR(255) NULL AFTER product;
CREATE INDEX IF NOT EXISTS idx_payment_intent ON stripe_payments (stripe_payment_intent);

CREATE TABLE IF NOT EXISTS fit_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    measurements JSON NOT NULL,
    results JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_fit_reports_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
