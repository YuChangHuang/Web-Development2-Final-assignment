-- Add image_url column to bikes table if it doesn't exist
USE ride_lab;

ALTER TABLE bikes ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) AFTER fork_offset_mm;

-- Update existing bikes with image URLs
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Trek' AND model = 'Domane SL 7';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Specialized' AND model = 'Tarmac SL8';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1502744688674-c619d1586c51?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Cannondale' AND model = 'SuperSix EVO';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Giant' AND model = 'TCR Advanced Pro';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Canyon' AND model = 'Aeroad CF SLX';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Pinarello' AND model = 'Dogma F';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1502744688674-c619d1586c51?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Cervelo' AND model = 'R5';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Scott' AND model = 'Addict RC';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format' WHERE brand = 'BMC' AND model = 'Teammachine SLR';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1502744688674-c619d1586c51?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Orbea' AND model = 'Orca Aero';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Bianchi' AND model = 'Oltre XR4';
UPDATE bikes SET image_url = 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop&auto=format' WHERE brand = 'Colnago' AND model = 'V4Rs';
