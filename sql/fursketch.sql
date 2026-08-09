-- =====================================================================
--  FURSKETCH — database schema
--  Import this file in phpMyAdmin:
--    1. cPanel > MySQL Databases > create a database + user, add user to db
--    2. cPanel > phpMyAdmin > select that database > Import > choose this file > Go
--
--  Default admin login (CHANGE IT IMMEDIATELY after first sign-in):
--    email:    admin@fursketch.com
--    password: fursketch123
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Admin users
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `last_login_at` DATETIME NULL,
  `created_at`    DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`name`, `email`, `password_hash`, `created_at`) VALUES
('Fursketch Admin', 'admin@fursketch.com', '$2y$12$pr5c9gbK3h/a/aBEmsx6euFaZn4Fganli8zVhSberMI7tNUGVSSYG', '2026-01-01 00:00:00');

-- ---------------------------------------------------------------------
-- Site settings (editable in the admin panel)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key`   VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_tagline',      'Hand-drawn dog illustrations'),
('hero_heading',      'Dog illustrations, drawn by hand.'),
('hero_text',         'A small studio of considered line work and quiet colour. Instant digital downloads, plus custom portraits of your own dog.'),
('contact_email',     'hello@fursketch.com'),
('instagram_url',     ''),
('about_text',        'Fursketch began with one scruffy terrier and a sketchbook. Every illustration is drawn by hand, then finished digitally so it prints beautifully at any size.'),
('commission_intro',  'Send a photo of your dog and I will draw them. Portraits take 5–10 days and arrive as high-resolution files ready to print.'),
('commission_note',   'You will receive a quote by email within 24 hours. Nothing is charged until you approve it.'),
('licence_text',      'Personal use licence. Print as many copies as you like for yourself or as gifts. Resale or commercial redistribution of the file is not permitted.');

-- ---------------------------------------------------------------------
-- Categories
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `slug`       VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`, `slug`, `sort_order`) VALUES
('Line Portraits',  'line-portraits',  1),
('Watercolour',     'watercolour',     2),
('Breed Studies',   'breed-studies',   3),
('Printable Sets',  'printable-sets',  4);

-- ---------------------------------------------------------------------
-- Products (the illustrations you sell)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`   INT UNSIGNED NULL,
  `title`         VARCHAR(190) NOT NULL,
  `slug`          VARCHAR(200) NOT NULL,
  `description`   TEXT NULL,
  `price`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `sale_price`    DECIMAL(10,2) NULL,
  `preview_image` VARCHAR(255) NULL,      -- watermarked, shown publicly
  `thumb_image`   VARCHAR(255) NULL,      -- optional smaller version
  `file_path`     VARCHAR(255) NULL,      -- filename inside /downloads (never public)
  `file_name`     VARCHAR(255) NULL,      -- name the buyer sees
  `file_size`     BIGINT UNSIGNED NULL,
  `dimensions`    VARCHAR(100) NULL,      -- e.g. "4000 x 5000 px, 300 dpi"
  `formats`       VARCHAR(190) NULL,      -- e.g. "PNG, JPG, PDF"
  `is_featured`   TINYINT(1) NOT NULL DEFAULT 0,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `sales_count`   INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`    DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug` (`slug`),
  KEY `products_category` (`category_id`),
  KEY `products_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `products`
(`category_id`,`title`,`slug`,`description`,`price`,`sale_price`,`preview_image`,`dimensions`,`formats`,`is_featured`,`is_active`,`created_at`) VALUES
(1,'Sitting Whippet','sitting-whippet','A single continuous line, drawn from a photograph of a whippet waiting by the door. Prints beautifully at A4 and A3.',14.00,NULL,'assets/img/samples/sample-1.svg','4000 x 5000 px, 300 dpi','PNG, JPG, PDF',1,1,'2026-02-04 10:00:00'),
(2,'Golden in the Long Grass','golden-in-the-long-grass','Loose watercolour washes over a soft pencil under-drawing. Warm ochres and a very quiet green.',18.00,15.00,'assets/img/samples/sample-2.svg','4500 x 5600 px, 300 dpi','PNG, JPG',1,1,'2026-02-11 10:00:00'),
(3,'Border Collie Study','border-collie-study','A working study of ears, eyes and that famous stare. Ink and graphite, scanned at high resolution.',16.00,NULL,'assets/img/samples/sample-3.svg','4000 x 4000 px, 300 dpi','PNG, JPG, PDF',1,1,'2026-03-02 10:00:00'),
(1,'Dachshund, Twice','dachshund-twice','Two small line portraits on one sheet — one standing, one very much asleep.',14.00,NULL,'assets/img/samples/sample-4.svg','5000 x 3500 px, 300 dpi','PNG, JPG',0,1,'2026-03-19 10:00:00'),
(4,'Six Small Dogs — Printable Set','six-small-dogs-printable-set','Six coordinated 5x7 illustrations designed to hang together. Supplied as individual files plus a print-ready PDF.',32.00,26.00,'assets/img/samples/sample-5.svg','6 files, 300 dpi','PNG, PDF',1,1,'2026-04-08 10:00:00'),
(2,'Spaniel in Winter Light','spaniel-in-winter-light','Cool greys with one warm accent. Drawn on a very cold morning walk.',18.00,NULL,'assets/img/samples/sample-6.svg','4200 x 5200 px, 300 dpi','PNG, JPG',0,1,'2026-05-16 10:00:00'),
(3,'Greyhound Profile','greyhound-profile','Minimal profile study. Almost nothing on the page, and somehow still entirely a greyhound.',12.00,NULL,'assets/img/samples/sample-7.svg','3800 x 4800 px, 300 dpi','PNG, JPG',0,1,'2026-06-01 10:00:00'),
(1,'Terrier, Unimpressed','terrier-unimpressed','The original Fursketch drawing. A wire-haired terrier who did not want to be drawn.',14.00,NULL,'assets/img/samples/sample-8.svg','4000 x 5000 px, 300 dpi','PNG, JPG, PDF',0,1,'2026-06-22 10:00:00');

