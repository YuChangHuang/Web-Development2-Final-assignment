-- Full reset of seed data (users, bikes, my_bikes). Run against existing ride_lab DB.
-- Usage (from project root; MariaDB image uses `mariadb` client):
--   Get-Content app/database/reseed.sql -Raw | docker compose exec -T mysql mariadb -uroot -psecret123 ride_lab

USE ride_lab;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE my_bikes;
TRUNCATE TABLE stripe_payments;
TRUNCATE TABLE body_measurements;
TRUNCATE TABLE bikes;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

-- Password for both accounts: password  (bcrypt)
INSERT INTO users (username, email, password_hash, role, premium_until) VALUES
('demo_user', 'demo@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL),
('admin', 'admin@ridelab.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL);

INSERT INTO bikes (brand, model, category, year, frame_size, stack_mm, reach_mm, head_tube_angle, seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, trail_mm, fork_offset_mm, image_url) VALUES
('Trek','Domane SL 7','endurance',2025,'52',576,372,70.9,72.8,418,997,579,71,59.4,50,'/images/Trek%20Domane%20SL%207.jpg'),
('Trek','Domane SL 7','endurance',2025,'54',587,378,71.1,72.9,419,1001,582,71,59.7,50,'/images/Trek%20Domane%20SL%207.jpg'),
('Trek','Domane SL 7','endurance',2025,'56',598,384,71.2,73,420,1005,585,70,60,50,'/images/Trek%20Domane%20SL%207.jpg'),
('Trek','Domane SL 7','endurance',2025,'58',609,390,71.4,73.1,421,1009,588,69,60.3,50,'/images/Trek%20Domane%20SL%207.jpg'),
('Trek','Domane SL 7','endurance',2025,'60',620,396,71.5,73.2,422,1013,591,69,60.6,50,'/images/Trek%20Domane%20SL%207.jpg'),
('Specialized','Tarmac SL8','race',2025,'52',543,383,72.7,73.3,408,987,579,69,57.4,47,'/images/Specialized%20Tarmac%20SL8.webp'),
('Specialized','Tarmac SL8','race',2025,'54',554,389,72.9,73.4,409,991,582,69,57.7,47,'/images/Specialized%20Tarmac%20SL8.webp'),
('Specialized','Tarmac SL8','race',2025,'56',565,395,73,73.5,410,995,585,68,58,47,'/images/Specialized%20Tarmac%20SL8.webp'),
('Specialized','Tarmac SL8','race',2025,'58',576,401,73.2,73.6,411,999,588,67,58.3,47,'/images/Specialized%20Tarmac%20SL8.webp'),
('Specialized','Tarmac SL8','race',2025,'60',587,407,73.3,73.7,412,1003,591,67,58.6,47,'/images/Specialized%20Tarmac%20SL8.webp'),
('Cannondale','SuperSix EVO','race',2025,'50',548,378,72.2,73,406,990,584,70,58.4,48,'/images/Cannondale%20SuperSix%20EVO.jpg'),
('Cannondale','SuperSix EVO','race',2025,'52',559,384,72.4,73.1,407,994,587,70,58.7,48,'/images/Cannondale%20SuperSix%20EVO.jpg'),
('Cannondale','SuperSix EVO','race',2025,'54',570,390,72.5,73.2,408,998,590,69,59,48,'/images/Cannondale%20SuperSix%20EVO.jpg'),
('Cannondale','SuperSix EVO','race',2025,'56',581,396,72.7,73.3,409,1002,593,68,59.3,48,'/images/Cannondale%20SuperSix%20EVO.jpg'),
('Cannondale','SuperSix EVO','race',2025,'58',592,402,72.8,73.4,410,1006,596,68,59.6,48,'/images/Cannondale%20SuperSix%20EVO.jpg'),
('Giant','TCR Advanced Pro','race',2025,'XS',538,376,72.7,73.3,403,984,581,69,57.4,47,'/images/Giant%20TCR%20Advanced%20Pro.jpg'),
('Giant','TCR Advanced Pro','race',2025,'S',549,382,72.9,73.4,404,988,584,69,57.7,47,'/images/Giant%20TCR%20Advanced%20Pro.jpg'),
('Giant','TCR Advanced Pro','race',2025,'M',560,388,73,73.5,405,992,587,68,58,47,'/images/Giant%20TCR%20Advanced%20Pro.jpg'),
('Giant','TCR Advanced Pro','race',2025,'L',571,394,73.2,73.6,406,996,590,67,58.3,47,'/images/Giant%20TCR%20Advanced%20Pro.jpg'),
('Giant','TCR Advanced Pro','race',2025,'XL',582,400,73.3,73.7,407,1000,593,67,58.6,47,'/images/Giant%20TCR%20Advanced%20Pro.jpg'),
('Canyon','Aeroad CF SLX','aero',2025,'2XS',533,383,72.5,72.8,408,987,579,68,56.4,47,'/images/Canyon%20Aeroad%20CF%20SLX.webp'),
('Canyon','Aeroad CF SLX','aero',2025,'XS',544,389,72.6,72.9,409,991,582,68,56.7,47,'/images/Canyon%20Aeroad%20CF%20SLX.webp'),
('Canyon','Aeroad CF SLX','aero',2025,'S',555,395,72.8,73,410,995,585,67,57,47,'/images/Canyon%20Aeroad%20CF%20SLX.webp'),
('Canyon','Aeroad CF SLX','aero',2025,'M',566,401,73,73.1,411,999,588,66,57.3,47,'/images/Canyon%20Aeroad%20CF%20SLX.webp'),
('Canyon','Aeroad CF SLX','aero',2025,'L',577,407,73.1,73.2,412,1003,591,66,57.6,47,'/images/Canyon%20Aeroad%20CF%20SLX.webp'),
('Pinarello','Dogma F','race',2025,'50',553,373,72,72.8,408,992,584,71,59.4,50,'/images/Pinarello%20Dogma%20F.webp'),
('Pinarello','Dogma F','race',2025,'51',564,379,72.1,72.9,409,996,587,71,59.7,50,'/images/Pinarello%20Dogma%20F.webp'),
('Pinarello','Dogma F','race',2025,'52',575,385,72.3,73,410,1000,590,70,60,50,'/images/Pinarello%20Dogma%20F.webp'),
('Pinarello','Dogma F','race',2025,'53',586,391,72.5,73.1,411,1004,593,69,60.3,50,'/images/Pinarello%20Dogma%20F.webp'),
('Pinarello','Dogma F','race',2025,'54',597,397,72.6,73.2,412,1008,596,69,60.6,50,'/images/Pinarello%20Dogma%20F.webp'),
('Cervelo','R5','race',2025,'48',543,380,72.7,73.3,406,987,581,69,57.4,47,'/images/Cervelo%20R5.webp'),
('Cervelo','R5','race',2025,'51',554,386,72.9,73.4,407,991,584,69,57.7,47,'/images/Cervelo%20R5.webp'),
('Cervelo','R5','race',2025,'54',565,392,73,73.5,408,995,587,68,58,47,'/images/Cervelo%20R5.webp'),
('Cervelo','R5','race',2025,'56',576,398,73.2,73.6,409,999,590,67,58.3,47,'/images/Cervelo%20R5.webp'),
('Cervelo','R5','race',2025,'58',587,404,73.3,73.7,410,1003,593,67,58.6,47,'/images/Cervelo%20R5.webp'),
('Scott','Addict RC','race',2025,'XS',540,378,72.5,73,405,985,580,70,58.4,48,'/images/Scott%20Addict%20RC.png'),
('Scott','Addict RC','race',2025,'S',551,384,72.6,73.1,406,989,583,70,58.7,48,'/images/Scott%20Addict%20RC.png'),
('Scott','Addict RC','race',2025,'M',562,390,72.8,73.2,407,993,586,69,59,48,'/images/Scott%20Addict%20RC.png'),
('Scott','Addict RC','race',2025,'L',573,396,73,73.3,408,997,589,68,59.3,48,'/images/Scott%20Addict%20RC.png'),
('Scott','Addict RC','race',2025,'XL',584,402,73.1,73.4,409,1001,592,68,59.6,48,'/images/Scott%20Addict%20RC.png'),
('BMC','Teammachine SLR','race',2025,'47',546,381,72.2,72.8,407,989,582,70,58.4,48,'/images/BMC%20Teammachine%20SLR.jpg'),
('BMC','Teammachine SLR','race',2025,'51',557,387,72.4,72.9,408,993,585,70,58.7,48,'/images/BMC%20Teammachine%20SLR.jpg'),
('BMC','Teammachine SLR','race',2025,'54',568,393,72.5,73,409,997,588,69,59,48,'/images/BMC%20Teammachine%20SLR.jpg'),
('BMC','Teammachine SLR','race',2025,'56',579,399,72.7,73.1,410,1001,591,68,59.3,48,'/images/BMC%20Teammachine%20SLR.jpg'),
('BMC','Teammachine SLR','race',2025,'58',590,405,72.8,73.2,411,1005,594,68,59.6,48,'/images/BMC%20Teammachine%20SLR.jpg'),
('Orbea','Orca Aero','aero',2025,'XS',538,379,72.4,73.1,404,983,579,69,57.4,47,'/images/Orbea%20Orca%20Aero.webp'),
('Orbea','Orca Aero','aero',2025,'S',549,385,72.6,73.2,405,987,582,69,57.7,47,'/images/Orbea%20Orca%20Aero.webp'),
('Orbea','Orca Aero','aero',2025,'M',560,391,72.7,73.3,406,991,585,68,58,47,'/images/Orbea%20Orca%20Aero.webp'),
('Orbea','Orca Aero','aero',2025,'L',571,397,72.9,73.4,407,995,588,67,58.3,47,'/images/Orbea%20Orca%20Aero.webp'),
('Orbea','Orca Aero','aero',2025,'XL',582,403,73,73.5,408,999,591,67,58.6,47,'/images/Orbea%20Orca%20Aero.webp'),
('Bianchi','Oltre XR4','aero',2025,'50',550,375,72.1,72.9,409,991,582,71,59.4,50,'/images/Bianchi%20Oltre%20XR4.jpg'),
('Bianchi','Oltre XR4','aero',2025,'52',561,381,72.3,73,410,995,585,71,59.7,50,'/images/Bianchi%20Oltre%20XR4.jpg'),
('Bianchi','Oltre XR4','aero',2025,'54',572,387,72.4,73.1,411,999,588,70,60,50,'/images/Bianchi%20Oltre%20XR4.jpg'),
('Bianchi','Oltre XR4','aero',2025,'55',583,393,72.6,73.2,412,1003,591,69,60.3,50,'/images/Bianchi%20Oltre%20XR4.jpg'),
('Bianchi','Oltre XR4','aero',2025,'57',594,399,72.7,73.3,413,1007,594,69,60.6,50,'/images/Bianchi%20Oltre%20XR4.jpg'),
('Colnago','V4Rs','race',2025,'48',558,370,71.7,72.6,410,994,584,72,60.4,51,'/images/Colnago%20V4Rs.webp'),
('Colnago','V4Rs','race',2025,'50',569,376,71.9,72.7,411,998,587,72,60.7,51,'/images/Colnago%20V4Rs.webp'),
('Colnago','V4Rs','race',2025,'52',580,382,72,72.8,412,1002,590,71,61,51,'/images/Colnago%20V4Rs.webp'),
('Colnago','V4Rs','race',2025,'54',591,388,72.2,72.9,413,1006,593,70,61.3,51,'/images/Colnago%20V4Rs.webp'),
('Colnago','V4Rs','race',2025,'56',602,394,72.3,73,414,1010,596,70,61.6,51,'/images/Colnago%20V4Rs.webp');

INSERT INTO my_bikes (user_id, bike_id, nickname, notes) VALUES
(1, 3, 'My Trek', 'Great for long rides'),
(1, 14, 'Race Bike', 'Used for competitions');
