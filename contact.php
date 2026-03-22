<?php
require_once __DIR__ . '/config/database.php';

// Fetch all settings
$s = [];
try {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
    foreach ($rows as $r) {
        $s[$r['setting_key']] = $r['setting_value'];
    }
} catch (PDOException $e) {}

$site_name = $s['site_name'] ?? 'GameShop';
$page_title = 'ติดต่อเรา — ' . e($site_name);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header animate-in">
            <h2>📞 ช่องทางการติดต่อ</h2>
            <p>หากคุณมีปัญหาหรือข้อสงสัย สามารถติดต่อเราได้ผ่านช่องทางด้านล่างนี้</p>
        </div>

        <div class="grid grid-2" style="max-width: 900px; margin: 0 auto;">
            <!-- Contact Cards -->
            <?php if(!empty($s['site_contact_facebook'])): ?>
            <a href="<?= e($s['site_contact_facebook']) ?>" target="_blank" class="category-card animate-in stagger-1" style="text-align: center; padding: 40px;">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" width="64" height="64" style="margin-bottom: 15px;">
                <h3>Facebook Fanpage</h3>
                <p>ติดต่อสอบถามผ่านทางข้อความเพจ</p>
                <span class="btn btn-primary" style="margin-top: 15px;">ไปที่เพจ</span>
            </a>
            <?php endif; ?>

            <?php if(!empty($s['site_contact_line'])): ?>
            <a href="https://line.me/ti/p/~<?= e(str_replace('@', '', $s['site_contact_line'])) ?>" target="_blank" class="category-card animate-in stagger-2" style="text-align: center; padding: 40px;">
                <img src="https://cdn-icons-png.flaticon.com/512/124/124027.png" width="64" height="64" style="margin-bottom: 15px;">
                <h3>LINE Official</h3>
                <p>ไอดี: <?= e($s['site_contact_line']) ?></p>
                <span class="btn btn-primary" style="margin-top: 15px; background: #00b900; border-color: #00b900;">เพิ่มเพื่อน</span>
            </a>
            <?php endif; ?>

            <?php if(!empty($s['site_contact_discord'])): ?>
            <a href="<?= e($s['site_contact_discord']) ?>" target="_blank" class="category-card animate-in stagger-3" style="text-align: center; padding: 40px;">
                <img src="https://cdn-icons-png.flaticon.com/512/2111/2111370.png" width="64" height="64" style="margin-bottom: 15px;">
                <h3>Discord Server</h3>
                <p>เข้าร่วมชุมชนและพูดคุยกับเรา</p>
                <span class="btn btn-primary" style="margin-top: 15px; background: #5865F2; border-color: #5865F2;">เข้าสู่ Discord</span>
            </a>
            <?php endif; ?>

            <?php if(!empty($s['site_contact_email'])): ?>
            <div class="category-card animate-in stagger-4" style="text-align: center; padding: 40px;">
                <img src="https://cdn-icons-png.flaticon.com/512/732/732200.png" width="64" height="64" style="margin-bottom: 15px;">
                <h3>Email Support</h3>
                <p><?= e($s['site_contact_email']) ?></p>
                <a href="mailto:<?= e($s['site_contact_email']) ?>" class="btn btn-secondary" style="margin-top: 15px;">ส่งอีเมล</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- FAQ or Support Info -->
        <div class="card animate-in stagger-5" style="margin-top: 40px; border: 1px dashed var(--border-color);">
            <div class="card-body" style="padding: 30px; text-align: center;">
                <h4>⏰ เวลาทำการ</h4>
                <p style="color: var(--text-muted);">เราพร้อมให้บริการทุกวัน ตั้งแต่เวลา 09:00 - 22:00 น.</p>
                <p style="font-size: 0.9rem; margin-top: 10px;">*นอกเวลาทำการอาจมีการตอบกลับล่าช้าเล็กน้อย*</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
