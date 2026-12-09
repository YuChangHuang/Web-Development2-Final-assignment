CREATE DATABASE IF NOT EXISTS ride_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ride_lab;
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    premium_until DATETIME NULL DEFAULT NULL,
    report_credits INT NOT NULL DEFAULT 0,  -- single sizing reports bought and not used yet
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS body_measurements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    height_cm DECIMAL(5,2) NOT NULL,
    inseam_cm DECIMAL(5,2) NOT NULL,
    arm_span_cm DECIMAL(5,2) NULL,
    shoulder_width_cm DECIMAL(5,2) NULL,
    weight_kg DECIMAL(5,2),
    sternum_height_cm DECIMAL(5,2) NULL,  -- floor to the sternal notch
    arm_length_cm DECIMAL(5,2) NULL,      -- shoulder (acromion) to the centre of the fist
    thigh_length_cm DECIMAL(5,2) NULL,    -- seated buttock-knee length
    toe_touch VARCHAR(10) NULL,           -- gt20 / 10_20 / lt10 / floor (fingertips above the floor, cm)
    plank VARCHAR(10) NULL,               -- lt30 / 30_60 / 60_90 / gt90 (seconds)
    riding_style ENUM('race','sport','comfort') NOT NULL DEFAULT 'sport',
    flexibility ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    experience ENUM('new','some','experienced') NOT NULL DEFAULT 'some',
    pain VARCHAR(100) NULL,  -- comma-separated: back, neck, hands, knees, saddle (health data, needs consent)
    consent_at TIMESTAMP NULL DEFAULT NULL,  -- when the user agreed to us storing their measurements
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL DEFAULT 'road',
    year INT,
    year_to INT NULL,               -- last model year with this geometry (a frame generation spans years)
    frame_size VARCHAR(20),
    stack_mm INT,
    reach_mm INT,
    head_tube_angle DECIMAL(4,1),
    seat_tube_angle DECIMAL(4,1),
    chainstay_length_mm INT,
    wheelbase_mm INT,
    front_center_mm INT,
    bb_drop_mm INT,
    trail_mm DECIMAL(5,1),
    fork_offset_mm INT,
    seat_tube_mm INT NULL,          -- full geometry chart (data/bikes.csv, published values only)
    seat_tube_measure VARCHAR(8) NULL, -- how the brand measures the seat tube: c-t, c-c, c-tt or empty if unknown
    top_tube_eff_mm INT NULL,       -- effective (horizontal) top tube
    head_tube_mm INT NULL,
    bb_height_mm INT NULL,
    standover_mm INT NULL,
    fork_length_mm INT NULL,        -- axle to crown
    tyre_mm INT NULL,               -- stock tyre width
    tyre_max_mm INT NULL,           -- widest tyre the frame takes
    detail_source_url VARCHAR(500) NULL, -- page the extra chart values came from
    image_url VARCHAR(500),
    wheel_size VARCHAR(20) NULL,
    source_url VARCHAR(500) NULL,   -- page the geometry numbers were copied from
    data_note VARCHAR(500) NULL,    -- values that are missing or not yet verified
    checked_on DATE NULL,           -- when the numbers were last compared with the source
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bikes_model (brand, model),
    INDEX idx_bikes_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock builds: the parts each model ships with, per frame size (data/builds.csv, tools/build_builds_sql.py).
