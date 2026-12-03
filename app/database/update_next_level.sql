-- Adds the tables from the December 2026 upgrade to an existing database. Safe to run more than once.
-- New installs get all of this from schema.sql.
--
--   docker compose exec -T mysql sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" ride_lab' < app/database/update_next_level.sql
USE ride_lab;

-- Cookie-free funnel counting (POST /api/events). No IP address, user agent, user id or cookie is stored.
CREATE TABLE IF NOT EXISTS site_events (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(40) NOT NULL,
    path VARCHAR(200) NULL,
    source VARCHAR(30) NULL,
    ref_host VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_site_events_created (created_at),
    INDEX idx_site_events_name_created (name, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Does this size fit you?" answers from riders who own a bike, to check the fit method against reality.
-- No account or name; height and inseam are rounded to whole centimetres.
CREATE TABLE IF NOT EXISTS fit_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bike_id INT NOT NULL,
    answer VARCHAR(20) NOT NULL,
    predicted_bike_id INT NULL,
    height_cm SMALLINT NULL,
    inseam_cm SMALLINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fit_feedback_bike (bike_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Missing a bike?" requests, so the catalogue grows where people need it. No contact details.
CREATE TABLE IF NOT EXISTS bike_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(60) NOT NULL,
    model VARCHAR(100) NOT NULL,
    note VARCHAR(300) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bike_requests_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate limiting for login, sign-up, password reset and the anonymous forms. The key is a keyed hash of the
-- IP address and the action, never the address itself, and rows are deleted when their window ends.
CREATE TABLE IF NOT EXISTS rate_limits (
    k CHAR(64) PRIMARY KEY,
    hits INT NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    INDEX idx_rate_limits_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Forgot password" links. Only a hash of the token is stored; a link works once, for one hour.
CREATE TABLE IF NOT EXISTS password_resets (
    token_hash CHAR(64) PRIMARY KEY,
    user_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_resets_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Smaller WebP versions of the bike photos (the old .jpg/.png files stay for now, so nothing breaks before this runs).
UPDATE bikes SET image_url = REPLACE(REPLACE(image_url, '.jpg', '.webp'), '.png', '.webp')
WHERE image_url LIKE '/images/%' AND (image_url LIKE '%.jpg' OR image_url LIKE '%.png')
  AND image_url NOT LIKE '/images/illustrations/%';
