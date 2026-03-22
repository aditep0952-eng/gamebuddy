<?php
require_once __DIR__ . '/config/database.php';

$category_slug = $_GET['category'] ?? '';
$search = trim($_GET['search'] ?? '');
$category = null;
$products = [];

if ($category_slug) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$category_slug]);
    $category = $stmt->fetch();
}

if ($category) {
    $page_title = $category['name'] . ' — GameShop';
    $sql = "
        SELECT p.name, p.category_id, p.description, p.price, p.image,
               c.name as category_name, c.icon as category_icon, c.image as category_image, c.slug as category_slug,
               COUNT(*) as stock_count, MIN(p.id) as first_id
        FROM products p 
        JOIN categories c ON c.id = p.category_id 
        WHERE p.category_id = ? AND p.is_sold = 0 
    ";
    $params = [$category['id']];
    if ($search) {
        $sql .= " AND p.name LIKE ?";
        $params[] = "%$search%";
        $page_title = 'ค้นหา: ' . e($search) . ' ใน ' . $category['name'];
    }
    $sql .= " GROUP BY p.name, p.category_id, p.description, p.price, p.image, c.name, c.icon, c.image, c.slug ORDER BY p.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} else {
    $page_title = $search ? 'ค้นหา: ' . e($search) : 'สินค้าทั้งหมด — GameShop';
    $sql = "
        SELECT p.name, p.category_id, p.description, p.price, p.image,
               c.name as category_name, c.icon as category_icon, c.image as category_image, c.slug as category_slug,
               COUNT(*) as stock_count, MIN(p.id) as first_id
        FROM products p 
        JOIN categories c ON c.id = p.category_id 
        WHERE p.is_sold = 0 
    ";
    $params = [];
    if ($search) {
        $sql .= " AND p.name LIKE ?";
        $params[] = "%$search%";
    }
    $sql .= " GROUP BY p.name, p.category_id, p.description, p.price, p.image, c.name, c.icon, c.image, c.slug ORDER BY p.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header animate-in">
        <div class="breadcrumb">
            <a href="/">🏠 หน้าแรก</a>
            <span>›</span>
            <?php if ($category): ?>
            <a href="/categories.php">หมวดหมู่</a>
            <span>›</span>
            <span class="current"><?= e($category['name']) ?></span>
            <?php else: ?>
            <span class="current">สินค้าทั้งหมด</span>
            <?php endif; ?>
        </div>
        <h1>
            <?php if ($search): ?>
                🔍 ค้นหา: "<?= e($search) ?>"
            <?php else: ?>
                <?= $category ? $category['icon'] . ' ' . e($category['name']) : '🎮 สินค้าทั้งหมด' ?>
            <?php endif; ?>
        </h1>
        <p>
            <?php if ($search): ?>
                พบสินค้าที่เกี่ยวข้องจำนวน <?= count($products) ?> รายการ
            <?php else: ?>
                <?= $category ? e($category['description']) : 'ไอดีเกมทั้งหมดที่พร้อมจำหน่าย' ?>
            <?php endif; ?>
        </p>
        
        <div class="search-container animate-in stagger-3" style="margin-top:24px; display: flex; justify-content: center;">
            <form action="/products.php" method="GET" class="hero-search" style="max-width:600px; width:100%;">
                <input type="text" name="search" placeholder="ค้นหาไอดีเกมในหมวดหมู่นี้..." value="<?= e($search) ?>" autocomplete="off">
                <?php if ($category_slug): ?><input type="hidden" name="category" value="<?= e($category_slug) ?>"><?php endif; ?>
                <button type="submit" class="btn btn-primary">🔍 ค้นหา</button>
            </form>
        </div>
    </div>

    <?php if (empty($products)): ?>
    <div class="text-center" style="padding: 60px 0;">
        <div style="font-size: 4rem; margin-bottom: 16px;">🔍</div>
        <h3 style="color: var(--text-muted);">ไม่พบสินค้าที่ต้องการ</h3>
        <p style="color: var(--text-muted); margin-top: 8px;">ลองค้นหาด้วยคำอื่น หรือเลือกหมวดหมู่ใหม่</p>
        <a href="/products.php" class="btn btn-secondary mt-2">ดูสินค้าทั้งหมด</a>
    </div>
    <?php else: ?>
    <div class="grid grid-4">
        <?php foreach ($products as $i => $product): ?>
        <div class="card animate-in stagger-<?= ($i % 6) + 1 ?>">
            <div class="card-image">
                <?php if (!empty($product['image'])): ?>
                    <img src="/uploads/products/<?= e($product['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                <?php elseif (!empty($product['category_image'])): ?>
                    <img src="/uploads/categories/<?= e($product['category_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <span style="font-size:4rem;"><?= $product['category_icon'] ?? '🎮' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <small style="color:var(--purple-400);font-weight:600;"><?= e($product['category_name']) ?></small>
                <h3><?= e($product['name']) ?></h3>
                <p><?= e(mb_strimwidth($product['description'], 0, 80, '...')) ?></p>
                <div class="stock-badge" style="margin-top:8px;">
                    <?php if ($product['stock_count'] > 5): ?>
                    <span style="display:inline-flex;align-items:center;gap:4px;background:rgba(110,231,183,0.15);color:#6ee7b7;padding:4px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                        📦 มีสินค้า <?= $product['stock_count'] ?> ชิ้น
                    </span>
                    <?php elseif ($product['stock_count'] > 1): ?>
                    <span style="display:inline-flex;align-items:center;gap:4px;background:rgba(251,191,36,0.15);color:var(--accent-gold);padding:4px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                        ⚡ เหลือ <?= $product['stock_count'] ?> ชิ้น
                    </span>
                    <?php else: ?>
                    <span style="display:inline-flex;align-items:center;gap:4px;background:rgba(252,165,165,0.15);color:#fca5a5;padding:4px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                        🔥 เหลือชิ้นสุดท้าย!
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer">
                <span class="card-price"><?= formatMoney($product['price']) ?></span>
                <a href="/buy.php?id=<?= $product['first_id'] ?>" class="btn btn-primary btn-sm">ซื้อเลย</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
