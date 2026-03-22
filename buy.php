<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'ซื้อสินค้า — GameShop';

if (!isLoggedIn()) {
    flash('error', 'กรุณาเข้าสู่ระบบก่อนซื้อสินค้า');
    redirect('/login.php');
}

$product_id = intval($_GET['id'] ?? 0);
if (!$product_id) {
    redirect('/');
}

// Fetch the requested product to get its group info
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.icon as category_icon, c.slug as category_slug
    FROM products p 
    JOIN categories c ON c.id = p.category_id 
    WHERE p.id = ?
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'ไม่พบสินค้า');
    redirect('/');
}

// Count stock (same name, category, unsold)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE name = ? AND category_id = ? AND is_sold = 0");
$stmt->execute([$product['name'], $product['category_id']]);
$stock_count = $stmt->fetchColumn();

$balance = getUserBalance($pdo, $_SESSION['user_id']);
$error = flash('error');
$success = flash('success');
$purchased_id = null;

// Check for discount code in session
$discount_amount = 0;
$discount_code_id = null;
if (isset($_SESSION['discount_code_id']) && isset($_SESSION['discount_value'])) {
    $discount_amount = floatval($_SESSION['discount_value']);
    $discount_code_id = $_SESSION['discount_code_id'];
}
$final_price = max(0, $product['price'] - $discount_amount);

