<?php
/**
 * Setup Script — MySQL Version
 * วิธีใช้:
 *   1. สร้างฐานข้อมูล "myshop" ผ่าน phpMyAdmin ก่อน
 *      หรือ Import ไฟล์ database/myshop.sql โดยตรง
 *   2. รันไฟล์นี้: php setup.php
 */

$db_host = 'localhost';
$db_name = 'myshop';
$db_user = 'root';
$db_pass = '';

try {
    // เชื่อมต่อ MySQL โดยยังไม่ระบุ database (เผื่อยังไม่ได้สร้าง)
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // สร้างฐานข้อมูลถ้ายังไม่มี
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name`");
    echo "✅ Database '$db_name' ready\n";
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage() . "\n");
}

// Create tables
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(100) NOT NULL,
        `email` VARCHAR(255) NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `balance` DECIMAL(10,2) DEFAULT 0.00,
        `is_admin` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_username` (`username`),
        UNIQUE KEY `uk_email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `slug` VARCHAR(255) NOT NULL,
        `description` TEXT,
        `icon` VARCHAR(50) DEFAULT '🎮',
        `image` VARCHAR(500),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `category_id` INT NOT NULL,
        `name` VARCHAR(255) NOT NULL,
        `description` TEXT,
        `price` DECIMAL(10,2) NOT NULL,
        `image` VARCHAR(500),
        `game_id_value` VARCHAR(255),
        `is_sold` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_category` (`category_id`),
        KEY `idx_is_sold` (`is_sold`),
        CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `orders` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `total` DECIMAL(10,2) NOT NULL,
        `status` VARCHAR(50) DEFAULT 'completed',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_user` (`user_id`),
        CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `order_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `order_id` INT NOT NULL,
        `product_id` INT NOT NULL,
        `price` DECIMAL(10,2) NOT NULL,
        `game_id_value` VARCHAR(255),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_order` (`order_id`),
        KEY `idx_product` (`product_id`),
        CONSTRAINT `fk_orderitems_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_orderitems_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `topup_requests` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `amount` DECIMAL(10,2) NOT NULL,
        `payment_method` VARCHAR(50) DEFAULT 'bank_transfer',
        `slip_reference` VARCHAR(255),
        `slip_image` VARCHAR(500) DEFAULT NULL,
        `status` VARCHAR(50) DEFAULT 'pending',
        `admin_note` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `approved_at` DATETIME DEFAULT NULL,
        KEY `idx_user` (`user_id`),
        KEY `idx_status` (`status`),
        CONSTRAINT `fk_topup_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ============================================================
// ตาราง site_settings — เก็บค่าตั้งค่าร้าน (บัญชีธนาคาร ฯลฯ)
// ============================================================
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `site_settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(100) NOT NULL,
        `setting_value` TEXT,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_key` (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ============================================================
// ตาราง promo_codes — ระบบโปรโมโค้ด
// ============================================================
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `promo_codes` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `code` VARCHAR(50) NOT NULL,
        `type` VARCHAR(20) DEFAULT 'balance',
        `value` DECIMAL(10,2) NOT NULL,
        `max_uses` INT DEFAULT 1,
        `used_count` INT DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `expires_at` DATETIME DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_code` (`code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ============================================================
// ตาราง promo_code_uses — ประวัติการใช้โค้ด (ป้องกันใช้ซ้ำ)
// ============================================================
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `promo_code_uses` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `code_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_code_user` (`code_id`, `user_id`),
        CONSTRAINT `fk_codeuse_code` FOREIGN KEY (`code_id`) REFERENCES `promo_codes`(`id`) ON UPDATE CASCADE,
        CONSTRAINT `fk_codeuse_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

echo "✅ All tables created successfully\n";

// ============================================================
// อัพเดทตารางเดิม (เพิ่ม column ใหม่ถ้ายังไม่มี)
// ============================================================
try {
    $pdo->exec("ALTER TABLE `topup_requests` ADD COLUMN `slip_image` VARCHAR(500) DEFAULT NULL AFTER `slip_reference`");
    echo "✅ Added slip_image column to topup_requests\n";
} catch (PDOException $e) {
    // column already exists — ignore
    echo "ℹ️  slip_image column already exists\n";
}

// ============================================================
// ตั้งค่าเริ่มต้น — ข้อมูลบัญชีธนาคาร
// ============================================================
$default_settings = [
    ['bank_name', 'ธนาคารกสิกรไทย'],
    ['bank_account', '123-456-7890'],
    ['bank_account_name', 'GameShop'],
    ['promptpay_number', '098-765-4321'],
    ['auto_approve_topup', '1'],
];

$stmt = $pdo->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
foreach ($default_settings as $s) {
    $stmt->execute($s);
}
echo "✅ Default settings inserted\n";

// Create default admin
$admin_exists = $pdo->query("SELECT COUNT(*) FROM users WHERE username='admin'")->fetchColumn();
if (!$admin_exists) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, is_admin, balance) VALUES (?, ?, ?, 1, 0)");
    $stmt->execute(['admin', 'admin@shop.com', $hash]);
    echo "✅ Default admin created (username: admin, password: admin123)\n";
} else {
    echo "ℹ️  Admin user already exists\n";
}

