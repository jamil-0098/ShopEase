-- ============================================================
--  ShopEase database
--  Import with phpMyAdmin (Import tab) or:  mysql -u root < database.sql
--  WARNING: re-importing deletes and recreates all ShopEase tables.
-- ============================================================

CREATE DATABASE IF NOT EXISTS shopease
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopease;

-- Drop child tables first so foreign keys do not block the drop
DROP TABLE IF EXISTS order_items, orders, cart, products, categories, users;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,          -- never store plain passwords
    role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    phone         VARCHAR(30)  NULL,
    address       VARCHAR(255) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL UNIQUE,
    slug       VARCHAR(120) NOT NULL UNIQUE,      -- used in URLs
    icon       VARCHAR(60)  NOT NULL DEFAULT 'fa-tag',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name        VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price       DECIMAL(10,2) NOT NULL,           -- DECIMAL avoids rounding errors
    stock       INT UNSIGNED NOT NULL DEFAULT 0,
    image       VARCHAR(255) NULL,                -- file name only
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_featured (is_featured, is_active)
) ENGINE=InnoDB;

CREATE TABLE cart (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity   INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_row_per_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    total            DECIMAL(10,2) NOT NULL,
    status           ENUM('pending','processing','shipped','delivered','cancelled')
                     NOT NULL DEFAULT 'pending',
    payment_method   VARCHAR(20)  NOT NULL DEFAULT 'COD',
    shipping_name    VARCHAR(100) NOT NULL,
    shipping_phone   VARCHAR(30)  NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Name and price are copied here so old orders stay correct
-- even if the product is later edited or deleted.
CREATE TABLE order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NULL,
    product_name VARCHAR(150) NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    quantity     INT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------- Sample data ----------------

-- Admin login: admin@shopease.test / Admin@123  (change before going live)
INSERT INTO users (name, email, password_hash, role) VALUES
('Store Admin', 'admin@shopease.test',
 '$2y$10$HWOtZc8/l/E1Zgy8cOGiVeQgBKJ0jMg3vuNoKQY8jC3cwrnIf3L.W', 'admin');

INSERT INTO categories (id, name, slug, icon) VALUES
(1, 'Electronics',   'electronics', 'fa-headphones'),
(2, 'Fashion',       'fashion',     'fa-shirt'),
(3, 'Home & Living', 'home-living', 'fa-couch'),
(4, 'Accessories',   'accessories', 'fa-glasses');

INSERT INTO products (category_id, name, description, price, stock, image, is_featured) VALUES
(1, 'Wireless Headphones',  'Over-ear Bluetooth headphones with soft cushions and long battery life.', 59.99, 25, 'headphones.svg', 1),
(1, 'Smart Watch',          'Track steps, heart rate and notifications from your wrist.',              89.00, 18, 'smartwatch.svg', 1),
(1, 'Portable Speaker',     'Compact speaker with rich sound for home or travel.',                     39.50, 30, 'speaker.svg',    1),
(2, 'Classic Cotton Tee',   'Soft, breathable everyday T-shirt in a relaxed fit.',                     14.99, 80, 'tshirt.svg',     1),
(2, 'Everyday Jacket',      'Lightweight zip jacket for cool mornings and evenings.',                  49.00, 22, 'jacket.svg',     0),
(2, 'Street Sneakers',      'Cushioned low-top sneakers that go with anything.',                       64.00, 35, 'sneakers.svg',   1),
(3, 'Desk Lamp',            'Warm-light table lamp for reading and working.',                          27.50, 40, 'lamp.svg',       1),
(3, 'Ceramic Coffee Mug',   'Glazed ceramic mug that holds 350 ml.',                                    9.99, 100,'mug.svg',        0),
(3, 'Indoor Potted Plant',  'Easy-care leafy plant in a terracotta pot.',                              18.00, 15, 'plant.svg',      1),
(4, 'Travel Backpack',      'Roomy backpack with a front pocket and padded straps.',                   42.00, 28, 'backpack.svg',   1),
(4, 'Polarized Sunglasses', 'Glare-reducing lenses in a timeless frame.',                              21.00, 50, 'sunglasses.svg', 0),
(4, 'Leather Wallet',       'Slim wallet with card slots and a cash pocket.',                          24.00, 0,  'wallet.svg',     0);
