<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Fetch all settings
$s = [];
try {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
    foreach ($rows as $r) {
        $s[$r['setting_key']] = $r['setting_value'];
    }
} catch (PDOException $e) {
    // Fallback if table doesn't exist yet
}

// Maintenance Mode Check
if (($s['site_maintenance'] ?? '0') === '1' && !isAdmin() && $current_page !== 'login') {
    die('
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ปิดปรับปรุงชั่วคราว — ' . ($s['site_name'] ?? 'GameShop') . '</title>
        <link rel="stylesheet" href="/assets/css/style.css?v=<?= time() ?>">
        <style>
            body { display: flex; align-items: center; justify-content: center; height: 100vh; text-align: center; background: #0f0a1a; color: white; }
            .m-card { background: rgba(255,255,255,0.05); padding: 50px; border-radius: 20px; border: 1px solid rgba(124,58,237,0.2); max-width: 500px; }
            h1 { font-size: 3rem; margin-bottom: 20px; color: #7c3aed; }
            p { color: #8b7cb5; font-size: 1.2rem; }
        </style>
    </head>
    <body>
        <div class="m-card">
            <h1>🔧</h1>
            <h2>ขออภัย ระบบกำลังปิดปรับปรุง</h2>
            <p>' . e($s['site_maintenance_msg'] ?? 'ระบบกำลังปรับปรุง กรุณากลับมาใหม่ภายหลัง') . '</p>
            <div style="margin-top:30px;"><a href="/login.php" class="btn btn-secondary">เข้าสู่ระบบแอดมิน</a></div>
        </div>
    </body>
    </html>
    ');
}

$site_name = $s['site_name'] ?? 'GameShop';
$site_logo = $s['site_logo_emoji'] ?? '🎮';
$primary_color = $s['site_primary_color'] ?? '#7c3aed';

$balance = 0;
if (isLoggedIn()) {
    $balance = getUserBalance($pdo, $_SESSION['user_id']);
}

// Generate color variations for the CSS theme
function hexToRgb($hex) {
    $hex = str_replace("#", "", $hex);
    if(strlen($hex) == 3) {
        $r = hexdec(substr($hex,0,1).substr($hex,0,1));
        $g = hexdec(substr($hex,1,1).substr($hex,1,1));
        $b = hexdec(substr($hex,2,1).substr($hex,2,1));
    } else {
        $r = hexdec(substr($hex,0,2));
        $g = hexdec(substr($hex,2,2));
        $b = hexdec(substr($hex,4,2));
    }
    return "$r, $g, $b";
}
$rgb = hexToRgb($primary_color);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($s['site_description'] ?? 'ร้านขายไอดีเกมออนไลน์ ราคาถูก ปลอดภัย พร้อมระบบเติมเงิน') ?>">
    <meta name="keywords" content="<?= e($s['site_seo_keywords'] ?? '') ?>">
    <title><?= isset($page_title) ? $page_title : e($site_name) . ' — ' . e($s['site_hero_title'] ?? 'ร้านขายไอดีเกม') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= time() ?>">
    <style>
        :root {
            --purple-600: <?= $primary_color ?>;
            --purple-500: <?= $primary_color ?>;
            --purple-400: <?= $primary_color ?>;
            /* Update gradients to match primary color */
            --gradient-main: linear-gradient(135deg, <?= $primary_color ?> 0%, <?= $primary_color ?>cc 50%, <?= $primary_color ?>99 100%);
            --gradient-btn: linear-gradient(135deg, <?= $primary_color ?> 0%, <?= $primary_color ?>dd 100%);
            --gradient-btn-hover: linear-gradient(135deg, <?= $primary_color ?>dd 0%, <?= $primary_color ?>bb 100%);
            --border-color: rgba(<?= $rgb ?>, 0.2);
            --border-glow: rgba(<?= $rgb ?>, 0.5);
            --shadow-sm: 0 2px 8px rgba(<?= $rgb ?>, 0.1);
            --shadow-md: 0 4px 20px rgba(<?= $rgb ?>, 0.15);
            --shadow-lg: 0 8px 40px rgba(<?= $rgb ?>, 0.2);
            --shadow-glow: 0 0 30px rgba(<?= $rgb ?>, 0.3);
        }
        .logo-icon { color: <?= $primary_color ?>; }
    </style>
</head>
<body>

<?php if (($s['site_announcement_active'] ?? '0') === '1' && !empty($s['site_announcement'])): ?>
    <div class="announcement-bar <?= e($s['site_announcement_type'] ?? 'info') ?>">
        <div class="container">
            <span>📢 <?= e($s['site_announcement']) ?></span>
        </div>
    </div>
    <style>
        .announcement-bar {
            padding: 10px 0;
            text-align: center;
            font-size: 0.9rem;
            font-weight: 500;
            z-index: 1001;
            position: relative;
        }
        .announcement-bar.info { background: rgba(96,165,250,0.2); border-bottom: 1px solid rgba(96,165,250,0.3); color: #93c5fd; }
        .announcement-bar.success { background: rgba(110,231,183,0.2); border-bottom: 1px solid rgba(110,231,183,0.3); color: #6ee7b7; }
        .announcement-bar.warning { background: rgba(251,191,36,0.2); border-bottom: 1px solid rgba(251,191,36,0.3); color: #fcd34d; }
        .announcement-bar.error { background: rgba(252,165,165,0.2); border-bottom: 1px solid rgba(252,165,165,0.3); color: #fca5a5; }
        .announcement-bar.promo { background: rgba(139,92,246,0.2); border-bottom: 1px solid rgba(139,92,246,0.3); color: #c4b5fd; }
    </style>
<?php endif; ?>

<nav class="navbar">
    <div class="container">
        <a href="/" class="navbar-brand">
            <span class="logo-icon"><?= e($site_logo) ?></span>
            <?= e($site_name) ?>
        </a>
        <button class="navbar-toggle" onclick="document.querySelector('.navbar-nav').classList.toggle('active')">☰</button>
        <ul class="navbar-nav">
            <li><a href="/" class="<?= $current_page === 'index' ? 'active' : '' ?>">🏠 หน้าแรก</a></li>
            <li><a href="/guide.php" class="<?= $current_page === 'guide' ? 'active' : '' ?>">📖 วิธีใช้งาน</a></li>
            <li><a href="/categories.php" class="<?= $current_page === 'categories' ? 'active' : '' ?>">📂 หมวดหมู่</a></li>
            <li><a href="/contact.php" class="<?= $current_page === 'contact' ? 'active' : '' ?>">📞 ติดต่อเรา</a></li>
            <?php if (isLoggedIn()): ?>
                <li><a href="/redeem.php" class="<?= $current_page === 'redeem' ? 'active' : '' ?>">🎟️ ใช้โค้ด</a></li>
                <li><a href="/topup.php" class="nav-wallet <?= $current_page === 'topup' ? 'active' : '' ?>">💰 <?= formatMoney($balance) ?></a></li>
                <li><a href="/profile.php" class="<?= $current_page === 'profile' ? 'active' : '' ?>">👤 <?= e($_SESSION['username']) ?></a></li>
                <?php if (isAdmin()): ?>
                    <li><a href="/admin/" class="nav-btn">⚙️ แอดมิน</a></li>
                <?php endif; ?>
                <li><a href="/logout.php">🚪 ออก</a></li>
            <?php else: ?>
                <li><a href="/login.php" class="<?= $current_page === 'login' ? 'active' : '' ?>">🔑 เข้าสู่ระบบ</a></li>
                <li><a href="/register.php" class="nav-btn">✨ สมัครสมาชิก</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<div class="page-wrapper">
