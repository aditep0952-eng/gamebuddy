<?php
$page_title = 'แดชบอร์ด — Admin';
require_once __DIR__ . '/includes/header.php';

// Stats
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$available_products = $pdo->query("SELECT COUNT(*) FROM products WHERE is_sold = 0")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders")->fetchColumn();
$pending_topups = $pdo->query("SELECT COUNT(*) FROM topup_requests WHERE status = 'pending'")->fetchColumn();

// Recent orders
$recent_orders = $pdo->query("
    SELECT o.*, u.username, oi.game_id_value, p.name as product_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    ORDER BY o.created_at DESC
    LIMIT 10
")->fetchAll();
?>

<div class="admin-header">
    <h1>📊 แดชบอร์ด</h1>
    <span style="color:var(--text-muted);">ยินดีต้อนรับ, <?= e($_SESSION['username']) ?></span>
</div>

<!-- Stats Grid -->
<div class="stats-grid" style="grid-template-columns:repeat(4, 1fr);">
    <div class="stat-card animate-in stagger-1">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?= $total_users ?></div>
        <div class="stat-label">สมาชิก</div>
    </div>
    <div class="stat-card animate-in stagger-2">
        <div class="stat-icon">🎮</div>
        <div class="stat-value"><?= $available_products ?>/<?= $total_products ?></div>
        <div class="stat-label">สินค้าพร้อมขาย / ทั้งหมด</div>
    </div>
    <div class="stat-card animate-in stagger-3">
        <div class="stat-icon">📦</div>
        <div class="stat-value"><?= $total_orders ?></div>
        <div class="stat-label">ออเดอร์ทั้งหมด</div>
    </div>
    <div class="stat-card animate-in stagger-4" style="<?= $pending_topups > 0 ? 'border-color:var(--accent-gold);' : '' ?>">
        <div class="stat-icon">💰</div>
        <div class="stat-value"><?= formatMoney($total_revenue) ?></div>
        <div class="stat-label">รายได้ทั้งหมด</div>
        <?php if ($pending_topups > 0): ?>
        <div style="margin-top:8px;"><span class="badge badge-warning">⏳ <?= $pending_topups ?> รอเติมเงิน</span></div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Orders -->
<div class="animate-in mt-3">
    <h2 style="font-size:1.3rem;margin-bottom:16px;">📦 ออเดอร์ล่าสุด</h2>
    <?php if ($recent_orders): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>ผู้ซื้อ</th>
                    <th>สินค้า</th>
                    <th>ราคา</th>
                    <th>วันที่</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_orders as $order): ?>
                <tr>
                    <td><?= $order['id'] ?></td>
                    <td style="font-weight:600;"><?= e($order['username']) ?></td>
                    <td><?= e($order['product_name']) ?></td>
                    <td style="color:var(--accent-gold);font-weight:700;"><?= formatMoney($order['total']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="card"><div class="card-body text-center" style="padding:30px;color:var(--text-muted);">ยังไม่มีออเดอร์</div></div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
