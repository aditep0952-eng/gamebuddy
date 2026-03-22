<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'หมวดหมู่เกม — GameShop';

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id AND p.is_sold = 0 
    GROUP BY c.id 
    ORDER BY c.id
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header animate-in">
        <div class="breadcrumb">
            <a href="/">🏠 หน้าแรก</a>
            <span>›</span>
            <span class="current">หมวดหมู่</span>
        </div>
        <h1>📂 หมวดหมู่เกม</h1>
        <p>เลือกหมวดหมู่เกมที่คุณสนใจ เพื่อดูไอดีเกมที่พร้อมจำหน่าย</p>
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
            <span class="item-count"><?= $cat['product_count'] ?> รายการพร้อมขาย</span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
