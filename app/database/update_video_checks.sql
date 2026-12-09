-- Video fit checks (run once). Only numbers measured in the browser are stored; never the video.
USE ride_lab;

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
