<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'โปรไฟล์ — GameShop';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$user_id = $_SESSION['user_id'];
$balance = getUserBalance($pdo, $user_id);

// Stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_orders = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_spent = $stmt->fetchColumn();

// Order history with items
$stmt = $pdo->prepare("
    SELECT o.*, oi.game_id_value, oi.price as item_price, p.name as product_name, c.name as category_name, c.icon as category_icon
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    JOIN categories c ON c.id = p.category_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
    LIMIT 50
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header animate-in">
        <h1>👤 สวัสดี, <?= e($_SESSION['username']) ?></h1>
        <p>จัดการบัญชีและดูประวัติการสั่งซื้อ</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid animate-in">
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-value"><?= formatMoney($balance) ?></div>
            <div class="stat-label">ยอดเงินคงเหลือ</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🛒</div>
            <div class="stat-value"><?= $total_orders ?></div>
            <div class="stat-label">ออเดอร์ทั้งหมด</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💸</div>
            <div class="stat-value"><?= formatMoney($total_spent) ?></div>
            <div class="stat-label">ซื้อไปทั้งหมด</div>
        </div>
    </div>

    <div class="flex-between mb-2">
        <h2 style="font-size:1.4rem;">📋 ประวัติการสั่งซื้อ</h2>
        <a href="/topup.php" class="btn btn-primary btn-sm">💰 เติมเงิน</a>
    </div>

    <?php if (empty($orders)): ?>
    <div class="card animate-in">
        <div class="card-body text-center" style="padding:50px;">
            <div style="font-size:4rem;margin-bottom:12px;">📦</div>
            <h3 style="color:var(--text-muted);">ยังไม่มีการสั่งซื้อ</h3>
            <p style="color:var(--text-muted);margin-top:8px;margin-bottom:20px;">เริ่มซื้อไอดีเกมได้เลย!</p>
            <a href="/categories.php" class="btn btn-primary">🛒 เลือกซื้อเลย</a>
        </div>
    </div>
    <?php else: ?>
    <div class="table-wrapper animate-in">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>สินค้า</th>
                    <th>ราคา</th>
                    <th>ไอดีเกม</th>
                    <th>วันที่</th>
                    <th>สถานะ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= $order['id'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span><?= $order['category_icon'] ?></span>
                            <div>
                                <div style="font-weight:600;color:var(--text-primary);"><?= e($order['product_name']) ?></div>
                                <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($order['category_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($order['item_price']) ?></td>
                    <td>
                        <code style="background:rgba(124,58,237,0.15);padding:4px 10px;border-radius:4px;font-size:0.85rem;color:var(--purple-300);">
                            <?= e($order['game_id_value']) ?>
                        </code>
                    </td>
                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                    <td><span class="badge badge-success">✅ สำเร็จ</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
