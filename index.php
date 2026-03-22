<?php
require_once __DIR__ . '/config/database.php';

// Fetch all settings once
$s = [];
try {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
    foreach ($rows as $r) {
        $s[$r['setting_key']] = $r['setting_value'];
    }
} catch (PDOException $e) {}

$site_name = $s['site_name'] ?? 'GameShop';
$site_hero_title = $s['site_hero_title'] ?? 'ร้านขายไอดีเกมออนไลน์';
$site_hero_subtitle = $s['site_hero_subtitle'] ?? 'ซื้อไอดีเกมออนไลน์ง่ายๆ ราคาถูก ส่งไว ปลอดภัย 100% พร้อมระบบเติมเงินสะดวก';

$page_title = e($site_name) . ' — ' . e($site_hero_title);

// Fetch categories with product counts
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id AND p.is_sold = 0 
    GROUP BY c.id 
    ORDER BY c.id
")->fetchAll();

// Fetch featured products (not sold)
$featured = $pdo->query("
    SELECT p.*, c.name as category_name, c.icon as category_icon 
    FROM products p 
    JOIN categories c ON c.id = p.category_id 
    WHERE p.is_sold = 0 
    ORDER BY p.created_at DESC 
    LIMIT 8
")->fetchAll();

// Stats
$total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE is_sold = 0")->fetchColumn();
$total_sold = $pdo->query("SELECT COUNT(*) FROM products WHERE is_sold = 1")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-slide" style="background-image:url('/assets/images/hero_slide_1.png')"></div>
    <div class="hero-slide" style="background-image:url('/assets/images/hero_slide_2.png')"></div>
    <div class="hero-slide" style="background-image:url('/assets/images/hero_slide_3.png')"></div>
    <div class="hero-overlay"></div>
    <div class="container">
        <div class="hero-content animate-in">
            <h1><?= e($site_hero_title) ?> 🎮</h1>
            <p><?= e($site_hero_subtitle) ?></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <a href="/categories.php" class="btn btn-primary btn-lg">🛒 เลือกซื้อเลย</a>
                <a href="/register.php" class="btn btn-secondary btn-lg">✨ สมัครสมาชิก</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="stat-num"><?= $total_products ?></div>
                    <div class="stat-label">สินค้าพร้อมขาย</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-num"><?= $total_sold ?>+</div>
                    <div class="stat-label">ขายไปแล้ว</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-num"><?= $total_users ?></div>
                    <div class="stat-label">สมาชิก</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section">
    <div class="container">
        <div class="section-header animate-in">
            <h2>📂 หมวดหมู่เกม</h2>
            <p>เลือกเกมที่คุณต้องการ</p>
        </div>
        <div class="grid grid-3">
            <?php foreach ($categories as $i => $cat): ?>
            <a href="/products.php?category=<?= $cat['slug'] ?>" class="category-card animate-in stagger-<?= $i + 1 ?>">
                <?php if (!empty($cat['image'])): ?>
                    <img src="/uploads/categories/<?= e($cat['image']) ?>" alt="<?= e($cat['name']) ?>" class="category-icon" style="width:64px;height:64px;object-fit:cover;border-radius:12px;">
                <?php else: ?>
                    <span class="category-icon"><?= $cat['icon'] ?></span>
                <?php endif; ?>
                <h3><?= e($cat['name']) ?></h3>
                <p><?= e($cat['description']) ?></p>
                <span class="item-count"><?= $cat['product_count'] ?> รายการ</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- Contact Section -->
<section class="section section-contact">
    <div class="container text-center">
        <div class="section-header animate-in">
            <h2>📞 ติดต่อสอบถาม / แจ้งปัญหา</h2>
            <p>พบปัญหาการใช้งานหรือต้องการสอบถามเพิ่มเติม? เราพร้อมช่วยเหลือคุณเสมอ</p>
        </div>
        <div style="margin-top: 30px;">
            <a href="/contact.php" class="btn btn-primary btn-lg pulse-animation">
                คลิกเพื่อดูช่องทางติดต่อทั้งหมด
            </a>
        </div>
    </div>
</section>

<style>
.section-contact {
    background: rgba(var(--rgb), 0.03);
    border-top: 1px solid var(--border-color);
}
.pulse-animation {
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(var(--rgb), 0.4); }
    70% { transform: scale(1.05); box-shadow: 0 0 0 15px rgba(var(--rgb), 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(var(--rgb), 0); }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
