CREATE DATABASE IF NOT EXISTS ride_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ride_lab;
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    premium_until DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS body_measurements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    height_cm DECIMAL(5,2) NOT NULL,
    inseam_cm DECIMAL(5,2) NOT NULL,
    arm_span_cm DECIMAL(5,2) NOT NULL,
    shoulder_width_cm DECIMAL(5,2) NOT NULL,
    weight_kg DECIMAL(5,2),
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
    image_url VARCHAR(500),
    wheel_size VARCHAR(20) NULL,
    source_url VARCHAR(500) NULL,   -- page the geometry numbers were copied from
    data_note VARCHAR(500) NULL,    -- values that are missing or not yet verified
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bikes_model (brand, model),
    INDEX idx_bikes_category (category)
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
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
