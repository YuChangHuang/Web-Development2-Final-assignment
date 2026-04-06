-- Run once if upgrading an existing WD1 database (users/bikes without WD2 columns).
USE ride_lab;

ALTER TABLE users
    ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user' AFTER password_hash,
    ADD COLUMN premium_until DATETIME NULL DEFAULT NULL AFTER role;

ALTER TABLE bikes
    ADD COLUMN category VARCHAR(50) NOT NULL DEFAULT 'road' AFTER model;

-- One body-measurement profile per user (WD2 CRUD model)
ALTER TABLE body_measurements ADD UNIQUE KEY uniq_body_measurements_user (user_id);

CREATE TABLE IF NOT EXISTS stripe_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    stripe_checkout_session_id VARCHAR(255) NOT NULL,
    amount_cents INT NOT NULL DEFAULT 0,
    currency VARCHAR(10) NOT NULL DEFAULT 'eur',
    status VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stripe_session (stripe_checkout_session_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