// Insert sample categories
$cat_count = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
if ($cat_count == 0) {
    $categories = [
        ['Roblox', 'roblox', 'ไอดีเกม Roblox พร้อมใช้งาน', '🎮'],
        ['Free Fire', 'free-fire', 'ไอดีเกม Free Fire ราคาถูก', '🔥'],
        ['Genshin Impact', 'genshin-impact', 'ไอดี Genshin Impact หลากหลาย', '⚔️'],
        ['VALORANT', 'valorant', 'ไอดี VALORANT สกินครบ', '🎯'],
        ['Fortnite', 'fortnite', 'ไอดี Fortnite V-Bucks เพียบ', '🏗️'],
        ['Mobile Legends', 'mobile-legends', 'ไอดี Mobile Legends สกินเยอะ', '📱'],
    ];
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, icon) VALUES (?, ?, ?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }
    echo "✅ Sample categories inserted\n";

    // Insert sample products
    $products = [
        [1, 'Roblox ID - Robux 1000+', 'ไอดี Roblox พร้อม Robux 1000+ ไอเทมพิเศษ', 299, 'RBLX-XXXX-0001'],
        [1, 'Roblox ID - Premium Account', 'บัญชี Premium พร้อมเสื้อผ้าหายาก', 499, 'RBLX-XXXX-0002'],
        [1, 'Roblox ID - Starter Pack', 'ไอดีใหม่ พร้อม Robux 500', 149, 'RBLX-XXXX-0003'],
        [2, 'Free Fire ID - Diamond 5000+', 'ไอดี FF เพชร 5000+ สกินหายาก', 399, 'FF-XXXX-0001'],
        [2, 'Free Fire ID - Elite Pass', 'ไอดีพร้อม Elite Pass ทุก Season', 599, 'FF-XXXX-0002'],
        [2, 'Free Fire ID - Bundle Rare', 'ไอดีมี Bundle V1-V4 ครบ', 899, 'FF-XXXX-0003'],
        [3, 'Genshin ID - AR55+', 'ไอดี AR55+ ตัวละคร 5 ดาวเพียบ', 699, 'GI-XXXX-0001'],
        [3, 'Genshin ID - Starter Reroll', 'ไอดี Reroll ได้ตัว 5⭐ 2 ตัว', 199, 'GI-XXXX-0002'],
        [4, 'VALORANT ID - Platinum+', 'ไอดี Platinum+ สกินมีดครบ', 799, 'VAL-XXXX-0001'],
        [4, 'VALORANT ID - Skin Collection', 'ไอดีสกินหายากเต็ม', 1299, 'VAL-XXXX-0002'],
        [5, 'Fortnite ID - V-Bucks 10K+', 'ไอดีพร้อม V-Bucks 10,000+', 599, 'FN-XXXX-0001'],
        [5, 'Fortnite ID - OG Skins', 'ไอดี OG Skin หายากสุดๆ', 1499, 'FN-XXXX-0002'],
        [6, 'ML ID - Mythic Rank', 'ไอดี Mythic สกินเยอะ', 499, 'ML-XXXX-0001'],
        [6, 'ML ID - Skin Collector', 'ไอดีสะสมสกิน 100+', 999, 'ML-XXXX-0002'],
    ];
    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, game_id_value) VALUES (?, ?, ?, ?, ?)");
    foreach ($products as $p) {
        $stmt->execute($p);
    }
    echo "✅ Sample products inserted\n";
}

// ============================================================
// สร้างโฟลเดอร์สำหรับอัพโหลดสลีป
// ============================================================
$slip_dir = __DIR__ . '/uploads/slips';
if (!is_dir($slip_dir)) {
    mkdir($slip_dir, 0755, true);
    echo "✅ Created uploads/slips directory\n";
}

echo "\n🎉 Setup complete!\n";
echo "🔑 Admin login: admin / admin123\n";
echo "🌐 เปิดใช้งานผ่าน XAMPP: http://localhost/myshop/\n";
