-- phpMyAdmin SQL Dump
-- GameShop — ระบบร้านขายไอดีเกมออนไลน์
-- Import ไฟล์นี้ผ่าน phpMyAdmin ได้เลย พร้อมใช้งานทันที
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+07:00";
SET NAMES utf8mb4;

-- ============================================================
-- สร้างฐานข้อมูล
-- ============================================================
CREATE DATABASE IF NOT EXISTS `myshop` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `myshop`;

-- ============================================================
-- ลบตารางเก่า (ถ้ามี) — ลบตามลำดับ FK
-- ============================================================
DROP TABLE IF EXISTS `promo_code_uses`;
DROP TABLE IF EXISTS `promo_codes`;
DROP TABLE IF EXISTS `site_settings`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `topup_requests`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ============================================================
-- 1. ตาราง users
-- ============================================================
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. ตาราง categories
-- ============================================================
CREATE TABLE `categories` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT '🎮',
  `image` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. ตาราง products
-- ============================================================
CREATE TABLE `products` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `category_id` INT(11) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(500) DEFAULT NULL,
  `game_id_value` VARCHAR(255) DEFAULT NULL,
  `is_sold` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_is_sold` (`is_sold`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. ตาราง orders
-- ============================================================
CREATE TABLE `orders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `total` DECIMAL(10,2) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'completed',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. ตาราง order_items
-- ============================================================
CREATE TABLE `order_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `product_id` INT(11) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `game_id_value` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_product` (`product_id`),
  CONSTRAINT `fk_orderitems_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_orderitems_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. ตาราง topup_requests (เพิ่ม slip_image)
-- ============================================================
CREATE TABLE `topup_requests` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'bank_transfer',
  `slip_reference` VARCHAR(255) DEFAULT NULL,
  `slip_image` VARCHAR(500) DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
  `admin_note` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_topup_user` (`user_id`),
  KEY `idx_topup_status` (`status`),
  CONSTRAINT `fk_topup_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. ตาราง site_settings — เก็บค่าตั้งค่าร้าน
-- ============================================================
CREATE TABLE `site_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. ตาราง promo_codes — ระบบโปรโมโค้ด
-- ============================================================
CREATE TABLE `promo_codes` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `type` VARCHAR(20) NOT NULL DEFAULT 'balance',
  `value` DECIMAL(10,2) NOT NULL,
  `max_uses` INT(11) NOT NULL DEFAULT 1,
  `used_count` INT(11) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. ตาราง promo_code_uses — ประวัติการใช้โค้ด
-- ============================================================
CREATE TABLE `promo_code_uses` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `code_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code_user` (`code_id`, `user_id`),
  CONSTRAINT `fk_codeuse_code` FOREIGN KEY (`code_id`) REFERENCES `promo_codes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_codeuse_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- ข้อมูลเริ่มต้น
-- ============================================================

-- ============================================================
-- Admin — username: admin / password: admin123
-- hash สร้างจาก password_hash('admin123', PASSWORD_DEFAULT)
-- ============================================================
INSERT INTO `users` (`id`, `username`, `email`, `password`, `balance`, `is_admin`, `created_at`) VALUES
(1, 'admin', 'admin@shop.com', '$2y$12$LJ3m4ys3GZfnMRXfORCi0eDCbaf3mUWUUNikCFnqgv8nGO7MiMjya', 0.00, 1, NOW());

-- ============================================================
-- หมวดหมู่เกม (6 หมวดหมู่)
-- ============================================================
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`) VALUES
(1, 'Roblox',          'roblox',          'ไอดีเกม Roblox พร้อมใช้งาน',        '🎮'),
(2, 'Free Fire',       'free-fire',       'ไอดีเกม Free Fire ราคาถูก',         '🔥'),
(3, 'Genshin Impact',  'genshin-impact',  'ไอดี Genshin Impact หลากหลาย',      '⚔️'),
(4, 'VALORANT',        'valorant',        'ไอดี VALORANT สกินครบ',              '🎯'),
(5, 'Fortnite',        'fortnite',        'ไอดี Fortnite V-Bucks เพียบ',       '🏗️'),
(6, 'Mobile Legends',  'mobile-legends',  'ไอดี Mobile Legends สกินเยอะ',      '📱');

