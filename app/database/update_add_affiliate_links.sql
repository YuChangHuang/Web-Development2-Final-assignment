-- Adds the affiliate "Check price" tables and the starter shop links to an existing database.
-- Safe to run more than once. New installs get all of this from schema.sql and seed.sql.
--
--   docker compose exec -T mysql sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" ride_lab' < app/database/update_add_affiliate_links.sql
USE ride_lab;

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

-- Shop links behind the "Check price" buttons.
-- GUESS: placeholder URLs, check each one before launch. Brand links go to the brand's home page
-- because product URLs change every model year; Bike-Discount links use its site search and some
-- brands (for example Trek and Specialized) may not be stocked there. Replace them with real
-- product pages once you join the programs. Prices are empty on purpose, so the button says
-- "Check price" until you add a price.
-- OFFERS:BEGIN
INSERT INTO bike_offers (brand, model, retailer_key, retailer_name, product_url, sort_order) VALUES
('BMC', 'Teammachine SLR01', 'bmc', 'BMC', 'https://www.bmc-switzerland.com/', 1),
('BMC', 'Teammachine SLR01', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=BMC+Teammachine+SLR01', 2),
('Bianchi', 'Oltre RC', 'bianchi', 'Bianchi', 'https://www.bianchi.com/', 1),
('Bianchi', 'Oltre RC', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Bianchi+Oltre+RC', 2),
('Cannondale', 'SuperSix EVO', 'cannondale', 'Cannondale', 'https://www.cannondale.com/', 1),
('Cannondale', 'SuperSix EVO', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Cannondale+SuperSix+EVO', 2),
('Cannondale', 'Topstone Carbon', 'cannondale', 'Cannondale', 'https://www.cannondale.com/', 1),
('Cannondale', 'Topstone Carbon', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Cannondale+Topstone+Carbon', 2),
('Canyon', 'Aeroad CF SLX', 'canyon', 'Canyon', 'https://www.canyon.com/', 1),
('Canyon', 'Grizl CF SL', 'canyon', 'Canyon', 'https://www.canyon.com/', 1),
('Cervelo', 'R5', 'cervelo', 'Cervelo', 'https://www.cervelo.com/', 1),
('Cervelo', 'R5', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Cervelo+R5', 2),
('Colnago', 'V4Rs', 'colnago', 'Colnago', 'https://www.colnago.com/', 1),
('Colnago', 'V4Rs', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Colnago+V4Rs', 2),
('Giant', 'TCR Advanced Pro', 'giant', 'Giant', 'https://www.giant-bicycles.com/', 1),
('Giant', 'TCR Advanced Pro', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Giant+TCR+Advanced+Pro', 2),
('Orbea', 'Orca OMX', 'orbea', 'Orbea', 'https://www.orbea.com/', 1),
('Orbea', 'Orca OMX', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Orbea+Orca+OMX', 2),
('Pinarello', 'Dogma F', 'pinarello', 'Pinarello', 'https://pinarello.com/', 1),
('Pinarello', 'Dogma F', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Pinarello+Dogma+F', 2),
('Santa Cruz', 'Hightower', 'santa-cruz', 'Santa Cruz', 'https://www.santacruzbicycles.com/', 1),
('Santa Cruz', 'Hightower', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Santa+Cruz+Hightower', 2),
('Scott', 'Addict RC', 'scott', 'Scott', 'https://www.scott-sports.com/', 1),
('Scott', 'Addict RC', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Scott+Addict+RC', 2),
('Scott', 'Spark RC', 'scott', 'Scott', 'https://www.scott-sports.com/', 1),
('Scott', 'Spark RC', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Scott+Spark+RC', 2),
('Specialized', 'Diverge Comp Carbon', 'specialized', 'Specialized', 'https://www.specialized.com/', 1),
('Specialized', 'Diverge Comp Carbon', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Specialized+Diverge+Comp+Carbon', 2),
('Specialized', 'Stumpjumper 15', 'specialized', 'Specialized', 'https://www.specialized.com/', 1),
('Specialized', 'Stumpjumper 15', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Specialized+Stumpjumper+15', 2),
('Specialized', 'Tarmac SL8', 'specialized', 'Specialized', 'https://www.specialized.com/', 1),
('Specialized', 'Tarmac SL8', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Specialized+Tarmac+SL8', 2),
('Trek', 'Checkpoint Gen 3', 'trek', 'Trek', 'https://www.trekbikes.com/', 1),
('Trek', 'Checkpoint Gen 3', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Trek+Checkpoint+Gen+3', 2),
('Trek', 'Domane SL Gen 4', 'trek', 'Trek', 'https://www.trekbikes.com/', 1),
('Trek', 'Domane SL Gen 4', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Trek+Domane+SL+Gen+4', 2),
('Trek', 'Fuel EX', 'trek', 'Trek', 'https://www.trekbikes.com/', 1),
('Trek', 'Fuel EX', 'bike-discount', 'Bike-Discount', 'https://www.bike-discount.de/en/search?sSearch=Trek+Fuel+EX', 2)
ON DUPLICATE KEY UPDATE id = id;
-- OFFERS:END
