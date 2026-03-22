<?php
$page_title = 'จัดการโค้ดส่วนลด — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// ============================================================
// Ensure extra columns exist (safe migration)
// ============================================================
$migration_cols = [
    "ALTER TABLE `promo_codes` ADD COLUMN `title` VARCHAR(255) DEFAULT '' AFTER `code`",
    "ALTER TABLE `promo_codes` ADD COLUMN `description` TEXT DEFAULT NULL AFTER `title`",
    "ALTER TABLE `promo_codes` ADD COLUMN `discount_type` VARCHAR(20) DEFAULT 'fixed' AFTER `type`",
    "ALTER TABLE `promo_codes` ADD COLUMN `min_purchase` DECIMAL(10,2) DEFAULT 0 AFTER `value`",
    "ALTER TABLE `promo_codes` ADD COLUMN `max_discount` DECIMAL(10,2) DEFAULT 0 AFTER `min_purchase`",
];
foreach ($migration_cols as $sql) {
    try { $pdo->exec($sql); } catch (PDOException $e) { /* column exists */ }
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = $_POST['type'] ?? 'balance';
        $discount_type = $_POST['discount_type'] ?? 'fixed';
        $value = floatval($_POST['value'] ?? 0);
        $min_purchase = floatval($_POST['min_purchase'] ?? 0);
        $max_discount = floatval($_POST['max_discount'] ?? 0);
        $max_uses = intval($_POST['max_uses'] ?? 1);
        $expires_at = $_POST['expires_at'] ?? '';

        if (empty($code) || $value <= 0) {
            $error = 'กรุณากรอกโค้ดและมูลค่าให้ถูกต้อง';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO promo_codes (code, title, description, type, discount_type, value, min_purchase, max_discount, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$code, $title, $description, $type, $discount_type, $value, $min_purchase, $max_discount, $max_uses, $expires_at ?: null]);
                $success = 'สร้างโค้ด "' . $code . '" สำเร็จ!';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = 'โค้ดนี้มีอยู่แล้ว กรุณาใช้โค้ดอื่น';
                } else {
                    $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'add_bulk') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = $_POST['type'] ?? 'balance';
        $discount_type = $_POST['discount_type'] ?? 'fixed';
        $value = floatval($_POST['value'] ?? 0);
        $min_purchase = floatval($_POST['min_purchase'] ?? 0);
        $max_discount = floatval($_POST['max_discount'] ?? 0);
        $max_uses = intval($_POST['max_uses'] ?? 1);
        $count = intval($_POST['count'] ?? 1);
        $prefix = strtoupper(trim($_POST['prefix'] ?? 'PROMO'));
        $expires_at = $_POST['expires_at'] ?? '';

        if ($value <= 0 || $count <= 0 || $count > 100) {
            $error = 'กรุณากรอกข้อมูลให้ถูกต้อง (สร้างได้สูงสุด 100 โค้ด)';
        } else {
            $created = 0;
            $stmt = $pdo->prepare("INSERT INTO promo_codes (code, title, description, type, discount_type, value, min_purchase, max_discount, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            for ($i = 0; $i < $count; $i++) {
                $code = $prefix . '-' . strtoupper(substr(md5(mt_rand()), 0, 6));
                try {
                    $stmt->execute([$code, $title, $description, $type, $discount_type, $value, $min_purchase, $max_discount, $max_uses, $expires_at ?: null]);
                    $created++;
                } catch (PDOException $e) { /* skip duplicates */ }
            }
            $success = "สร้างโค้ดสำเร็จ {$created} รายการ!";
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = $_POST['type'] ?? 'balance';
        $discount_type = $_POST['discount_type'] ?? 'fixed';
        $value = floatval($_POST['value'] ?? 0);
        $min_purchase = floatval($_POST['min_purchase'] ?? 0);
        $max_discount = floatval($_POST['max_discount'] ?? 0);
        $max_uses = intval($_POST['max_uses'] ?? 1);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $expires_at = $_POST['expires_at'] ?? '';

        if (empty($code) || $value <= 0) {
            $error = 'กรุณากรอกโค้ดและมูลค่าให้ถูกต้อง';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE promo_codes SET code=?, title=?, description=?, type=?, discount_type=?, value=?, min_purchase=?, max_discount=?, max_uses=?, is_active=?, expires_at=? WHERE id=?");
                $stmt->execute([$code, $title, $description, $type, $discount_type, $value, $min_purchase, $max_discount, $max_uses, $is_active, $expires_at ?: null, $id]);
                $success = 'อัปเดตโค้ด "' . $code . '" สำเร็จ!';
            } catch (PDOException $e) {
                $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'toggle') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE promo_codes SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'อัปเดตสถานะโค้ดสำเร็จ';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM promo_code_uses WHERE code_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM promo_codes WHERE id = ?")->execute([$id]);
            $success = 'ลบโค้ดสำเร็จ';
        } catch (PDOException $e) {
            $error = 'ไม่สามารถลบโค้ดได้';
        }
    }
}

