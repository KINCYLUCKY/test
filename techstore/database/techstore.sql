-- =================================================================
--  TechStore - MySQL database dump
--  Database: techstore_db
--  Import this file through phpMyAdmin (XAMPP).
-- =================================================================

CREATE DATABASE IF NOT EXISTS `techstore_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `techstore_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `admins`;
SET FOREIGN_KEY_CHECKS = 1;

-- =================================================================
-- 1. admins  (administrator accounts)
--    IMPORTANT: the password below is "Admin@123" (hashed with
--    password_hash()). Change it before going live!
-- =================================================================
CREATE TABLE `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(60)  NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- 2. categories
-- =================================================================
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `description` TEXT         NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- 3. products
-- =================================================================
CREATE TABLE `products` (
  `id`          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED   NULL,
  `name`        VARCHAR(150)   NOT NULL,
  `description` TEXT           NULL,
  `price`       DECIMAL(12,2)  NOT NULL DEFAULT 0,
  `image`       VARCHAR(255)   NULL,          -- file name only
  `stock`       INT            NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- 4. orders
-- =================================================================
CREATE TABLE `orders` (
  `id`               INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `order_number`     VARCHAR(30)    NOT NULL,
  `customer_name`    VARCHAR(150)   NOT NULL,
  `customer_email`   VARCHAR(150)   NOT NULL,
  `customer_phone`   VARCHAR(30)    NOT NULL,
  `delivery_address` VARCHAR(255)   NOT NULL,
  `city`             VARCHAR(100)   NOT NULL,
  `notes`            TEXT           NULL,
  `total_amount`     DECIMAL(12,2)  NOT NULL DEFAULT 0,
  `status`           ENUM('Pending','Processing','Shipped','Completed','Cancelled')
                     NOT NULL DEFAULT 'Pending',
  `created_at`       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- 5. order_items
--    product_id is nullable so a deleted product never breaks
--    the order history (ON DELETE SET NULL).
-- =================================================================
CREATE TABLE `order_items` (
  `id`         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `order_id`   INT UNSIGNED   NOT NULL,
  `product_id` INT UNSIGNED   NULL,
  `quantity`   INT            NOT NULL DEFAULT 1,
  `price`      DECIMAL(12,2)  NOT NULL DEFAULT 0,
  `subtotal`   DECIMAL(12,2)  NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_items_order` (`order_id`),
  CONSTRAINT `fk_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- 6. contact_messages
-- =================================================================
CREATE TABLE `contact_messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `phone`      VARCHAR(30)  NULL,
  `subject`    VARCHAR(200) NOT NULL,
  `message`    TEXT         NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =================================================================
-- SAMPLE DATA
-- =================================================================

-- Administrator -----------------------------------------------------
--  username: admin      password: Admin@123
INSERT INTO `admins` (`id`, `username`, `email`, `password`) VALUES
(1, 'admin', 'admin@techstore.co.ke',
 '$2y$10$UI0wMCzlv.b4CbpIRiWGpevcyU2AxhTukA/RBjA9hEHc/nC3x2Xbm');

-- Categories --------------------------------------------------------
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Laptops',     'Notebooks and ultrabooks for work, study and entertainment.'),
(2, 'Smartphones', 'Latest Android and iOS smartphones at great prices.'),
(3, 'Tablets',     'Tablets for reading, drawing, browsing and media.'),
(4, 'Accessories', 'Keyboards, mice, hubs, chargers and everyday add-ons.'),
(5, 'Networking',  'Routers, switches, extenders and networking gear.'),
(6, 'Printers',    'Laser and inkjet printers for home and office.'),
(7, 'Storage',     'SSDs, hard drives and portable storage solutions.'),
(8, 'Monitors',    'Full HD, QHD and 4K displays for every workflow.');

-- Products ----------------------------------------------------------
INSERT INTO `products`
  (`id`, `category_id`, `name`, `description`, `price`, `image`, `stock`, `created_at`)
VALUES
(1, 1, 'TechBook Pro 14',
 'A powerful 14-inch laptop with a crisp display, fast SSD and all-day battery life. Built for professionals who need performance on the move.',
 85000.00, 'techbook-pro-14.svg', 12, '2026-01-10 09:00:00'),

(2, 1, 'TechBook Air 13',
 'Slim and lightweight 13-inch ultrabook that weighs under 1.2 kg. Perfect for students, writers and frequent travellers.',
 72000.00, 'techbook-air-13.svg', 8, '2026-01-11 09:00:00'),

(3, 2, 'SmartPhone X',
 'Flagship smartphone with a 6.5-inch AMOLED display, triple camera system, 5G connectivity and 128GB of storage.',
 45000.00, 'smartphone-x.svg', 20, '2026-01-12 09:00:00'),

