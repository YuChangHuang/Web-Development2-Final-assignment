-- LOCAL DEVELOPMENT ONLY. Never load this on the live site: it creates an admin account
-- with the password "password". docker-compose.yml loads it; docker-compose.prod.yml does not.
USE ride_lab;
-- Password for both accounts: password  (bcrypt)
INSERT INTO users (username, email, password_hash, role, premium_until) VALUES
('demo_user', 'demo@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL),
('admin', 'admin@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL);

-- No seeded body_measurements: users should see an empty form until they save.

-- demo_user: Trek Domane 56 and Cannondale SuperSix EVO 56
INSERT INTO my_bikes (user_id, bike_id, nickname, notes)
SELECT 1, id, 'My Trek', 'Great for long rides' FROM bikes WHERE brand = 'Trek' AND model = 'Domane SL Gen 4' AND frame_size = '56' LIMIT 1;
INSERT INTO my_bikes (user_id, bike_id, nickname, notes)
SELECT 1, id, 'Race Bike', 'Used for competitions' FROM bikes WHERE brand = 'Cannondale' AND model = 'SuperSix EVO' AND frame_size = '56' LIMIT 1;