// Get all codes
$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT * FROM promo_codes";
if ($filter === 'active') $sql .= " WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND used_count < max_uses";
elseif ($filter === 'inactive') $sql .= " WHERE is_active = 0";
elseif ($filter === 'expired') $sql .= " WHERE expires_at IS NOT NULL AND expires_at < NOW()";
elseif ($filter === 'balance') $sql .= " WHERE type = 'balance'";
elseif ($filter === 'discount') $sql .= " WHERE type = 'discount'";
$sql .= " ORDER BY created_at DESC";
$codes = $pdo->query($sql)->fetchAll();

$active_count = $pdo->query("SELECT COUNT(*) FROM promo_codes WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND used_count < max_uses")->fetchColumn();
$total_count = $pdo->query("SELECT COUNT(*) FROM promo_codes")->fetchColumn();
$total_used = $pdo->query("SELECT COALESCE(SUM(used_count), 0) FROM promo_codes")->fetchColumn();
$total_value = $pdo->query("SELECT COALESCE(SUM(value * used_count), 0) FROM promo_codes WHERE type = 'balance'")->fetchColumn();
?>

<div class="admin-header">
    <h1>🎟️ จัดการโค้ดส่วนลด</h1>
    <div style="display:flex;gap:8px;">
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('active')">➕ สร้างโค้ด</button>
        <button class="btn btn-secondary btn-sm" onclick="document.getElementById('bulkModal').classList.add('active')">📦 สร้างแบบกลุ่ม</button>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4, 1fr);margin-bottom:20px;">
    <div class="stat-card animate-in stagger-1">
        <div class="stat-icon">🎟️</div>
        <div class="stat-value"><?= $total_count ?></div>
        <div class="stat-label">โค้ดทั้งหมด</div>
    </div>
    <div class="stat-card animate-in stagger-2">
        <div class="stat-icon">✅</div>
        <div class="stat-value" style="color:#6ee7b7;"><?= $active_count ?></div>
        <div class="stat-label">ใช้งานได้</div>
    </div>
    <div class="stat-card animate-in stagger-3">
        <div class="stat-icon">📊</div>
        <div class="stat-value"><?= $total_used ?></div>
        <div class="stat-label">ใช้ไปแล้ว (ครั้ง)</div>
    </div>
    <div class="stat-card animate-in stagger-4">
        <div class="stat-icon">💰</div>
        <div class="stat-value" style="color:var(--accent-gold);"><?= formatMoney($total_value) ?></div>
        <div class="stat-label">มูลค่าที่แจกไป</div>
    </div>
</div>

<!-- Filters -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
    <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">📋 ทั้งหมด (<?= $total_count ?>)</a>
    <a href="?filter=active" class="btn btn-sm <?= $filter === 'active' ? 'btn-success' : 'btn-secondary' ?>">✅ ใช้งานได้</a>
    <a href="?filter=inactive" class="btn btn-sm <?= $filter === 'inactive' ? 'btn-danger' : 'btn-secondary' ?>">❌ ปิดใช้งาน</a>
    <a href="?filter=expired" class="btn btn-sm <?= $filter === 'expired' ? 'btn-warning' : 'btn-secondary' ?>">⏰ หมดอายุ</a>
    <div style="border-left:1px solid var(--border-color);height:24px;"></div>
    <a href="?filter=balance" class="btn btn-sm <?= $filter === 'balance' ? 'btn-info' : 'btn-secondary' ?>">💰 เติมเงิน</a>
    <a href="?filter=discount" class="btn btn-sm <?= $filter === 'discount' ? 'btn-info' : 'btn-secondary' ?>">🏷️ ส่วนลด</a>
</div>