// Handle purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_buy'])) {
    // Find any available product in this group (not just the specific ID)
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name = ? AND category_id = ? AND is_sold = 0 ORDER BY id ASC LIMIT 1");
    $stmt->execute([$product['name'], $product['category_id']]);
    $available_product = $stmt->fetch();

    if (!$available_product) {
        $error = 'สินค้านี้ถูกขายหมดแล้ว';
    } elseif ($balance < $final_price) {
        $error = 'ยอดเงินไม่เพียงพอ กรุณาเติมเงินก่อน (ต้องการ ' . formatMoney($final_price) . ', มี ' . formatMoney($balance) . ')';
    } else {
        try {
            $pdo->beginTransaction();

            // Deduct balance
            $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
            $stmt->execute([$final_price, $_SESSION['user_id'], $final_price]);

            if ($stmt->rowCount() === 0) {
                throw new Exception('ยอดเงินไม่เพียงพอ');
            }

            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $final_price]);
            $order_id = $pdo->lastInsertId();

            // Create order item
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, price, game_id_value) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $available_product['id'], $final_price, $available_product['game_id_value']]);

            // Mark product as sold
            $stmt = $pdo->prepare("UPDATE products SET is_sold = 1 WHERE id = ?");
            $stmt->execute([$available_product['id']]);

            $pdo->commit();

            // Discord Notification
            $webhook_url = getSetting($pdo, 'webhook_purchase');
            if (!empty($webhook_url)) {
                $embed = [
                    "title" => "🛒 มีรายการสั่งซื้อใหม่!",
                    "color" => 9807270, // Purple
                    "fields" => [
                        ["name" => "👤 ผู้ใช้งาน", "value" => $_SESSION['username'], "inline" => true],
                        ["name" => "🎮 สินค้า", "value" => $product['name'], "inline" => true],
                        ["name" => "💵 ราคา", "value" => formatMoney($final_price), "inline" => true],
                        ["name" => "📦 สถานะ", "value" => "✅ ซื้อสำเร็จ", "inline" => false]
                    ],
                    "timestamp" => date("c")
                ];
                sendDiscordWebhook($webhook_url, $embed);
            }

            // Clear discount if used
            if ($discount_code_id) {
                unset($_SESSION['discount_code_id']);
                unset($_SESSION['discount_value']);
            }

            $purchased_id = $available_product['game_id_value'];
            $balance = getUserBalance($pdo, $_SESSION['user_id']);
            $success = 'ซื้อสำเร็จ! ไอดีเกมของคุณอยู่ด้านล่าง';

            // Re-count stock
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE name = ? AND category_id = ? AND is_sold = 0");
            $stmt->execute([$product['name'], $product['category_id']]);
            $stock_count = $stmt->fetchColumn();
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = $ex->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header animate-in">
        <div class="breadcrumb">
            <a href="/">🏠 หน้าแรก</a>
            <span>›</span>
            <a href="/products.php?category=<?= $product['category_slug'] ?>"><?= e($product['category_name']) ?></a>
            <span>›</span>
            <span class="current"><?= e($product['name']) ?></span>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error animate-in">⚠️ <?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success animate-in">✅ <?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($purchased_id): ?>
    <!-- Show purchased Game ID -->
    <div class="card animate-in" style="max-width:600px;margin:0 auto;">
        <div class="card-body text-center" style="padding:40px;">
            <div style="font-size:4rem;margin-bottom:16px;">🎉</div>
            <h2 style="margin-bottom:12px;color:var(--text-primary);">ซื้อสำเร็จ!</h2>
            <p style="color:var(--text-muted);margin-bottom:24px;">นี่คือไอดีเกมของคุณ:</p>
            <div style="background:var(--gradient-main);border-radius:var(--radius-md);padding:20px;margin-bottom:20px;">
                <code style="font-size:1.5rem;font-weight:900;color:white;letter-spacing:2px;"><?= e($purchased_id) ?></code>
            </div>
            <p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:24px;">⚠️ กรุณาบันทึกไอดีนี้ไว้ คุณสามารถดูได้อีกครั้งในประวัติการสั่งซื้อ</p>
            <div style="display:flex;gap:12px;justify-content:center;">
                <a href="/profile.php" class="btn btn-primary">📋 ประวัติการสั่งซื้อ</a>
                <a href="/categories.php" class="btn btn-secondary">🛒 ซื้อเพิ่ม</a>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Product Detail & Purchase -->
    <div class="product-detail animate-in">
        <div class="product-detail-image" style="padding: 24px;">
            <?php if (!empty($product['image'])): ?>
                <img src="/uploads/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" style="max-width: 100%; max-height: 450px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); object-fit: contain;">
            <?php elseif (!empty($product['category_image'])): ?>
                <img src="/uploads/categories/<?= e($product['category_image']) ?>" alt="<?= e($product['category_name']) ?>" style="max-width: 100%; max-height: 450px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); object-fit: contain;">
            <?php else: ?>
                <?= $product['category_icon'] ?? '🎮' ?>
            <?php endif; ?>
        </div>
        <div class="product-detail-info">
            <p class="product-category"><?= $product['category_icon'] ?> <?= e($product['category_name']) ?></p>
            <h1><?= e($product['name']) ?></h1>
            <p class="description"><?= e($product['description']) ?></p>

            <!-- Stock Display -->
            <div style="margin:12px 0;">
                <?php if ($stock_count > 5): ?>
                <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(110,231,183,0.15);color:#6ee7b7;padding:6px 14px;border-radius:20px;font-size:0.9rem;font-weight:600;">
                    📦 มีสินค้า <?= $stock_count ?> ชิ้น
                </span>
                <?php elseif ($stock_count > 1): ?>
                <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(251,191,36,0.15);color:var(--accent-gold);padding:6px 14px;border-radius:20px;font-size:0.9rem;font-weight:600;">
                    ⚡ เหลือเพียง <?= $stock_count ?> ชิ้น
                </span>
                <?php elseif ($stock_count == 1): ?>
                <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(252,165,165,0.15);color:#fca5a5;padding:6px 14px;border-radius:20px;font-size:0.9rem;font-weight:600;">
                    🔥 เหลือชิ้นสุดท้าย!
                </span>
                <?php else: ?>
                <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(252,165,165,0.15);color:#fca5a5;padding:6px 14px;border-radius:20px;font-size:0.9rem;font-weight:600;">
                    ❌ สินค้าหมด
                </span>
                <?php endif; ?>
            </div>

            <!-- Price -->
            <?php if ($discount_amount > 0): ?>
            <div style="margin-bottom:12px;">
                <span style="text-decoration:line-through;color:var(--text-muted);font-size:1.1rem;"><?= formatMoney($product['price']) ?></span>
                <span class="badge badge-success" style="margin-left:8px;">ส่วนลด <?= formatMoney($discount_amount) ?></span>
            </div>
            <div class="price-tag"><?= formatMoney($final_price) ?></div>
            <?php else: ?>
            <div class="price-tag"><?= formatMoney($product['price']) ?></div>
            <?php endif; ?>

            <?php if ($stock_count == 0): ?>
            <div class="alert alert-error">❌ สินค้าหมดแล้ว</div>
            <a href="/products.php?category=<?= $product['category_slug'] ?>" class="btn btn-secondary">← ดูสินค้าอื่น</a>
            <?php elseif ($product['is_sold'] && $stock_count > 0): ?>
            <!-- This specific ID is sold but group still has stock -->
            <div style="background:rgba(124,58,237,0.1);border-radius:var(--radius-md);padding:16px;margin-bottom:20px;">
                <div class="flex-between">
                    <span style="color:var(--text-muted);">💰 ยอดเงินคงเหลือ</span>
                    <span style="font-weight:700;color:<?= $balance >= $final_price ? '#6ee7b7' : '#fca5a5' ?>;"><?= formatMoney($balance) ?></span>
                </div>
            </div>
            <?php if ($balance >= $final_price): ?>
            <form method="POST">
                <input type="hidden" name="confirm_buy" value="1">
                <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('ยืนยันซื้อ <?= e($product['name']) ?> ในราคา <?= formatMoney($final_price) ?>?')">
                    🛒 ซื้อเลย — <?= formatMoney($final_price) ?>
                </button>
            </form>
            <?php else: ?>
            <a href="/topup.php" class="btn btn-warning btn-lg">💰 เติมเงิน</a>
            <?php endif; ?>
            <?php else: ?>
            <div style="background:rgba(124,58,237,0.1);border-radius:var(--radius-md);padding:16px;margin-bottom:20px;">
                <div class="flex-between">
                    <span style="color:var(--text-muted);">💰 ยอดเงินคงเหลือ</span>
                    <span style="font-weight:700;color:<?= $balance >= $final_price ? '#6ee7b7' : '#fca5a5' ?>;"><?= formatMoney($balance) ?></span>
                </div>
                <?php if ($balance < $final_price): ?>
                <div style="margin-top:8px;font-size:0.85rem;color:#fca5a5;">
                    ⚠️ ยอดเงินไม่เพียงพอ ต้องเติมอีก <?= formatMoney($final_price - $balance) ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($balance >= $final_price): ?>
            <form method="POST">
                <input type="hidden" name="confirm_buy" value="1">
                <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('ยืนยันซื้อ <?= e($product['name']) ?> ในราคา <?= formatMoney($final_price) ?>?')">
                    🛒 ซื้อเลย — <?= formatMoney($final_price) ?>
                </button>
            </form>
            <?php else: ?>
            <a href="/topup.php" class="btn btn-warning btn-lg">💰 เติมเงิน</a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