-- Linked to bikes (geometry) by brand + model + (geometry_year or year) + frame_size, never by id,
-- so the link survives a catalogue reload.
CREATE TABLE IF NOT EXISTS bike_builds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    build_key VARCHAR(120) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    year INT NULL,
    year_to INT NULL,                -- last model year sold with these parts
    geometry_year INT NULL,          -- when the brand reuses an older geometry chart
    category VARCHAR(50) NOT NULL DEFAULT 'race',
    build_name VARCHAR(150) NOT NULL,
    frame_size VARCHAR(20) NOT NULL,
    parts_json TEXT NOT NULL,        -- {"stem": {"length_mm": 100, ...}, ...}, see App\Services\BikeParts
    sort_order INT NOT NULL DEFAULT 0,
    source_url VARCHAR(500) NOT NULL,
    unverified VARCHAR(500) NULL,    -- part.field names the source did not state clearly, ; separated
    estimated VARCHAR(500) NULL,     -- part.field names the brand does not publish, filled with a typical value for the size
    data_note VARCHAR(1000) NULL,
    checked_on DATE NULL,
    UNIQUE KEY uq_build_size (build_key, frame_size),
    INDEX idx_builds_model (brand, model)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS my_bikes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bike_id INT,
    nickname VARCHAR(100),
    notes TEXT,
    stack_mm INT NULL,
    reach_mm INT NULL,
    head_tube_angle DECIMAL(4,1) NULL,
    seat_tube_angle DECIMAL(4,1) NULL,
    purchased_on DATE NULL,
    last_service_on DATE NULL,
    weight_kg DECIMAL(5,2) NULL,
    groupset VARCHAR(150) NULL,
    wheelset VARCHAR(150) NULL,
    tires VARCHAR(120) NULL,
    crank_length_mm DECIMAL(4,1) NULL,
    stem_length_mm INT NULL,
    handlebar_width_mm INT NULL,
    stem_angle_deg DECIMAL(4,1) NULL,
    spacers_mm INT NULL,
    saddle_height_mm INT NULL,
    saddle_setback_mm INT NULL,
    bar_reach_mm INT NULL,
    cockpit VARCHAR(20) NULL,
    build_key VARCHAR(120) NULL,   -- stock build the rider picked (bike_builds.build_key)
    build_size VARCHAR(20) NULL,   -- frame size of that build
    parts_json TEXT NULL,          -- only what the rider changed from stock; NULL = saved before parts existed
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stripe_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,  -- NULL once the account is deleted; the payment record is kept for the tax records
    stripe_checkout_session_id VARCHAR(255) NOT NULL,
    amount_cents INT NOT NULL DEFAULT 0,
    currency VARCHAR(10) NOT NULL DEFAULT 'eur',
    status VARCHAR(50) NOT NULL,                -- paid / refunded
    product VARCHAR(20) NULL,                   -- single / pass (see StripePremiumService::PRODUCTS)
    stripe_payment_intent VARCHAR(255) NULL,    -- used to match refunds
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stripe_session (stripe_checkout_session_id),
    KEY idx_payment_intent (stripe_payment_intent),
    CONSTRAINT fk_stripe_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Where a bike model can be bought. One model can have several shops; offers apply to every
-- frame size of that brand + model, so they survive a catalogue rebuild.
-- product_url is the plain shop URL. Affiliate tracking is added at click time from
-- App\Config::AFFILIATE_RETAILERS, so affiliate IDs can change without touching the data.
CREATE TABLE IF NOT EXISTS bike_offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    retailer_key VARCHAR(50) NOT NULL,
    retailer_name VARCHAR(100) NOT NULL,
    product_url VARCHAR(1000) NOT NULL,
    price DECIMAL(10,2) NULL,
    currency CHAR(3) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_offer (brand, model, retailer_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per "Check price" click, so you can see which bikes and pages earn.
-- No IP address, user agent or user id is stored.
CREATE TABLE IF NOT EXISTS affiliate_clicks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    offer_id INT NOT NULL,
    bike_id INT NULL,
    source_page VARCHAR(30) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (offer_id) REFERENCES bike_offers(id) ON DELETE CASCADE,
    INDEX idx_affiliate_clicks_offer (offer_id),
    INDEX idx_affiliate_clicks_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Personal sizing reports: a snapshot of the rider's measurements and the full fit results
-- (with stem, spacers, saddle height and bar width) at the moment the report was made.
CREATE TABLE IF NOT EXISTS fit_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    measurements JSON NOT NULL,
    results JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_fit_reports_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Video fit checks: only numbers measured in the rider's browser; the video never reaches the server.
CREATE TABLE IF NOT EXISTS video_checks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    my_bike_id INT NULL,
    mode VARCHAR(12) NOT NULL DEFAULT 'markerless',  -- markers / markerless
    result JSON NOT NULL,                             -- angles, positions, quality, angle curves
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_video_checks_user (user_id, my_bike_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (my_bike_id) REFERENCES my_bikes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cookie-free funnel counting (POST /api/events). No IP address, user agent, user id or cookie is stored:
-- only what happened, on which page, and where the visit came from (the referring site's host name).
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
