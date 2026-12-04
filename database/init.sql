-- ============================================================
-- GateMart database initialization
-- Recreates the full schema and loads demonstration data.
-- Closed community: residents register against a real, unclaimed LOT.
--   Demo accounts (passwords are bcrypt hashes):
--     admin@gatemart.test      / Admin123!      (administrator, no lot)
--     keisha@gatemart.test     / Password123!   (resident, Phase 1 Lot 12)
--     dwayne@gatemart.test     / Password123!   (resident, Phase 3 Lot 7)
--   (plus marcia, andre, tamara, kevin — see the users seed)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS lots;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- lots: the community's registry of homes (Phase N Lot M)
-- ------------------------------------------------------------
CREATE TABLE lots (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phase      INT UNSIGNED NOT NULL,
    lot_number INT UNSIGNED NOT NULL,
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_lot (phase, lot_number)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- users: residents (one claimed lot each) and administrators (no lot)
-- ------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    email         VARCHAR(190)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('resident', 'admin') NOT NULL DEFAULT 'resident',
    lot_id        INT UNSIGNED  NULL,
    phone         VARCHAR(30)   NULL,
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_lot (lot_id),
    CONSTRAINT fk_users_lot FOREIGN KEY (lot_id) REFERENCES lots (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- categories: product groupings
-- ------------------------------------------------------------
CREATE TABLE categories (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- products: the store catalog
-- ------------------------------------------------------------
CREATE TABLE products (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id    INT UNSIGNED  NOT NULL,
    name           VARCHAR(150)  NOT NULL,
    description    TEXT          NULL,
    price          DECIMAL(10,2) NOT NULL,
    stock_qty      INT UNSIGNED  NOT NULL DEFAULT 0,
    image_filename VARCHAR(100)  NULL,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- orders: one per checkout, owned by a resident
-- ------------------------------------------------------------
CREATE TABLE orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED  NOT NULL,
    status         ENUM('pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered', 'cancelled')
                   NOT NULL DEFAULT 'pending',
    delivery_lot_id INT UNSIGNED NOT NULL,
    delivery_notes VARCHAR(255)  NULL,
    delivery_date  DATE          NULL,
    delivery_slot  ENUM('11:00', '15:00', '18:00') NULL,
    total_amount   DECIMAL(10,2) NOT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_orders_lot  FOREIGN KEY (delivery_lot_id) REFERENCES lots (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- order_items: line items with price snapshot at purchase time
-- ------------------------------------------------------------
CREATE TABLE order_items (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id   INT UNSIGNED  NOT NULL,
    product_id INT UNSIGNED  NOT NULL,
    quantity   INT UNSIGNED  NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ============================================================
-- Demonstration data
-- ============================================================

-- Lot registry: Phase 1-3, Lots 1-15 each (ids 1-15, 16-30, 31-45).
INSERT INTO lots (phase, lot_number)
SELECT p.n, l.n
FROM (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3) p
CROSS JOIN (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
            UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
            UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15) l
ORDER BY p.n, l.n;

-- Residents claim lots; admin has none. Lot ids: P1 Lot M = M; P2 = 15+M; P3 = 30+M.
INSERT INTO users (name, email, password_hash, role, lot_id, phone) VALUES
('Store Admin',   'admin@gatemart.test',  '$2y$12$1VvJaKwTY33Akmq/T.7hOu8koVXRnPce.Wckms5BWFz.Xpqj/LvtK', 'admin',    NULL, '876-555-0100'),
('Keisha Grant',  'keisha@gatemart.test', '$2y$12$bVp99Qhg/6lY0BOLM3h5EOfbaFJND6KEHhZ2yWaDLiYsi8jyKzaRq', 'resident', 12,   '876-555-0101'),  -- Phase 1 Lot 12
('Dwayne Palmer', 'dwayne@gatemart.test', '$2y$12$bVp99Qhg/6lY0BOLM3h5EOfbaFJND6KEHhZ2yWaDLiYsi8jyKzaRq', 'resident', 37,   '876-555-0102'),  -- Phase 3 Lot 7
('Marcia Reid',   'marcia@gatemart.test', '$2y$12$bVp99Qhg/6lY0BOLM3h5EOfbaFJND6KEHhZ2yWaDLiYsi8jyKzaRq', 'resident', 3,    '876-555-0103'),  -- Phase 1 Lot 3
('Andre Clarke',  'andre@gatemart.test',  '$2y$12$bVp99Qhg/6lY0BOLM3h5EOfbaFJND6KEHhZ2yWaDLiYsi8jyKzaRq', 'resident', 8,    '876-555-0104'),  -- Phase 1 Lot 8
('Tamara Dixon',  'tamara@gatemart.test', '$2y$12$bVp99Qhg/6lY0BOLM3h5EOfbaFJND6KEHhZ2yWaDLiYsi8jyKzaRq', 'resident', 20,   '876-555-0105'),  -- Phase 2 Lot 5
('Kevin Brown',   'kevin@gatemart.test',  '$2y$12$bVp99Qhg/6lY0BOLM3h5EOfbaFJND6KEHhZ2yWaDLiYsi8jyKzaRq', 'resident', 32,   '876-555-0106'); -- Phase 3 Lot 2

INSERT INTO categories (name, slug) VALUES
('Fresh Produce',   'fresh-produce'),
('Meat & Seafood',  'meat-seafood'),
('Dairy & Eggs',    'dairy-eggs'),
('Bakery',          'bakery'),
('Pantry Staples',  'pantry-staples'),
('Beverages',       'beverages'),
('Household',       'household'),
('Snacks',          'snacks');

INSERT INTO products (category_id, name, description, price, stock_qty) VALUES
(1, 'Bananas (1 lb)',              'Sweet local bananas, sold by the pound.',              120.00, 80),
(1, 'Tomatoes (1 lb)',             'Vine-ripened salad tomatoes.',                         250.00, 45),
(1, 'Callaloo (bundle)',           'Fresh callaloo, washed and bundled.',                  180.00, 30),
(1, 'Yellow Yam (2 lb)',           'Hearty yellow yam cuts.',                              400.00, 25),
(1, 'Scotch Bonnet Peppers (1/4 lb)', 'Hot and aromatic — handle with care.',              150.00, 40),
(2, 'Chicken Leg Quarters (5 lb)', 'Family pack of chicken leg quarters.',                1100.00, 35),
(2, 'Snapper Fish (1 lb)',         'Fresh snapper, cleaned and scaled.',                   950.00, 20),
(2, 'Oxtail (1 lb)',               'Premium oxtail cuts for Sunday dinner.',              1400.00, 15),
(3, 'Whole Milk (1 L)',            'Pasteurized whole milk.',                              380.00, 60),
(3, 'Large Eggs (dozen)',          'Grade A large eggs.',                                  600.00, 50),
(3, 'Cheddar Cheese (250 g)',      'Tastee-style cheddar block.',                          700.00, 30),
(4, 'Hard Dough Bread',            'Classic Jamaican hard dough loaf.',                    450.00, 40),
(4, 'Spice Bun',                   'Sweet spice bun — pairs well with cheese.',            500.00, 25),
(4, 'Coco Bread (2 pack)',         'Soft, buttery coco bread.',                            300.00, 35),
(5, 'White Rice (2 kg)',           'Long grain white rice.',                               800.00, 70),
(5, 'Red Kidney Beans (1 lb)',     'Dried red peas for rice and peas.',                    350.00, 55),
(5, 'Cooking Oil (1 L)',           'Vegetable cooking oil.',                               750.00, 45),
(5, 'All-Purpose Flour (2 kg)',    'Counter flour for baking and dumplings.',              600.00, 50),
(5, 'Canned Mackerel',             'Mackerel in tomato sauce.',                            320.00, 65),
(6, 'Spring Water (1.5 L)',        'Purified spring water.',                               200.00, 90),
(6, 'Orange Juice (1 L)',          '100% orange juice, chilled.',                          550.00, 40),
(6, 'Ginger Beer (2 L)',           'Fiery Jamaican-style ginger beer.',                    480.00, 35),
(6, 'Instant Coffee (100 g)',      'Rich instant coffee.',                                 850.00, 30),
(7, 'Laundry Detergent (1 kg)',    'Powder detergent for machine or hand wash.',           900.00, 40),
(7, 'Dishwashing Liquid (750 ml)', 'Lemon-scented dishwashing liquid.',                    450.00, 45),
(7, 'Toilet Tissue (4 roll)',      '2-ply bathroom tissue, 4 pack.',                       520.00, 60),
(7, 'Bleach (950 ml)',             'Household bleach for cleaning and whites.',            380.00, 50),
(8, 'Banana Chips (150 g)',        'Crispy sweet banana chips.',                           280.00, 55),
(8, 'Water Crackers (pack)',       'Crisp water crackers.',                                260.00, 60),
(8, 'Cheese Snacks (90 g)',        'Cheezy curls the whole family fights over.',           220.00, 70);

-- Sample orders: each delivers to the resident's OWN lot. Today's 3pm run
-- fills Phase 1 to 5 orders (a "Phase Party"), with Phase 2 and Phase 3 also
-- present; the 6pm run carries two Phase 3 orders.
-- Each order's total_amount equals the sum of its line totals.
INSERT INTO orders (user_id, status, delivery_lot_id, delivery_notes, delivery_date, delivery_slot, total_amount) VALUES
(2, 'delivered',        12, 'Leave with security if not home.',  DATE_SUB(CURDATE(), INTERVAL 1 DAY), '11:00', 620.00),   -- #1  Keisha  P1
(2, 'pending',          12, NULL,                                CURDATE(), '15:00', 1400.00),  -- #2  Keisha  P1
(3, 'out_for_delivery', 37, 'Call on arrival.',                  CURDATE(), '15:00', 2350.00),  -- #3  Dwayne  P3
(4, 'pending',           3, NULL,                                CURDATE(), '15:00',  450.00),  -- #4  Marcia  P1
(4, 'confirmed',         3, NULL,                                CURDATE(), '15:00', 1100.00),  -- #5  Marcia  P1
(5, 'pending',           8, NULL,                                CURDATE(), '15:00',  600.00),  -- #6  Andre   P1
(2, 'pending',          12, 'Gate code 4471.',                   CURDATE(), '15:00',  400.00),  -- #7  Keisha  P1 (party -> 5)
(6, 'pending',          20, NULL,                                CURDATE(), '15:00',  550.00),  -- #8  Tamara  P2
(7, 'pending',          32, NULL,                                CURDATE(), '18:00',  480.00),  -- #9  Kevin   P3
(3, 'pending',          37, NULL,                                CURDATE(), '18:00',  850.00); -- #10 Dwayne  P3

INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total) VALUES
(1, 1,  2, 120.00,  240.00),
(1, 9,  1, 380.00,  380.00),
(2, 15, 1, 800.00,  800.00),
(2, 10, 1, 600.00,  600.00),
(3, 8,  1, 1400.00, 1400.00),
(3, 7,  1, 950.00,  950.00),
(4, 12, 1, 450.00,  450.00),
(5, 6,  1, 1100.00, 1100.00),
(6, 18, 1, 600.00,  600.00),
(7, 20, 2, 200.00,  400.00),
(8, 21, 1, 550.00,  550.00),
(9, 22, 1, 480.00,  480.00),
(10, 23, 1, 850.00, 850.00);
