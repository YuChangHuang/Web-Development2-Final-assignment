-- Run once on an existing DB to point catalogue bikes at app/public/images (same order as seed.sql).
USE ride_lab;

UPDATE bikes SET image_url = '/images/Trek%20Domane%20SL%207.jpg' WHERE brand = 'Trek' AND model = 'Domane SL 7';
UPDATE bikes SET image_url = '/images/Specialized%20Tarmac%20SL8.webp' WHERE brand = 'Specialized' AND model = 'Tarmac SL8';
UPDATE bikes SET image_url = '/images/Cannondale%20SuperSix%20EVO.jpg' WHERE brand = 'Cannondale' AND model = 'SuperSix EVO';
UPDATE bikes SET image_url = '/images/Giant%20TCR%20Advanced%20Pro.jpg' WHERE brand = 'Giant' AND model = 'TCR Advanced Pro';
UPDATE bikes SET image_url = '/images/Canyon%20Aeroad%20CF%20SLX.webp' WHERE brand = 'Canyon' AND model = 'Aeroad CF SLX';
UPDATE bikes SET image_url = '/images/Pinarello%20Dogma%20F.webp' WHERE brand = 'Pinarello' AND model = 'Dogma F';
UPDATE bikes SET image_url = '/images/Cervelo%20R5.webp' WHERE brand = 'Cervelo' AND model = 'R5';
UPDATE bikes SET image_url = '/images/Scott%20Addict%20RC.png' WHERE brand = 'Scott' AND model = 'Addict RC';
UPDATE bikes SET image_url = '/images/BMC%20Teammachine%20SLR.jpg' WHERE brand = 'BMC' AND model = 'Teammachine SLR';
UPDATE bikes SET image_url = '/images/Orbea%20Orca%20Aero.webp' WHERE brand = 'Orbea' AND model = 'Orca Aero';
UPDATE bikes SET image_url = '/images/Bianchi%20Oltre%20XR4.jpg' WHERE brand = 'Bianchi' AND model = 'Oltre XR4';
UPDATE bikes SET image_url = '/images/Colnago%20V4Rs.webp' WHERE brand = 'Colnago' AND model = 'V4Rs';
