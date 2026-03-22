<?php
$page_title = 'ปรับแต่งหน้าเว็บ — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Ensure columns exist
$extra_settings = [
    ['site_name', 'GameShop'],
    ['site_description', 'ร้านขายไอดีเกมออนไลน์ ราคาถูก ปลอดภัย ส่งไว'],
    ['site_logo_emoji', '🎮'],
    ['site_hero_title', 'ร้านขายไอดีเกมออนไลน์'],
    ['site_hero_subtitle', 'ไอดีเกมคุณภาพ ราคาถูก ปลอดภัย 100% ส่งไว ใช้ได้ทันที'],
    ['site_announcement', ''],
    ['site_announcement_active', '0'],
    ['site_announcement_type', 'info'],
    ['site_primary_color', '#7c3aed'],
    ['site_footer_text', '© ' . date('Y') . ' GameShop. All rights reserved.'],
    ['site_contact_line', ''],
    ['site_contact_facebook', ''],
    ['site_contact_discord', ''],
    ['site_contact_email', ''],
    ['site_seo_keywords', 'ขายไอดีเกม, Roblox, Free Fire, Genshin Impact, VALORANT'],
    ['site_maintenance', '0'],
    ['site_maintenance_msg', 'ระบบกำลังปรับปรุง กรุณากลับมาใหม่ภายหลัง'],
    ['webhook_topup', ''],
    ['webhook_purchase', ''],
    ['site_guide_content', "## วิธีการใช้งานเบื้องต้น\n\n1. **สมัครสมาชิก**: กรอกข้อมูลเพื่อเข้าร่วมร้านค้าของเรา\n2. **เติมเงิน**: ไปที่เมนูเติมเงินเพื่อเพิ่มเครดิต\n3. **เลือกซื้อสินค้า**: เลือกไอดีที่ต้องการจากหน้าหมวดหมู่\n4. **รับสินค้า**: ข้อมูลไอดีจะปรากฏในประวัติการสั่งซื้อทันที"],
];

$stmt_insert = $pdo->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
foreach ($extra_settings as $s) {
    $stmt_insert->execute($s);
}

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_general') {
        setSetting($pdo, 'site_name', trim($_POST['site_name'] ?? 'GameShop'));
        setSetting($pdo, 'site_description', trim($_POST['site_description'] ?? ''));
        setSetting($pdo, 'site_logo_emoji', trim($_POST['site_logo_emoji'] ?? '🎮'));
        setSetting($pdo, 'site_hero_title', trim($_POST['site_hero_title'] ?? ''));
        setSetting($pdo, 'site_hero_subtitle', trim($_POST['site_hero_subtitle'] ?? ''));
        setSetting($pdo, 'site_footer_text', trim($_POST['site_footer_text'] ?? ''));
        setSetting($pdo, 'site_seo_keywords', trim($_POST['site_seo_keywords'] ?? ''));
        $success = 'บันทึกข้อมูลทั่วไปสำเร็จ!';
    }
    elseif ($action === 'save_announcement') {
        setSetting($pdo, 'site_announcement', trim($_POST['site_announcement'] ?? ''));
        setSetting($pdo, 'site_announcement_active', isset($_POST['site_announcement_active']) ? '1' : '0');
        setSetting($pdo, 'site_announcement_type', $_POST['site_announcement_type'] ?? 'info');
        $success = 'บันทึกประกาศสำเร็จ!';
    }
    elseif ($action === 'save_appearance') {
        setSetting($pdo, 'site_primary_color', trim($_POST['site_primary_color'] ?? '#7c3aed'));
        $success = 'บันทึกการปรับแต่งสำเร็จ!';
    }
    elseif ($action === 'save_contact') {
        setSetting($pdo, 'site_contact_line', trim($_POST['site_contact_line'] ?? ''));
        setSetting($pdo, 'site_contact_facebook', trim($_POST['site_contact_facebook'] ?? ''));
        setSetting($pdo, 'site_contact_discord', trim($_POST['site_contact_discord'] ?? ''));
        setSetting($pdo, 'site_contact_email', trim($_POST['site_contact_email'] ?? ''));
        $success = 'บันทึกข้อมูลติดต่อสำเร็จ!';
    }
    elseif ($action === 'save_maintenance') {
        setSetting($pdo, 'site_maintenance', isset($_POST['site_maintenance']) ? '1' : '0');
        setSetting($pdo, 'site_maintenance_msg', trim($_POST['site_maintenance_msg'] ?? ''));
        $success = 'บันทึกสถานะเว็บสำเร็จ!';
    }
    elseif ($action === 'save_notifications') {
        setSetting($pdo, 'webhook_topup', trim($_POST['webhook_topup'] ?? ''));
        setSetting($pdo, 'webhook_purchase', trim($_POST['webhook_purchase'] ?? ''));
        $success = 'บันทึกการตั้งค่าการแจ้งเตือนสำเร็จ!';
    }
}

