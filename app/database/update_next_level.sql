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