<?php if (empty($codes)): ?>
<div class="card"><div class="card-body text-center" style="padding:40px;color:var(--text-muted);">🎟️ ยังไม่มีโค้ด<br><small>คลิก "สร้างโค้ด" เพื่อเริ่มต้น</small></div></div>
<?php else: ?>
<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>โค้ด</th>
                <th>หัวข้อ / คำอธิบาย</th>
                <th>ประเภท</th>
                <th>มูลค่า</th>
                <th>เงื่อนไข</th>
                <th>ใช้แล้ว / สูงสุด</th>
                <th>หมดอายุ</th>
                <th>สถานะ</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($codes as $c): ?>
            <?php
                $is_expired = $c['expires_at'] && strtotime($c['expires_at']) < time();
                $is_full = $c['used_count'] >= $c['max_uses'];
            ?>
            <tr>
                <td>
                    <code style="font-size:0.9rem;font-weight:700;color:var(--purple-400);background:rgba(124,58,237,0.1);padding:4px 10px;border-radius:4px;display:inline-block;"><?= e($c['code']) ?></code>
                </td>
                <td>
                    <?php if (!empty($c['title'])): ?>
                    <div style="font-weight:600;margin-bottom:2px;"><?= e($c['title']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($c['description'])): ?>
                    <div style="font-size:0.8rem;color:var(--text-muted);"><?= e(mb_strimwidth($c['description'], 0, 50, '...')) ?></div>
                    <?php endif; ?>
                    <?php if (empty($c['title']) && empty($c['description'])): ?>
                    <span style="color:var(--text-muted);font-size:0.8rem;">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($c['type'] === 'balance'): ?>
                    <span class="badge badge-info">💰 เติมเงิน</span>
                    <?php else: ?>
                    <span class="badge badge-warning">🏷️ ส่วนลด</span>
                    <?php endif; ?>
                </td>
                <td style="font-weight:700;color:var(--accent-gold);">
                    <?php
                    $dt = $c['discount_type'] ?? 'fixed';
                    if ($dt === 'percent') {
                        echo e($c['value']) . '%';
                    } else {
                        echo formatMoney($c['value']);
                    }
                    ?>
                </td>
                <td style="font-size:0.8rem;color:var(--text-muted);">
                    <?php
                    $conditions = [];
                    if ($c['min_purchase'] > 0) $conditions[] = 'ขั้นต่ำ ' . formatMoney($c['min_purchase']);
                    if ($c['max_discount'] > 0 && $dt === 'percent') $conditions[] = 'ลดสูงสุด ' . formatMoney($c['max_discount']);
                    echo $conditions ? implode('<br>', $conditions) : '-';
                    ?>
                </td>
                <td>
                    <span style="font-weight:600;"><?= $c['used_count'] ?></span>
                    <span style="color:var(--text-muted);">/ <?= $c['max_uses'] ?></span>
                </td>
                <td>
                    <?php if ($c['expires_at']): ?>
                    <span style="color:<?= $is_expired ? '#fca5a5' : 'var(--text-muted)' ?>;font-size:0.8rem;">
                        <?= date('d/m/Y H:i', strtotime($c['expires_at'])) ?>
                        <?= $is_expired ? '<br>(หมดอายุ)' : '' ?>
                    </span>
                    <?php else: ?>
                    <span style="color:var(--text-muted);font-size:0.8rem;">ไม่จำกัด</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!$c['is_active']): ?>
                    <span class="badge badge-danger">❌ ปิด</span>
                    <?php elseif ($is_expired): ?>
                    <span class="badge badge-warning">⏰ หมดอายุ</span>
                    <?php elseif ($is_full): ?>
                    <span class="badge badge-warning">🔒 ใช้ครบ</span>
                    <?php else: ?>
                    <span class="badge badge-success">✅ ใช้ได้</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <button class="btn btn-secondary btn-sm" onclick='editCode(<?= json_encode($c) ?>)' title="แก้ไข">✏️</button>
                        <form method="POST">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $c['is_active'] ? 'btn-warning' : 'btn-success' ?>" title="<?= $c['is_active'] ? 'ปิดใช้งาน' : 'เปิดใช้งาน' ?>">
                                <?= $c['is_active'] ? '🚫' : '✅' ?>
                            </button>
                        </form>
                        <form method="POST" onsubmit="return confirm('ลบโค้ด <?= e($c['code']) ?> ?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" title="ลบ">🗑️</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ==================== Add Single Code Modal ==================== -->