// Load all current settings
$s = [];
$rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll();
foreach ($rows as $r) {
    $s[$r['setting_key']] = $r['setting_value'];
}
?>

<div class="admin-header">
    <h1>🎨 ปรับแต่งหน้าเว็บ</h1>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<!-- Tab Navigation -->
<div style="display:flex;gap:6px;margin-bottom:24px;flex-wrap:wrap;">
    <button class="btn btn-sm btn-primary tab-btn active" onclick="showTab('general', this)">🏪 ข้อมูลร้าน</button>
    <button class="btn btn-sm btn-secondary tab-btn" onclick="showTab('hero', this)">🖼️ หน้าแรก</button>
    <button class="btn btn-sm btn-secondary tab-btn" onclick="showTab('announce', this)">📢 ประกาศ</button>
    <button class="btn btn-sm btn-secondary tab-btn" onclick="showTab('appearance', this)">🎨 สีและธีม</button>
    <button class="btn btn-sm btn-secondary tab-btn" onclick="showTab('contact', this)">📞 ช่องทางติดต่อ</button>
    <button class="btn btn-sm btn-secondary tab-btn" onclick="showTab('notifications', this)">🔔 การแจ้งเตือน</button>
    <button class="btn btn-sm btn-secondary tab-btn" onclick="showTab('maintenance', this)">🔧 ปิดปรับปรุง</button>
</div>