(4, 2, 'SmartPhone Lite',
 'Affordable everyday smartphone with a large battery, dual cameras and a smooth 90Hz display.',
 25000.00, 'smartphone-lite.svg', 30, '2026-01-13 09:00:00'),

(5, 3, 'Android Tablet 10',
 '10-inch Android tablet with a vivid Full HD screen, stereo speakers and 64GB of expandable storage.',
 22000.00, 'android-tablet-10.svg', 15, '2026-01-14 09:00:00'),

(6, 5, 'Wireless Router',
 'Dual-band wireless router covering up to 150 square metres. Easy setup, parental controls and 4 LAN ports.',
 5500.00, 'wireless-router.svg', 25, '2026-01-15 09:00:00'),

(7, 5, 'Wi-Fi Extender',
 'Plug-in Wi-Fi repeater that eliminates dead zones in the home or office. One-touch WPS pairing.',
 3500.00, 'wifi-extender.svg', 40, '2026-01-16 09:00:00'),

(8, 6, 'Laser Printer',
 'Mono laser printer with crisp 1200 dpi output, automatic double-sided printing and USB plus Wi-Fi connectivity.',
 28000.00, 'laser-printer.svg', 6, '2026-01-17 09:00:00'),

(9, 7, '1TB SSD',
 '1TB SATA solid state drive delivering up to 550MB/s reads. A dramatic speed upgrade for any laptop or desktop.',
 9500.00, 'ssd-1tb.svg', 18, '2026-01-18 09:00:00'),

(10, 8, '24-inch Monitor',
 '24-inch IPS Full HD monitor with slim bezels, 75Hz refresh rate and low blue light mode.',
 18000.00, 'monitor-24.svg', 14, '2026-01-19 09:00:00'),

(11, 4, 'Wireless Keyboard',
 'Slim wireless keyboard with quiet scissor keys, 2.4GHz dongle and up to 12 months of battery life.',
 2500.00, 'wireless-keyboard.svg', 35, '2026-01-20 09:00:00'),

(12, 4, 'Wireless Mouse',
 'Ergonomic wireless mouse with adjustable DPI, silent clicks and a comfortable rubberised grip.',
 1500.00, 'wireless-mouse.svg', 50, '2026-01-21 09:00:00'),

(13, 4, 'USB-C Hub 6-in-1',
 'Aluminium USB-C hub with HDMI 4K, two USB 3.0 ports, SD card reader, TF card reader and 100W power delivery.',
 3200.00, 'usb-c-hub.svg', 22, '2026-01-22 09:00:00'),

(14, 2, 'SmartPhone Ultra',
 'Premium 6.8-inch smartphone with a 108MP camera, 256GB storage, 5000mAh battery and wireless charging.',
 62000.00, 'smartphone-ultra.svg', 5, '2026-01-23 09:00:00'),

(15, 8, '27-inch 4K Monitor',
 '27-inch 4K UHD professional display with 99% sRGB coverage, HDR support and an adjustable ergonomic stand.',
 34000.00, 'monitor-27-4k.svg', 7, '2026-01-24 09:00:00'),

(16, 5, 'Gigabit Switch 8-Port',
 '8-port gigabit desktop switch with plug-and-play setup and energy efficient networking for home or office.',
 4800.00, 'gigabit-switch.svg', 20, '2026-01-25 09:00:00');

-- Sample orders (so the admin dashboard is not empty) ---------------
INSERT INTO `orders`
  (`id`, `order_number`, `customer_name`, `customer_email`, `customer_phone`,
   `delivery_address`, `city`, `notes`, `total_amount`, `status`, `created_at`)
VALUES
(1, 'ORD-2026-0001', 'Jane Wanjiku', 'jane@example.com', '+254 712 345 678',
 '12 Kimathi Street, Block C', 'Nairobi', 'Call before delivery', 90000.00,
 'Completed', '2026-02-03 10:15:00'),

(2, 'ORD-2026-0002', 'Brian Otieno', 'brian@example.com', '+254 733 987 654',
 'Moi Avenue, Riverpark Suites', 'Kisumu', '', 9500.00,
 'Pending', '2026-02-05 14:42:00');

-- item totals: 85000 + 1500 + 3500 = 90000  |  9500
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 1,  1, 85000.00, 85000.00),
(2, 1, 12, 1,  1500.00,  1500.00),
(3, 1, 7,  1,  3500.00,  3500.00),
(4, 2, 9,  1,  9500.00,  9500.00);

-- Sample contact messages -------------------------------------------
INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `created_at`) VALUES
(1, 'Mercy Achieng', 'mercy@example.com', '+254 700 111 222', 'Delivery to Mombasa',
 'Do you deliver to Mombasa and how long does it take?', '2026-02-04 08:30:00'),
(2, 'Peter Kamau', 'peter@example.com', '', 'Warranty question',
 'Is the TechBook Pro 14 covered by a one year warranty?', '2026-02-06 16:05:00');
