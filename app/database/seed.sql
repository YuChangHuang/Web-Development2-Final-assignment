-- Ride Lab Seed Data

USE ride_lab;

-- Insert sample users
INSERT INTO users (username, email, password_hash) VALUES
('demo_user', 'demo@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'), -- password: password
('test_user', 'test@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- password: password

-- Insert bikes with geometries (at least 10 bikes)
INSERT INTO bikes (brand, model, year, frame_size, stack_mm, reach_mm, head_tube_angle, seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, trail_mm, fork_offset_mm, image_url) VALUES
('Trek', 'Domane SL 7', 2024, '56', 598, 384, 71.2, 73.0, 420, 1005, 585, 70, 60, 50, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format'),
('Specialized', 'Tarmac SL8', 2024, '56', 565, 395, 73.0, 73.5, 410, 995, 585, 68, 58, 47, 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format'),
('Cannondale', 'SuperSix EVO', 2024, '56', 570, 390, 72.5, 73.2, 408, 998, 590, 69, 59, 48, 'https://images.unsplash.com/photo-1502744688674-c619d1586c51?w=800&h=600&fit=crop&auto=format'),
('Giant', 'TCR Advanced Pro', 2024, 'M', 560, 388, 73.0, 73.5, 405, 992, 587, 68, 58, 47, 'https://images.unsplash.com/photo-1558618048-6c0c0c0c0c0c?w=800&h=600&fit=crop&auto=format'),
('Canyon', 'Aeroad CF SLX', 2024, 'M', 555, 395, 72.8, 73.0, 410, 995, 585, 67, 57, 47, 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format'),
('Pinarello', 'Dogma F', 2024, '53', 575, 385, 72.3, 73.0, 410, 1000, 590, 70, 60, 50, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format'),
('Cervelo', 'R5', 2024, '56', 565, 392, 73.0, 73.5, 408, 995, 587, 68, 58, 47, 'https://images.unsplash.com/photo-1502744688674-c619d1586c51?w=800&h=600&fit=crop&auto=format'),
('Scott', 'Addict RC', 2024, 'M', 562, 390, 72.8, 73.2, 407, 993, 586, 69, 59, 48, 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format'),
('BMC', 'Teammachine SLR', 2024, '56', 568, 393, 72.5, 73.0, 409, 997, 588, 69, 59, 48, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format'),
('Orbea', 'Orca Aero', 2024, 'M', 560, 391, 72.7, 73.3, 406, 991, 585, 68, 58, 47, 'https://images.unsplash.com/photo-1502744688674-c619d1586c51?w=800&h=600&fit=crop&auto=format'),
('Bianchi', 'Oltre XR4', 2024, '55', 572, 387, 72.4, 73.1, 411, 999, 588, 70, 60, 50, 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format'),
('Colnago', 'V4Rs', 2024, '52', 580, 382, 72.0, 72.8, 412, 1002, 590, 71, 61, 51, 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format');

-- Insert sample body measurements
INSERT INTO body_measurements (user_id, height_cm, inseam_cm, arm_span_cm, shoulder_width_cm) VALUES
(1, 175.0, 82.0, 175.0, 42.0),
(2, 180.0, 85.0, 180.0, 44.0);

-- Insert sample my_bikes
INSERT INTO my_bikes (user_id, bike_id, nickname, notes) VALUES
(1, 1, 'My Trek', 'Great for long rides'),
(1, 3, 'Race Bike', 'Used for competitions'),
(2, 2, 'Specialized', 'Daily commuter');