<!-- ==================== TAB: ข้อมูลร้าน ==================== -->
<div class="settings-tab" id="tab-general">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
        <div class="card animate-in">
            <div class="card-body" style="padding:30px;">
                <h3 style="margin-bottom:20px;">🏪 ข้อมูลร้านค้า</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="save_general">
                    <div class="form-group">
                        <label>ชื่อร้าน</label>
                        <input type="text" name="site_name" class="form-control" value="<?= e($s['site_name'] ?? 'GameShop') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>ไอคอน / โลโก้ (Emoji)</label>
                        <input type="text" name="site_logo_emoji" class="form-control" value="<?= e($s['site_logo_emoji'] ?? '🎮') ?>" style="font-size:2rem;text-align:center;width:80px;">
                        <small style="color:var(--text-muted);">ใส่ Emoji 1 ตัว เช่น 🎮 🕹️ 🎯 🛒</small>
                    </div>
                    <div class="form-group">
                        <label>คำอธิบายร้าน</label>
                        <textarea name="site_description" class="form-control" rows="2"><?= e($s['site_description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>ข้อความ Footer</label>
                        <input type="text" name="site_footer_text" class="form-control" value="<?= e($s['site_footer_text'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>SEO Keywords</label>
                        <input type="text" name="site_seo_keywords" class="form-control" value="<?= e($s['site_seo_keywords'] ?? '') ?>" placeholder="คั่นด้วยเครื่องหมาย ,">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">💾 บันทึก</button>
                </form>
            </div>
        </div>
        <div class="card animate-in stagger-1">
            <div class="card-body" style="padding:30px;">
                <h3 style="margin-bottom:20px;">👁️ ตัวอย่าง Navbar</h3>
                <div style="background:var(--bg-secondary);border-radius:var(--radius-md);padding:16px;border:1px solid var(--border-color);">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <span style="font-size:2rem;" id="pv_logo"><?= e($s['site_logo_emoji'] ?? '🎮') ?></span>
                        <span style="font-size:1.3rem;font-weight:900;color:var(--text-primary);" id="pv_name"><?= e($s['site_name'] ?? 'GameShop') ?></span>
                    </div>
                    <p style="color:var(--text-muted);font-size:0.85rem;margin-top:8px;" id="pv_desc"><?= e($s['site_description'] ?? '') ?></p>
                </div>
                <div style="margin-top:16px;background:var(--bg-secondary);border-radius:var(--radius-md);padding:16px;border:1px solid var(--border-color);">
                    <h4 style="margin-bottom:8px;font-size:0.9rem;color:var(--text-muted);">Footer</h4>
                    <p style="font-size:0.85rem;color:var(--text-muted);" id="pv_footer"><?= e($s['site_footer_text'] ?? '') ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== TAB: หน้าแรก ==================== -->
<div class="settings-tab" id="tab-hero" style="display:none;">
    <div class="card animate-in">
        <div class="card-body" style="padding:30px;">
            <h3 style="margin-bottom:20px;">🖼️ ข้อความหน้าแรก (Hero Section)</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save_general">
                <div class="form-group">
                    <label>หัวข้อหลัก (Hero Title)</label>
                    <input type="text" name="site_hero_title" class="form-control" value="<?= e($s['site_hero_title'] ?? '') ?>" placeholder="เช่น ร้านขายไอดีเกมออนไลน์" style="font-size:1.1rem;font-weight:700;">
                </div>
                <div class="form-group">
                    <label>ข้อความรอง (Hero Subtitle)</label>
                    <textarea name="site_hero_subtitle" class="form-control" rows="2" placeholder="เช่น ไอดีเกมคุณภาพ ราคาถูก ปลอดภัย 100%"><?= e($s['site_hero_subtitle'] ?? '') ?></textarea>
                </div>
                <!-- Pass unchanged values -->
                <input type="hidden" name="site_name" value="<?= e($s['site_name'] ?? 'GameShop') ?>">
                <input type="hidden" name="site_logo_emoji" value="<?= e($s['site_logo_emoji'] ?? '🎮') ?>">
                <input type="hidden" name="site_description" value="<?= e($s['site_description'] ?? '') ?>">
                <input type="hidden" name="site_footer_text" value="<?= e($s['site_footer_text'] ?? '') ?>">
                <input type="hidden" name="site_seo_keywords" value="<?= e($s['site_seo_keywords'] ?? '') ?>">
                <button type="submit" class="btn btn-primary" style="width:100%;">💾 บันทึก</button>
            </form>
            <div style="margin-top:20px;background:var(--bg-secondary);border-radius:var(--radius-md);padding:30px;text-align:center;border:1px solid var(--border-color);">
                <h4 style="font-size:0.9rem;color:var(--text-muted);margin-bottom:12px;">👁️ ตัวอย่าง Hero</h4>
                <div style="background:var(--gradient-main);border-radius:var(--radius-md);padding:30px;">
                    <h2 style="color:white;font-size:1.5rem;margin-bottom:8px;"><?= e($s['site_hero_title'] ?? 'ร้านขายไอดีเกมออนไลน์') ?></h2>
                    <p style="color:rgba(255,255,255,0.8);font-size:0.9rem;"><?= e($s['site_hero_subtitle'] ?? '') ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== TAB: ประกาศ ==================== -->
<div class="settings-tab" id="tab-announce" style="display:none;">
    <div class="card animate-in">
        <div class="card-body" style="padding:30px;">
            <h3 style="margin-bottom:20px;">📢 แถบประกาศ</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save_announcement">
                <div class="form-group" style="display:flex;align-items:center;gap:12px;padding:16px;background:rgba(124,58,237,0.08);border-radius:var(--radius-md);">
                    <label style="margin:0;display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="site_announcement_active" value="1" <?= ($s['site_announcement_active'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--purple-500);">
                        <span>📢 เปิดแสดงประกาศบนหน้าเว็บ</span>
                    </label>
                </div>
                <div class="form-group">
                    <label>ประเภทประกาศ</label>
                    <select name="site_announcement_type" class="form-control">
                        <option value="info" <?= ($s['site_announcement_type'] ?? '') === 'info' ? 'selected' : '' ?>>ℹ️ ข้อมูล (น้ำเงิน)</option>
                        <option value="success" <?= ($s['site_announcement_type'] ?? '') === 'success' ? 'selected' : '' ?>>✅ สำเร็จ (เขียว)</option>
                        <option value="warning" <?= ($s['site_announcement_type'] ?? '') === 'warning' ? 'selected' : '' ?>>⚠️ เตือน (เหลือง)</option>
                        <option value="error" <?= ($s['site_announcement_type'] ?? '') === 'error' ? 'selected' : '' ?>>❌ ด่วน (แดง)</option>
                        <option value="promo" <?= ($s['site_announcement_type'] ?? '') === 'promo' ? 'selected' : '' ?>>🎉 โปรโมชัน (ม่วง)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>ข้อความประกาศ</label>
                    <textarea name="site_announcement" class="form-control" rows="3" placeholder="เช่น 🎉 โปรโมชันพิเศษ! ลด 20% ทุกสินค้า วันนี้ - 31 มี.ค."><?= e($s['site_announcement'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">💾 บันทึกประกาศ</button>
            </form>
            <?php if (!empty($s['site_announcement'])): ?>
            <div style="margin-top:20px;">
                <h4 style="font-size:0.9rem;color:var(--text-muted);margin-bottom:8px;">👁️ ตัวอย่าง</h4>
                <?php
                $ann_colors = [
                    'info' => 'rgba(96,165,250,0.15)', 'success' => 'rgba(110,231,183,0.15)',
                    'warning' => 'rgba(251,191,36,0.15)', 'error' => 'rgba(252,165,165,0.15)',
                    'promo' => 'rgba(124,58,237,0.15)'
                ];
                $ann_color = $ann_colors[$s['site_announcement_type'] ?? 'info'] ?? $ann_colors['info'];
                ?>
                <div style="background:<?= $ann_color ?>;padding:14px 20px;border-radius:var(--radius-md);text-align:center;font-size:0.9rem;">
                    <?= e($s['site_announcement'] ?? '') ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ==================== TAB: สี ==================== -->
<div class="settings-tab" id="tab-appearance" style="display:none;">
    <div class="card animate-in">
        <div class="card-body" style="padding:30px;">
            <h3 style="margin-bottom:20px;">🎨 สีและธีม</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save_appearance">
                <div class="form-group">
                    <label>สีหลัก (Primary Color)</label>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <input type="color" name="site_primary_color" value="<?= e($s['site_primary_color'] ?? '#7c3aed') ?>" style="width:60px;height:40px;border:none;cursor:pointer;border-radius:8px;">
                        <input type="text" class="form-control" value="<?= e($s['site_primary_color'] ?? '#7c3aed') ?>" readonly style="width:120px;font-family:monospace;">
                    </div>
                </div>
                <div class="form-group">
                    <label>เลือกสีด่วน</label>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <?php
                        $preset_colors = [
                            '#7c3aed' => 'ม่วง', '#6366f1' => 'อินดิโก้', '#3b82f6' => 'น้ำเงิน',
                            '#06b6d4' => 'ฟ้า', '#10b981' => 'เขียว', '#f59e0b' => 'ทอง',
                            '#ef4444' => 'แดง', '#ec4899' => 'ชมพู', '#8b5cf6' => 'ม่วงอ่อน',
                            '#14b8a6' => 'เทอร์ควอยซ์'
                        ];
                        foreach ($preset_colors as $hex => $name): ?>
                        <button type="button" onclick="document.querySelector('[name=site_primary_color]').value='<?= $hex ?>'" 
                                style="width:40px;height:40px;border-radius:10px;background:<?= $hex ?>;border:3px solid <?= ($s['site_primary_color'] ?? '') === $hex ? 'white' : 'transparent' ?>;cursor:pointer;transition:all 0.2s;" 
                                title="<?= $name ?>">
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">💾 บันทึกสี</button>
            </form>
        </div>
    </div>
</div>

<!-- ==================== TAB: ช่องทางติดต่อ ==================== -->
<div class="settings-tab" id="tab-contact" style="display:none;">
    <div class="card animate-in">
        <div class="card-body" style="padding:30px;">
            <h3 style="margin-bottom:20px;">📞 ช่องทางติดต่อ</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save_contact">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label>💚 LINE ID</label>
                        <input type="text" name="site_contact_line" class="form-control" value="<?= e($s['site_contact_line'] ?? '') ?>" placeholder="เช่น @gameshop">
                    </div>
                    <div class="form-group">
                        <label>📘 Facebook</label>
                        <input type="text" name="site_contact_facebook" class="form-control" value="<?= e($s['site_contact_facebook'] ?? '') ?>" placeholder="URL หรือชื่อเพจ">
                    </div>
                    <div class="form-group">
                        <label>💬 Discord</label>
                        <input type="text" name="site_contact_discord" class="form-control" value="<?= e($s['site_contact_discord'] ?? '') ?>" placeholder="ลิงก์เชิญ Discord">
                    </div>
                    <div class="form-group">
                        <label>📧 Email</label>
                        <input type="text" name="site_contact_email" class="form-control" value="<?= e($s['site_contact_email'] ?? '') ?>" placeholder="เช่น contact@gameshop.com">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">💾 บันทึกข้อมูลติดต่อ</button>
            </form>
        </div>
    </div>
</div>

<!-- ==================== TAB: ปิดปรับปรุง ==================== -->
<div class="settings-tab" id="tab-maintenance" style="display:none;">
    <div class="card animate-in">
        <div class="card-body" style="padding:30px;">
            <h3 style="margin-bottom:20px;">🔧 โหมดปิดปรับปรุง</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save_maintenance">
                <div class="form-group" style="display:flex;align-items:center;gap:12px;padding:16px;background:rgba(252,165,165,0.1);border-radius:var(--radius-md);">
                    <label style="margin:0;display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="site_maintenance" value="1" <?= ($s['site_maintenance'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:#ef4444;">
                        <span>🔧 เปิดโหมดปิดปรับปรุง (ลูกค้าจะเห็นหน้าปิดปรับปรุง)</span>
                    </label>
                </div>
                <div class="form-group">
                    <label>ข้อความแจ้งผู้ใช้</label>
                    <textarea name="site_maintenance_msg" class="form-control" rows="3" placeholder="ระบบกำลังปรับปรุง กรุณากลับมาใหม่ภายหลัง"><?= e($s['site_maintenance_msg'] ?? '') ?></textarea>
                </div>
                <div class="alert alert-error" style="margin-bottom:16px;">
                    ⚠️ เมื่อเปิดโหมดนี้ ลูกค้าจะไม่สามารถเข้าใช้งานเว็บไซต์ได้ แอดมินยังเข้าได้ปกติ
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">💾 บันทึก</button>
            </form>
        </div>
    </div>
</div>

<!-- ==================== TAB: การแจ้งเตือน ==================== -->
<div class="settings-tab" id="tab-notifications" style="display:none;">
    <div class="card animate-in" style="max-width: 800px;">
        <div class="card-body" style="padding:30px;">
            <h3>🔔 การแจ้งเตือน Discord Webhook</h3>
            <p style="color:var(--text-muted); margin-bottom:20px;">ระบุ Discord Webhook URL เพื่อรับการแจ้งเตือนทันทีเมื่อมีกิจกรรมเกิดขึ้น</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="save_notifications">
                
                <div class="form-group" style="margin-bottom:24px;">
                    <label>💰 แจ้งเตือนเมื่อมีการเติมเงิน (Topup Notification)</label>
                    <input type="text" name="webhook_topup" class="form-control" placeholder="https://discord.com/api/webhooks/..." value="<?= e($s['webhook_topup'] ?? '') ?>">
                    <small style="color:var(--text-muted);">แจ้งเตือนเมื่อลูกค้าแจ้งโอนเงินหรือเงินเข้าสำเร็จ</small>
                </div>

                <div class="form-group" style="margin-bottom:24px;">
                    <label>🛒 แจ้งเตือนเมื่อมีการซื้อสินค้า (Purchase Notification)</label>
                    <input type="text" name="webhook_purchase" class="form-control" placeholder="https://discord.com/api/webhooks/..." value="<?= e($s['webhook_purchase'] ?? '') ?>">
                    <small style="color:var(--text-muted);">แจ้งเตือนเมื่อลูกค้าซื้อสินค้าสำเร็จ</small>
                </div>

                <button type="submit" class="btn btn-primary">💾 บันทึกการแจ้งเตือน</button>
            </form>
        </div>
    </div>
</div>

<script>
function showTab(name, btn) {
    // Hide all tabs
    document.querySelectorAll('.settings-tab').forEach(t => t.style.display = 'none');
    // Show selected
    document.getElementById('tab-' + name).style.display = 'block';
    // Update buttons
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-secondary');
    });
    btn.classList.remove('btn-secondary');
    btn.classList.add('btn-primary');
}

// Live preview for general tab
const nameInput = document.querySelector('[name=site_name]');
const logoInput = document.querySelector('[name=site_logo_emoji]');
const descInput = document.querySelector('[name=site_description]');
const footerInput = document.querySelector('[name=site_footer_text]');

if (nameInput) nameInput.addEventListener('input', e => { const el = document.getElementById('pv_name'); if(el) el.textContent = e.target.value; });
if (logoInput) logoInput.addEventListener('input', e => { const el = document.getElementById('pv_logo'); if(el) el.textContent = e.target.value; });
if (descInput) descInput.addEventListener('input', e => { const el = document.getElementById('pv_desc'); if(el) el.textContent = e.target.value; });
if (footerInput) footerInput.addEventListener('input', e => { const el = document.getElementById('pv_footer'); if(el) el.textContent = e.target.value; });

// Color picker sync
const colorPicker = document.querySelector('[name=site_primary_color]');
if (colorPicker) {
    colorPicker.addEventListener('input', e => {
        const textInput = colorPicker.parentElement.querySelector('input[type=text]');
        if (textInput) textInput.value = e.target.value;
    });
}
</script>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns: 1fr 1fr"],
    div[style*="grid-template-columns:1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