-- ---------------------------------------------------------------------
-- Orders
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number`      VARCHAR(40) NOT NULL,
  `customer_name`     VARCHAR(150) NULL,
  `customer_email`    VARCHAR(190) NOT NULL,
  `total`             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency`          VARCHAR(10) NOT NULL DEFAULT 'USD',
  `status`            VARCHAR(20) NOT NULL DEFAULT 'pending',  -- pending | paid | refunded | cancelled
  `paypal_order_id`   VARCHAR(64) NULL,
  `paypal_capture_id` VARCHAR(64) NULL,
  `commission_id`     INT UNSIGNED NULL,
  `access_token`      VARCHAR(80) NULL,   -- lets the buyer re-open their receipt page
  `notes`             TEXT NULL,
  `created_at`        DATETIME NOT NULL,
  `paid_at`           DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_number` (`order_number`),
  UNIQUE KEY `orders_access_token` (`access_token`),
  KEY `orders_email` (`customer_email`),
  KEY `orders_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`   INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NULL,
  `title`      VARCHAR(190) NOT NULL,
  `price`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `qty`        INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `order_items_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Secure download links (one row per purchased file)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `downloads`;
CREATE TABLE `downloads` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`       INT UNSIGNED NOT NULL,
  `order_item_id`  INT UNSIGNED NULL,
  `product_id`     INT UNSIGNED NULL,
  `commission_id`  INT UNSIGNED NULL,
  `token`          VARCHAR(80) NOT NULL,
  `file_path`      VARCHAR(255) NOT NULL,   -- filename inside /downloads
  `file_name`      VARCHAR(255) NOT NULL,
  `download_count` INT NOT NULL DEFAULT 0,
  `max_downloads`  INT NOT NULL DEFAULT 5,
  `expires_at`     DATETIME NULL,
  `created_at`     DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `downloads_token` (`token`),
  KEY `downloads_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Custom portrait commissions
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `commissions`;
CREATE TABLE `commissions` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`       VARCHAR(40) NOT NULL,
  `customer_name`   VARCHAR(150) NOT NULL,
  `customer_email`  VARCHAR(190) NOT NULL,
  `pet_name`        VARCHAR(120) NULL,
  `pet_breed`       VARCHAR(120) NULL,
  `style`           VARCHAR(80) NULL,     -- line / watercolour / full colour
  `size`            VARCHAR(80) NULL,     -- head / half / full body
  `background`      VARCHAR(80) NULL,
  `pets_count`      INT NOT NULL DEFAULT 1,
  `notes`           TEXT NULL,
  `photo_1`         VARCHAR(255) NULL,
  `photo_2`         VARCHAR(255) NULL,
  `photo_3`         VARCHAR(255) NULL,
  `status`          VARCHAR(20) NOT NULL DEFAULT 'new',
  -- new | quoted | paid | in_progress | delivered | cancelled
  `quote_amount`    DECIMAL(10,2) NULL,
  `quote_message`   TEXT NULL,
  `pay_token`       VARCHAR(80) NULL,     -- private link the customer pays through
  `final_file`      VARCHAR(255) NULL,    -- filename inside /downloads
  `final_file_name` VARCHAR(255) NULL,
  `admin_notes`     TEXT NULL,
  `created_at`      DATETIME NOT NULL,
  `quoted_at`       DATETIME NULL,
  `paid_at`         DATETIME NULL,
  `delivered_at`    DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `commissions_reference` (`reference`),
  UNIQUE KEY `commissions_paytoken` (`pay_token`),
  KEY `commissions_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contact messages
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `subject`    VARCHAR(190) NULL,
  `body`       TEXT NOT NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Newsletter subscribers
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE `subscribers` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`      VARCHAR(190) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscribers_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