<div class="modal-overlay" id="addModal">
    <div class="modal" style="max-width:600px;">
        <h2>➕ สร้างโค้ดส่วนลด</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>🏷️ โค้ด <span style="color:#fca5a5;">*</span></label>
                    <input type="text" name="code" class="form-control" placeholder="เช่น WELCOME100" required style="text-transform:uppercase;font-weight:700;">
                </div>
                <div class="form-group">
                    <label>📝 หัวข้อโปรโมชัน</label>
                    <input type="text" name="title" class="form-control" placeholder="เช่น โค้ดต้อนรับสมาชิกใหม่">
                </div>
            </div>

            <div class="form-group">
                <label>📄 คำอธิบาย</label>
                <textarea name="description" class="form-control" rows="2" placeholder="เช่น รับส่วนลด 50 บาท สำหรับสมาชิกใหม่ ใช้ได้ 1 ครั้ง/คน"></textarea>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>📦 ประเภท</label>
                    <select name="type" class="form-control" id="add_type" onchange="toggleAddDiscountFields()">
                        <option value="balance">💰 เติมเงิน — เพิ่มยอดเงินให้ผู้ใช้</option>
                        <option value="discount">🏷️ ส่วนลด — ลดราคาสินค้า</option>
                    </select>
                </div>
                <div class="form-group" id="add_discount_type_group" style="display:none;">
                    <label>💹 รูปแบบส่วนลด</label>
                    <select name="discount_type" class="form-control" id="add_discount_type">
                        <option value="fixed">฿ ลดเป็นจำนวนเงิน (บาท)</option>
                        <option value="percent">% ลดเป็นเปอร์เซ็นต์</option>
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>💰 มูลค่า <span style="color:#fca5a5;">*</span></label>
                    <input type="number" name="value" class="form-control" step="0.01" min="1" required placeholder="50">
                    <small style="color:var(--text-muted);" id="add_value_hint">จำนวนเงิน (บาท)</small>
                </div>
                <div class="form-group" id="add_min_group" style="display:none;">
                    <label>🛒 ซื้อขั้นต่ำ</label>
                    <input type="number" name="min_purchase" class="form-control" step="0.01" min="0" value="0" placeholder="0">
                    <small style="color:var(--text-muted);">0 = ไม่จำกัด</small>
                </div>
                <div class="form-group" id="add_max_group" style="display:none;">
                    <label>🔒 ลดสูงสุด</label>
                    <input type="number" name="max_discount" class="form-control" step="0.01" min="0" value="0" placeholder="0">
                    <small style="color:var(--text-muted);">สำหรับ % ลด, 0=ไม่จำกัด</small>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>🔢 จำนวนครั้งที่ใช้ได้ (ทั้งหมด)</label>
                    <input type="number" name="max_uses" class="form-control" min="1" value="1" required>
                </div>
                <div class="form-group">
                    <label>📅 วันหมดอายุ</label>
                    <input type="datetime-local" name="expires_at" class="form-control">
                    <small style="color:var(--text-muted);">ไม่ระบุ = ไม่จำกัด</small>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">✅ สร้างโค้ด</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== Bulk Add Modal ==================== -->
