-- =====================================================================
-- Sourav's Stamp - database schema (MySQL 5.7+ / MariaDB 10.3+, XAMPP)
-- Tables only: no sample rows and no admin account (created in a later phase).
-- Safe to re-run: it drops and recreates the tables (this DELETES data).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `souravs_stamp`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `souravs_stamp`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `gallery`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `admins`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- admins: used by admin_attempt_login() in includes/auth.php
-- (it reads id, username, password_hash; hash from password_hash())
-- ---------------------------------------------------------------------
CREATE TABLE `admins` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`      VARCHAR(50)  NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: slug, name, subtitle, image (as in sample-data.php)
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug`       VARCHAR(60)  NOT NULL,
    `name`       VARCHAR(80)  NOT NULL,
    `subtitle`   VARCHAR(120) NOT NULL DEFAULT '',
    `image`      VARCHAR(255) NOT NULL DEFAULT '',
    `sort_order` INT          NOT NULL DEFAULT 0,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    UNIQUE KEY `uq_categories_name` (`name`),
    KEY `idx_categories_active_sort` (`is_active`, `sort_order`),
    CONSTRAINT `chk_categories_active` CHECK (`is_active` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- products: fields from sample-data.php. `features` holds one per line.
-- A category with products cannot be deleted (RESTRICT).
-- ---------------------------------------------------------------------
CREATE TABLE `products` (
    `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `category_id`       INT UNSIGNED  NOT NULL,
    `name`              VARCHAR(120)  NOT NULL,
    `price`             DECIMAL(10,2) NOT NULL,
    `short_description` VARCHAR(200)  NOT NULL DEFAULT '',
    `description`       TEXT          NULL,
    `features`          TEXT          NULL,
    `image`             VARCHAR(255)  NOT NULL DEFAULT '',
    `in_stock`          TINYINT(1)    NOT NULL DEFAULT 1,
    `is_featured`       TINYINT(1)    NOT NULL DEFAULT 0,
    `popularity`        INT UNSIGNED  NOT NULL DEFAULT 0,
    `created_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_category` (`category_id`),
    KEY `idx_products_stock_popularity` (`in_stock`, `popularity`),
    KEY `idx_products_featured` (`is_featured`, `popularity`),
    KEY `idx_products_price` (`price`),
    KEY `idx_products_created` (`created_at`),
    KEY `idx_products_name` (`name`),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_products_price` CHECK (`price` >= 0),
    CONSTRAINT `chk_products_flags` CHECK (`in_stock` IN (0, 1) AND `is_featured` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- product_images: extra gallery images ($product['gallery'])
-- ---------------------------------------------------------------------
CREATE TABLE `product_images` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `image`      VARCHAR(255) NOT NULL,
    `sort_order` INT          NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_product_images_product` (`product_id`, `sort_order`),
    CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`)
        REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- customers: created from checkout details (phone identifies a customer)
-- ---------------------------------------------------------------------
CREATE TABLE `customers` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `phone`      VARCHAR(20)  NOT NULL,
    `email`      VARCHAR(254) NULL,
    `address`    VARCHAR(300) NULL,
    `city`       VARCHAR(60)  NULL,
    `pin_code`   CHAR(6)      NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_customers_phone` (`phone`),
    KEY `idx_customers_name` (`name`),
    KEY `idx_customers_city` (`city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- orders: status values match admin_order_statuses()
-- Delivery details are copied here so old orders keep their original data.
-- ---------------------------------------------------------------------
CREATE TABLE `orders` (
    `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `order_number`   VARCHAR(20)   NOT NULL,
    `customer_id`    INT UNSIGNED  NULL,
    `customer_name`  VARCHAR(100)  NOT NULL,
    `phone`          VARCHAR(20)   NOT NULL,
    `email`          VARCHAR(254)  NULL,
    `address`        VARCHAR(300)  NOT NULL,
    `city`           VARCHAR(60)   NOT NULL,
    `pin_code`       CHAR(6)       NOT NULL,
    `total_amount`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status`         ENUM('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
    `notes`          VARCHAR(500)  NULL,
    `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_number` (`order_number`),
    KEY `idx_orders_customer` (`customer_id`),
    KEY `idx_orders_status_created` (`status`, `created_at`),
    KEY `idx_orders_created` (`created_at`),
    KEY `idx_orders_phone` (`phone`),
    CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`)
        REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_orders_total` CHECK (`total_amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- order_items: name and price are copied at order time (price history).
-- product_id becomes NULL if a product is deleted later.
-- ---------------------------------------------------------------------
CREATE TABLE `order_items` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `order_id`     INT UNSIGNED  NOT NULL,
    `product_id`   INT UNSIGNED  NULL,
    `product_name` VARCHAR(120)  NOT NULL,
    `unit_price`   DECIMAL(10,2) NOT NULL,
    `quantity`     SMALLINT UNSIGNED NOT NULL,
    `line_total`   DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    KEY `idx_order_items_product` (`product_id`),
    CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`)
        REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`)
        REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_order_items_values` CHECK (`quantity` BETWEEN 1 AND 99 AND `unit_price` >= 0 AND `line_total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- gallery: store photos (admin Gallery page)
-- ---------------------------------------------------------------------
CREATE TABLE `gallery` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    -- added later
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    `title`      VARCHAR(100) NOT NULL DEFAULT '',
    `image`      VARCHAR(255) NOT NULL,
    `sort_order` INT          NOT NULL DEFAULT 0,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_gallery_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- settings: key/value store for the admin "Website Settings" page
-- Keys (planned): store_name, tagline, address, phone, whatsapp, email,
-- hours_*, maps_url, maps_embed_url, facebook, instagram, youtube, logo, hero_image
-- ---------------------------------------------------------------------
CREATE TABLE `settings` (
    `setting_key`   VARCHAR(60) NOT NULL,
    `setting_value` TEXT        NULL,
    `updated_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- contact_messages: Contact page enquiries
-- ---------------------------------------------------------------------
CREATE TABLE `contact_messages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100)  NOT NULL,
    `phone`      VARCHAR(20)   NOT NULL,
    `email`      VARCHAR(254)  NULL,
    `message`    VARCHAR(1000) NOT NULL,
    `is_read`    TINYINT(1)    NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_read_created` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;