-- ============================================================
-- สินค้า (14 รายการ)
-- ============================================================
INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `game_id_value`, `is_sold`) VALUES
(1,  1, 'Roblox ID - Robux 1000+',       'ไอดี Roblox พร้อม Robux 1000+ ไอเทมพิเศษ',    299.00,  'RBLX-XXXX-0001', 0),
(2,  1, 'Roblox ID - Premium Account',   'บัญชี Premium พร้อมเสื้อผ้าหายาก',              499.00,  'RBLX-XXXX-0002', 0),
(3,  1, 'Roblox ID - Starter Pack',      'ไอดีใหม่ พร้อม Robux 500',                      149.00,  'RBLX-XXXX-0003', 0),
(4,  2, 'Free Fire ID - Diamond 5000+',  'ไอดี FF เพชร 5000+ สกินหายาก',                  399.00,  'FF-XXXX-0001',   0),
(5,  2, 'Free Fire ID - Elite Pass',     'ไอดีพร้อม Elite Pass ทุก Season',                599.00,  'FF-XXXX-0002',   0),
(6,  2, 'Free Fire ID - Bundle Rare',    'ไอดีมี Bundle V1-V4 ครบ',                        899.00,  'FF-XXXX-0003',   0),
(7,  3, 'Genshin ID - AR55+',            'ไอดี AR55+ ตัวละคร 5 ดาวเพียบ',                 699.00,  'GI-XXXX-0001',   0),
(8,  3, 'Genshin ID - Starter Reroll',   'ไอดี Reroll ได้ตัว 5 ดาว 2 ตัว',                 199.00,  'GI-XXXX-0002',   0),
(9,  4, 'VALORANT ID - Platinum+',       'ไอดี Platinum+ สกินมีดครบ',                      799.00,  'VAL-XXXX-0001',  0),
(10, 4, 'VALORANT ID - Skin Collection', 'ไอดีสกินหายากเต็ม',                               1299.00, 'VAL-XXXX-0002',  0),
(11, 5, 'Fortnite ID - V-Bucks 10K+',   'ไอดีพร้อม V-Bucks 10,000+',                      599.00,  'FN-XXXX-0001',   0),
(12, 5, 'Fortnite ID - OG Skins',       'ไอดี OG Skin หายากสุดๆ',                          1499.00, 'FN-XXXX-0002',   0),
(13, 6, 'ML ID - Mythic Rank',          'ไอดี Mythic สกินเยอะ',                             499.00,  'ML-XXXX-0001',   0),
(14, 6, 'ML ID - Skin Collector',       'ไอดีสะสมสกิน 100+',                                999.00,  'ML-XXXX-0002',   0);

-- ============================================================
-- ค่าตั้งค่าเริ่มต้น — ข้อมูลบัญชีธนาคาร
-- ============================================================
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('bank_name', 'ธนาคารกสิกรไทย'),
('bank_account', '123-456-7890'),
('bank_account_name', 'GameShop'),
('promptpay_number', '098-765-4321'),
('auto_approve_topup', '1');

-- ============================================================
-- ตั้งค่า AUTO_INCREMENT ให้เริ่มต่อจากข้อมูลที่ INSERT
-- ============================================================
ALTER TABLE `users` AUTO_INCREMENT = 2;
ALTER TABLE `categories` AUTO_INCREMENT = 7;
ALTER TABLE `products` AUTO_INCREMENT = 15;

COMMIT;

-- ============================================================
-- เสร็จสิ้น!
-- Admin Login: admin / admin123
-- ============================================================