<div class="modal-overlay" id="bulkModal">
    <div class="modal" style="max-width:600px;">
        <h2>📦 สร้างโค้ดแบบกลุ่ม</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_bulk">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>🔤 คำนำหน้า (Prefix)</label>
                    <input type="text" name="prefix" class="form-control" value="PROMO" placeholder="เช่น PROMO, GIFT" style="text-transform:uppercase;">
                    <small style="color:var(--text-muted);">ผลลัพธ์: PROMO-A1B2C3</small>
                </div>
                <div class="form-group">
                    <label>🔢 จำนวนโค้ด (สูงสุด 100)</label>
                    <input type="number" name="count" class="form-control" min="1" max="100" value="10" required>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>📝 หัวข้อ (ใช้ร่วมกัน)</label>
                    <input type="text" name="title" class="form-control" placeholder="เช่น โค้ดแจกอีเวนต์">
                </div>
                <div class="form-group">
                    <label>📦 ประเภท</label>
                    <select name="type" class="form-control">
                        <option value="balance">💰 เติมเงิน</option>
                        <option value="discount">🏷️ ส่วนลด</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>📄 คำอธิบาย</label>
                <textarea name="description" class="form-control" rows="2" placeholder="เช่น โค้ดพิเศษจากอีเวนต์ครบรอบ 1 ปี"></textarea>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>💹 รูปแบบ</label>
                    <select name="discount_type" class="form-control">
                        <option value="fixed">฿ จำนวนเงิน</option>
                        <option value="percent">% เปอร์เซ็นต์</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>💰 มูลค่าต่อโค้ด</label>
                    <input type="number" name="value" class="form-control" step="0.01" min="1" required placeholder="50">
                </div>
                <div class="form-group">
                    <label>🔢 ใช้ได้ต่อโค้ด</label>
                    <input type="number" name="max_uses" class="form-control" min="1" value="1" required>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>🛒 ซื้อขั้นต่ำ (0=ไม่จำกัด)</label>
                    <input type="number" name="min_purchase" class="form-control" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>📅 วันหมดอายุ</label>
                    <input type="datetime-local" name="expires_at" class="form-control">
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">📦 สร้างโค้ดทั้งหมด</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('bulkModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== Edit Code Modal ==================== -->
<div class="modal-overlay" id="editModal">
    <div class="modal" style="max-width:600px;">
        <h2>✏️ แก้ไขโค้ด</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="ec_id">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>🏷️ โค้ด</label>
                    <input type="text" name="code" id="ec_code" class="form-control" required style="text-transform:uppercase;font-weight:700;">
                </div>
                <div class="form-group">
                    <label>📝 หัวข้อโปรโมชัน</label>
                    <input type="text" name="title" id="ec_title" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label>📄 คำอธิบาย</label>
                <textarea name="description" id="ec_description" class="form-control" rows="2"></textarea>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>📦 ประเภท</label>
                    <select name="type" id="ec_type" class="form-control" onchange="toggleEditDiscountFields()">
                        <option value="balance">💰 เติมเงิน</option>
                        <option value="discount">🏷️ ส่วนลด</option>
                    </select>
                </div>
                <div class="form-group" id="ec_discount_type_group">
                    <label>💹 รูปแบบส่วนลด</label>
                    <select name="discount_type" id="ec_discount_type" class="form-control">
                        <option value="fixed">฿ จำนวนเงิน</option>
                        <option value="percent">% เปอร์เซ็นต์</option>
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>💰 มูลค่า</label>
                    <input type="number" name="value" id="ec_value" class="form-control" step="0.01" min="1" required>
                </div>
                <div class="form-group">
                    <label>🛒 ซื้อขั้นต่ำ</label>
                    <input type="number" name="min_purchase" id="ec_min_purchase" class="form-control" step="0.01" min="0">
                </div>
                <div class="form-group">
                    <label>🔒 ลดสูงสุด</label>
                    <input type="number" name="max_discount" id="ec_max_discount" class="form-control" step="0.01" min="0">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>🔢 จำนวนครั้งที่ใช้ได้</label>
                    <input type="number" name="max_uses" id="ec_max_uses" class="form-control" min="1" required>
                </div>
                <div class="form-group">
                    <label>📅 วันหมดอายุ</label>
                    <input type="datetime-local" name="expires_at" id="ec_expires_at" class="form-control">
                </div>
            </div>

            <div class="form-group" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(124,58,237,0.08);border-radius:var(--radius-md);">
                <label style="margin:0;display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_active" id="ec_is_active" value="1" style="width:18px;height:18px;accent-color:var(--purple-500);">
                    <span>✅ เปิดใช้งาน</span>
                </label>
            </div>

            <div style="display:flex;gap:10px;margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">💾 บันทึก</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('editModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
// Toggle discount-specific fields
function toggleAddDiscountFields() {
    const type = document.getElementById('add_type').value;
    const show = type === 'discount';
    document.getElementById('add_discount_type_group').style.display = show ? 'block' : 'none';
    document.getElementById('add_min_group').style.display = show ? 'block' : 'none';
    document.getElementById('add_max_group').style.display = show ? 'block' : 'none';
    document.getElementById('add_value_hint').textContent = show ? 'จำนวนเงินหรือเปอร์เซ็นต์' : 'จำนวนเงิน (บาท)';
}

function toggleEditDiscountFields() {
    const type = document.getElementById('ec_type').value;
    const show = type === 'discount';
    document.getElementById('ec_discount_type_group').style.display = show ? 'block' : 'none';
}

// Edit code
function editCode(c) {
    document.getElementById('ec_id').value = c.id;
    document.getElementById('ec_code').value = c.code;
    document.getElementById('ec_title').value = c.title || '';
    document.getElementById('ec_description').value = c.description || '';
    document.getElementById('ec_type').value = c.type;
    document.getElementById('ec_discount_type').value = c.discount_type || 'fixed';
    document.getElementById('ec_value').value = c.value;
    document.getElementById('ec_min_purchase').value = c.min_purchase || 0;
    document.getElementById('ec_max_discount').value = c.max_discount || 0;
    document.getElementById('ec_max_uses').value = c.max_uses;
    document.getElementById('ec_is_active').checked = c.is_active == 1;
    
    if (c.expires_at) {
        // Convert to datetime-local format
        const d = new Date(c.expires_at);
        const formatted = d.getFullYear() + '-' + 
            String(d.getMonth()+1).padStart(2,'0') + '-' + 
            String(d.getDate()).padStart(2,'0') + 'T' + 
            String(d.getHours()).padStart(2,'0') + ':' + 
            String(d.getMinutes()).padStart(2,'0');
        document.getElementById('ec_expires_at').value = formatted;
    } else {
        document.getElementById('ec_expires_at').value = '';
    }

    toggleEditDiscountFields();
    document.getElementById('editModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
