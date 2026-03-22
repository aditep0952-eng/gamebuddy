<?php
require_once __DIR__ . '/../../config/database.php';

$current_admin_page = basename($_SERVER['PHP_SELF'], '.php');
if (!isLoggedIn() || !isAdmin()) {
    if ($current_admin_page !== 'login') {
        redirect('/admin/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Admin — GameShop' ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<?php if ($current_admin_page !== 'login'): ?>
<aside class="admin-sidebar">
    <div class="sidebar-brand">⚙️ Admin Panel</div>
    <ul class="sidebar-nav">
        <li><a href="/admin/" class="<?= $current_admin_page === 'index' ? 'active' : '' ?>">📊 แดชบอร์ด</a></li>
        <li><a href="/admin/categories.php" class="<?= $current_admin_page === 'categories' ? 'active' : '' ?>">📂 หมวดหมู่</a></li>
        <li><a href="/admin/products.php" class="<?= $current_admin_page === 'products' ? 'active' : '' ?>">🎮 สินค้า</a></li>
        <li><a href="/admin/orders.php" class="<?= $current_admin_page === 'orders' ? 'active' : '' ?>">📦 ออเดอร์</a></li>
        <li><a href="/admin/topup.php" class="<?= $current_admin_page === 'topup' ? 'active' : '' ?>">💰 เติมเงิน</a></li>
        <li><a href="/admin/codes.php" class="<?= $current_admin_page === 'codes' ? 'active' : '' ?>">🎟️ โค้ดส่วนลด</a></li>
        <li><a href="/admin/guides.php" class="<?= $current_admin_page === 'guides' ? 'active' : '' ?>">📖 คู่มือการใช้งาน</a></li>
        <li><a href="/admin/users.php" class="<?= $current_admin_page === 'users' ? 'active' : '' ?>">👥 ผู้ใช้</a></li>
        <li><a href="/admin/bank.php" class="<?= $current_admin_page === 'bank' ? 'active' : '' ?>">🏦 ตั้งค่าธนาคาร</a></li>
        <li><a href="/admin/settings.php" class="<?= $current_admin_page === 'settings' ? 'active' : '' ?>">🎨 ปรับแต่งเว็บ</a></li>
        <li style="margin-top:20px;border-top:1px solid var(--border-color);padding-top:10px;">
            <a href="/">🌐 ไปหน้าเว็บ</a>
        </li>
        <li><a href="/logout.php">🚪 ออกจากระบบ</a></li>
    </ul>
</aside>

<main class="admin-content">
<?php endif; ?>
