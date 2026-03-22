<?php
$page_title = 'จัดการสินค้า — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Helper for image upload
    $upload_image = function($file_var, $prefix) {
        if (!empty($_FILES[$file_var]['name']) && $_FILES[$file_var]['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES[$file_var]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $target = __DIR__ . '/../uploads/products/' . $filename;
                if (!is_dir(__DIR__ . '/../uploads/products')) mkdir(__DIR__ . '/../uploads/products', 0755, true);
                if (move_uploaded_file($_FILES[$file_var]['tmp_name'], $target)) {
                    return $filename;
                }
            }
        }
        return '';
    };

    if ($action === 'add') {
        $category_id = intval($_POST['category_id']);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));
        $game_id_value = trim($_POST['game_id_value'] ?? '');
        
        $image = $upload_image('product_image', 'prod');

        if (empty($name) || $price <= 0) {
            $error = 'กรุณากรอกข้อมูลให้ครบ';
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, game_id_value, image) VALUES (?, ?, ?, ?, ?, ?)");
            for ($i = 0; $i < $quantity; $i++) {
                $final_id = $game_id_value;
                if (empty($final_id)) {
                    $final_id = 'GEN-' . strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
                }
                $stmt->execute([$category_id, $name, $description, $price, $final_id, $image]);
            }
            $success = "เพิ่มสินค้า \"{$name}\" ทั้งหมด {$quantity} ชิ้นสำเร็จ";
        }
    } elseif ($action === 'add_bulk') {
        $category_id = intval($_POST['category_id']);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $ids_text = trim($_POST['game_ids'] ?? '');
        
        $image = $upload_image('product_image', 'prod');

        if (empty($name) || $price <= 0 || empty($ids_text)) {
            $error = 'กรุณากรอกข้อมูลให้ครบ';
        } else {
            $ids = array_filter(array_map('trim', explode("\n", $ids_text)));
            $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, game_id_value, image) VALUES (?, ?, ?, ?, ?, ?)");
            $count = 0;
            foreach ($ids as $gid) {
                if (!empty($gid)) {
                    $stmt->execute([$category_id, $name, $description, $price, $gid, $image]);
                    $count++;
                }
            }
            $success = "เพิ่มสินค้า {$count} รายการสำเร็จ";
        }
    } elseif ($action === 'add_stock') {
        $ref_id = intval($_POST['ref_id'] ?? 0);
        $ids_text = trim($_POST['game_ids'] ?? '');

        // Get reference product
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$ref_id]);
        $ref = $stmt->fetch();

        $mode = $_POST['stock_mode'] ?? 'list'; // 'list' or 'qty'
        $quantity = max(1, intval($_POST['quantity'] ?? 1));

        if (!$ref) {
            $error = 'ไม่พบข้อมูลสินค้าอ้างอิง';
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, game_id_value, image) VALUES (?, ?, ?, ?, ?, ?)");
            $count = 0;
            if ($mode === 'list') {
                $ids = array_filter(array_map('trim', explode("\n", $ids_text)));
                foreach ($ids as $gid) {
                    if (!empty($gid)) {
                        $stmt->execute([$ref['category_id'], $ref['name'], $ref['description'], $ref['price'], $gid, $ref['image']]);
                        $count++;
                    }
                }
            } else {
                for ($i = 0; $i < $quantity; $i++) {
                    $final_id = $ref['game_id_value'];
                    if (empty($final_id)) {
                         $final_id = 'GEN-' . strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
                    }
                    $stmt->execute([$ref['category_id'], $ref['name'], $ref['description'], $ref['price'], $final_id, $ref['image']]);
                    $count++;
                }
            }
            $success = "เพิ่มสต็อก {$count} ชิ้นให้ \"{$ref['name']}\" สำเร็จ";
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $category_id = intval($_POST['category_id']);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $game_id_value = trim($_POST['game_id_value'] ?? '');

        $new_image = $upload_image('product_image', 'prod');
        
        if ($new_image) {
            // Delete old
            $old = $pdo->prepare("SELECT image FROM products WHERE id = ?");
            $old->execute([$id]);
            $old_img = $old->fetchColumn();
            if ($old_img && file_exists(__DIR__ . '/../uploads/products/' . $old_img)) {
                @unlink(__DIR__ . '/../uploads/products/' . $old_img);
            }
            
            $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, game_id_value=?, image=? WHERE id=?");
            $stmt->execute([$category_id, $name, $description, $price, $game_id_value, $new_image, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, game_id_value=? WHERE id=?");
            $stmt->execute([$category_id, $name, $description, $price, $game_id_value, $id]);
        }
        $success = 'อัปเดตสินค้าสำเร็จ';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        // Delete image first
        $old = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $old->execute([$id]);
        $old_img = $old->fetchColumn();
        if ($old_img && file_exists(__DIR__ . '/../uploads/products/' . $old_img)) {
            @unlink(__DIR__ . '/../uploads/products/' . $old_img);
        }

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND is_sold = 0");
        $stmt->execute([$id]);
        $success = $stmt->rowCount() ? 'ลบสินค้าสำเร็จ' : 'ไม่สามารถลบสินค้าที่ขายไปแล้วได้';
    } elseif ($action === 'edit_group') {
        $ref_id = intval($_POST['ref_id']);
        $new_category_id = intval($_POST['category_id']);
        $new_name = trim($_POST['name'] ?? '');
        $new_description = trim($_POST['description'] ?? '');
        $new_price = floatval($_POST['price'] ?? 0);

        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$ref_id]);
        $old = $stmt->fetch();

        if ($old) {
            $new_image = $upload_image('product_image', 'prod');
            if (!$new_image) $new_image = $old['image'];
            
            $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, image=? 
                                  WHERE name=? AND category_id=? AND price=? AND (description=? OR (description IS NULL))");
            $stmt->execute([$new_category_id, $new_name, $new_description, $new_price, $new_image, $old['name'], $old['category_id'], $old['price'], $old['description']]);
            $success = "อัปเดตกลุ่มสินค้าชุดนี้สำเร็จ (" . $stmt->rowCount() . " รายการ)";
        }
    } elseif ($action === 'delete_group') {
        $ref_id = intval($_POST['ref_id']);
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$ref_id]);
        $old = $stmt->fetch();
        if ($old) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE name=? AND category_id=? AND is_sold=0");
            $stmt->execute([$old['name'], $old['category_id']]);
            $success = "ลบสินค้าพร้อมขายในกลุ่มนี้ทั้งหมด {$stmt->rowCount()} รายการสำเร็จ";
        }
    }
}

// Filter & Search
$filter_cat = intval($_GET['category'] ?? 0);
$filter_status = $_GET['status'] ?? '';
$filter_search = trim($_GET['search'] ?? '');
$view_mode = $_GET['view'] ?? 'stock'; // ตั้งเป็นสต็อกเป็นค่าเริ่มต้นตามคำขอผู้ใช้

if ($view_mode === 'stock') {
    $sql = "SELECT p.name, p.category_id, p.description, p.price, p.image,
                   c.name as category_name, c.icon as category_icon, c.image as category_image,
                   COUNT(*) as total_count,
                   SUM(CASE WHEN p.is_sold = 0 THEN 1 ELSE 0 END) as available_count,
                   SUM(CASE WHEN p.is_sold = 1 THEN 1 ELSE 0 END) as sold_count,
                   MIN(p.id) as first_id
            FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1";
    $params = [];
    if ($filter_cat) { $sql .= " AND p.category_id = ?"; $params[] = $filter_cat; }
    if ($filter_search) { 
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)"; 
        $params[] = "%$filter_search%";
        $params[] = "%$filter_search%";
    }
    $sql .= " GROUP BY p.name, p.category_id, p.description, p.price, p.image, c.name, c.icon, c.image ORDER BY p.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $stock_groups = $stmt->fetchAll();
} else {
    $sql = "SELECT p.*, c.name as category_name, c.icon as category_icon, c.image as category_image FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1";
    $params = [];
    if ($filter_cat) { $sql .= " AND p.category_id = ?"; $params[] = $filter_cat; }
    if ($filter_status === 'available') { $sql .= " AND p.is_sold = 0"; }
    elseif ($filter_status === 'sold') { $sql .= " AND p.is_sold = 1"; }
    if ($filter_search) { 
        $sql .= " AND (p.name LIKE ? OR p.game_id_value LIKE ?)"; 
        $params[] = "%$filter_search%";
        $params[] = "%$filter_search%";
    }
    $sql .= " ORDER BY p.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}

// Get total stats
$total_available = $pdo->query("SELECT COUNT(*) FROM products WHERE is_sold = 0")->fetchColumn();
$total_sold = $pdo->query("SELECT COUNT(*) FROM products WHERE is_sold = 1")->fetchColumn();
$total_all = $total_available + $total_sold;
?>

<div class="admin-header">
    <h1>🎮 จัดการสินค้า</h1>
    <div style="display:flex;gap:12px;align-items:center;">
        <form method="GET" style="display:flex;gap:4px;margin-right:12px;">
            <input type="hidden" name="view" value="<?= e($view_mode) ?>">
            <select name="category" class="form-control" style="width:140px;height:36px;font-size:0.85rem;padding:0 8px;" onchange="this.form.submit()">
                <option value="0">📂 หมวดหมู่ทั้งหมด</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $filter_cat == $cat['id'] ? 'selected' : '' ?>><?= $cat['icon'] ?> <?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($filter_status): ?><input type="hidden" name="status" value="<?= e($filter_status) ?>"><?php endif; ?>
            <input type="text" name="search" class="form-control" placeholder="ค้นหาชื่อ..." value="<?= e($filter_search) ?>" style="width:180px;height:36px;font-size:0.85rem;padding:0 12px;">
            <button type="submit" class="btn btn-primary btn-sm">🔍</button>
        </form>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('active')">➕ เพิ่มสินค้า</button>
            <button class="btn btn-secondary btn-sm" onclick="document.getElementById('bulkModal').classList.add('active')">📦 เพิ่มแบบกลุ่ม</button>
        </div>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3, 1fr);margin-bottom:20px;">
    <div class="stat-card animate-in stagger-1">
        <div class="stat-icon">📦</div>
        <div class="stat-value"><?= $total_all ?></div>
        <div class="stat-label">สินค้าทั้งหมด</div>
    </div>
    <div class="stat-card animate-in stagger-2">
        <div class="stat-icon">✅</div>
        <div class="stat-value" style="color:#6ee7b7;"><?= $total_available ?></div>
        <div class="stat-label">พร้อมขาย</div>
    </div>
    <div class="stat-card animate-in stagger-3">
        <div class="stat-icon">💰</div>
        <div class="stat-value" style="color:#fca5a5;"><?= $total_sold ?></div>
        <div class="stat-label">ขายแล้ว</div>
    </div>
</div>

<!-- View Toggle & Filters -->
<div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;gap:4px;background:var(--bg-secondary);border-radius:var(--radius-md);padding:4px;">
        <a href="?view=items<?= $filter_cat ? '&category='.$filter_cat : '' ?><?= $filter_status ? '&status='.$filter_status : '' ?>" 
           class="btn btn-sm <?= $view_mode === 'items' ? 'btn-primary' : 'btn-secondary' ?>" style="border-radius:6px;">📋 รายชิ้น</a>
        <a href="?view=stock<?= $filter_cat ? '&category='.$filter_cat : '' ?>" 
           class="btn btn-sm <?= $view_mode === 'stock' ? 'btn-primary' : 'btn-secondary' ?>" style="border-radius:6px;">📊 สต็อก</a>
    </div>
    <div style="border-left:1px solid var(--border-color);height:24px;"></div>
    <?php if ($view_mode === 'items'): ?>
    <a href="?view=items" class="btn btn-sm <?= !$filter_cat && !$filter_status ? 'btn-primary' : 'btn-secondary' ?>">ทั้งหมด (<?= $total_all ?>)</a>
    <a href="?view=items&status=available" class="btn btn-sm <?= $filter_status === 'available' ? 'btn-primary' : 'btn-secondary' ?>">พร้อมขาย</a>
    <a href="?view=items&status=sold" class="btn btn-sm <?= $filter_status === 'sold' ? 'btn-primary' : 'btn-secondary' ?>">ขายแล้ว</a>
    <?php endif; ?>
</div>

<?php if ($view_mode === 'stock'): ?>
<!-- ===================== STOCK VIEW ===================== -->
<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>สินค้า</th>
                <th>หมวดหมู่</th>
                <th>ราคา</th>
                <th>พร้อมขาย</th>
                <th>ขายแล้ว</th>
                <th>รวม</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stock_groups as $g): ?>
            <tr>
                <td style="display:flex;align-items:center;gap:12px;">
                    <?php if (!empty($g['image'])): ?>
                        <img src="/uploads/products/<?= e($g['image']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                    <?php elseif (!empty($g['category_image'])): ?>
                        <img src="/uploads/categories/<?= e($g['category_image']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                    <?php else: ?>
                        <span style="font-size:1.8rem;width:48px;text-align:center;"><?= $g['category_icon'] ?></span>
                    <?php endif; ?>
                    <div>
                        <div style="font-weight:600;"><?= e($g['name']) ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);"><?= e(mb_strimwidth($g['description'] ?? '', 0, 40, '...')) ?></div>
                    </div>
                </td>
                <td><?= $g['category_icon'] ?> <?= e($g['category_name']) ?></td>
                <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($g['price']) ?></td>
                <td>
                    <?php if ($g['available_count'] > 0): ?>
                    <span class="badge badge-success"><?= $g['available_count'] ?></span>
                    <?php else: ?>
                    <span class="badge badge-danger">0</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-info"><?= $g['sold_count'] ?></span></td>
                <td><?= $g['total_count'] ?></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <button class="btn btn-primary btn-sm" onclick='addStock(<?= json_encode($g) ?>)' title="เพิ่มสต็อก">➕ สต็อก</button>
                        <button class="btn btn-secondary btn-sm" onclick='editProduct(<?= json_encode($g) ?>, true)' title="แก้ไขกลุ่ม">✏️ แก้ไข</button>
                        <a href="?view=items&search=<?= urlencode($g['name']) ?>" class="btn btn-sm btn-secondary" style="background:var(--bg-tertiary);" title="ดูรายการทั้งหมด">👁️ ดู</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('ลบสินค้าที่ยังไม่ได้ขายทั้งหมดในกลุ่มนี้?')">
                            <input type="hidden" name="action" value="delete_group">
                            <input type="hidden" name="ref_id" value="<?= $g['first_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php else: ?>
<!-- ===================== ITEMS VIEW ===================== -->
<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>สินค้า</th>
                <th>หมวดหมู่</th>
                <th>ราคา</th>
                <th>Game ID</th>
                <th>สถานะ</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td style="display:flex;align-items:center;gap:12px;">
                    <?php if (!empty($p['image'])): ?>
                        <img src="/uploads/products/<?= e($p['image']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                    <?php elseif (!empty($p['category_image'])): ?>
                        <img src="/uploads/categories/<?= e($p['category_image']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                    <?php else: ?>
                        <span style="font-size:1.4rem;width:40px;text-align:center;"><?= $p['category_icon'] ?></span>
                    <?php endif; ?>
                    <div>
                        <div style="font-weight:600;"><?= e($p['name']) ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);"><?= e(mb_strimwidth($p['description'] ?? '', 0, 40, '...')) ?></div>
                    </div>
                </td>
                <td><?= $p['category_icon'] ?> <?= e($p['category_name']) ?></td>
                <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($p['price']) ?></td>
                <td><code style="font-size:0.8rem;"><?= e($p['game_id_value']) ?></code></td>
                <td>
                    <?php if ($p['is_sold']): ?>
                    <span class="badge badge-danger">ขายแล้ว</span>
                    <?php else: ?>
                    <span class="badge badge-success">พร้อมขาย</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <?php if (!$p['is_sold']): ?>
                        <button class="btn btn-secondary btn-sm" onclick='editProduct(<?= json_encode($p) ?>)'>✏️</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('ลบสินค้านี้?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Add Single Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <h2>➕ เพิ่มสินค้า</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>หมวดหมู่</label>
                <select name="category_id" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= $cat['icon'] ?> <?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>ชื่อสินค้า</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>คำอธิบาย</label>
                <textarea name="description" class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label>ราคา (บาท)</label>
                <input type="number" name="price" class="form-control" step="0.01" min="1" required>
            </div>
            <div class="form-group">
                <label>Game ID Value (ข้อมูลที่จะได้รับหลังซื้อ)</label>
                <input type="text" name="game_id_value" class="form-control" placeholder="เช่น RBLX-1234-5678 (เว้นว่างไว้สุ่ม)">
            </div>
            <div class="form-group">
                <label>จำนวนในสต็อกที่ต้องการเพิ่ม</label>
                <input type="number" name="quantity" class="form-control" value="1" min="1" required>
            </div>
            <div class="form-group">
                <label>🖼️ รูปสินค้า (ถ้ามี)</label>
                <input type="file" name="product_image" class="form-control" accept="image/*">
                <small style="color:var(--text-muted);">ถ้าไม่ใส่ จะแสดงรูปตามหมวดหมู่</small>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">บันทึก</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Add Modal -->
<div class="modal-overlay" id="bulkModal">
    <div class="modal">
        <h2>📦 เพิ่มสินค้าแบบกลุ่ม</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_bulk">
            <div class="form-group">
                <label>หมวดหมู่</label>
                <select name="category_id" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= $cat['icon'] ?> <?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>ชื่อสินค้า (ใช้ร่วมกัน)</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>คำอธิบาย</label>
                <textarea name="description" class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label>ราคา (บาท) ต่อชิ้น</label>
                <input type="number" name="price" class="form-control" step="0.01" min="1" required>
            </div>
            <div class="form-group">
                <label>Game IDs (1 บรรทัดต่อ 1 ID)</label>
                <textarea name="game_ids" class="form-control" rows="8" placeholder="RBLX-0001&#10;RBLX-0002&#10;RBLX-0003" required></textarea>
            </div>
            <div class="form-group">
                <label>🖼️ รูปสินค้า (ใช้ร่วมกัน)</label>
                <input type="file" name="product_image" class="form-control" accept="image/*">
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">เพิ่มทั้งหมด</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('bulkModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <h2>✏️ แก้ไขสินค้า</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" id="ep_action" value="edit">
            <input type="hidden" name="id" id="ep_id">
            <input type="hidden" name="ref_id" id="ep_ref_id">
            <div id="ep_group_alert" class="alert alert-info" style="display:none;font-size:0.8rem;padding:8px;margin-bottom:12px;">
                💡 การแก้ไขนี้จะมีผลกับสินค้าทั้งหมดในกลุ่มที่ "ชื่อ" และ "ราคา" ตรงกัน
            </div>
            <div class="form-group">
                <label>หมวดหมู่</label>
                <select name="category_id" id="ep_category" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= $cat['icon'] ?> <?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>ชื่อสินค้า</label>
                <input type="text" name="name" id="ep_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>คำอธิบาย</label>
                <textarea name="description" id="ep_description" class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label>ราคา (บาท)</label>
                <input type="number" name="price" id="ep_price" class="form-control" step="0.01" min="1" required>
            </div>
            <div class="form-group">
                <label>Game ID Value</label>
                <input type="text" name="game_id_value" id="ep_game_id" class="form-control" required>
            </div>
            <div class="form-group">
                <label>🖼️ เปลี่ยนรูปสินค้า</label>
                <input type="file" name="product_image" class="form-control" accept="image/*">
                <div id="ep_current_image" style="margin-top:8px;"></div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">อัปเดต</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('editModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Stock Modal -->
<div class="modal-overlay" id="stockModal">
    <div class="modal">
        <h2>➕ เพิ่มสต็อก</h2>
        <p style="color:var(--text-muted);margin-bottom:16px;">สินค้า: <strong id="stock_product_name"></strong></p>
        <form method="POST">
            <input type="hidden" name="action" value="add_stock">
            <input type="hidden" name="ref_id" id="stock_ref_id">
            
            <div class="form-group">
                <label>รูปแบบการเพิ่ม</label>
                <select name="stock_mode" class="form-control" onchange="toggleStockMode(this.value)">
                    <option value="list">📝 ระบุ ID ทีละรายการ (List)</option>
                    <option value="qty">🔢 เพิ่มตามจำนวน (Quantity)</option>
                </select>
            </div>

            <div id="stock_mode_list">
                <div class="form-group">
                    <label>Game IDs ใหม่ (1 บรรทัดต่อ 1 ID)</label>
                    <textarea name="game_ids" class="form-control" rows="8" placeholder="NEW-ID-0001&#10;NEW-ID-0002&#10;NEW-ID-0003"></textarea>
                </div>
            </div>

            <div id="stock_mode_qty" style="display:none;">
                <div class="form-group">
                    <label>จำนวนชิ้นที่ต้องการเพิ่ม</label>
                    <input type="number" name="quantity" class="form-control" value="1" min="1">
                    <small style="color:var(--text-muted);">หากสินค้าต้นแบบไม่มีรหัส ระบบจะสุ่มรหัสให้ใหม่ครับ</small>
                </div>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">เพิ่มสต็อก</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('stockModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>


<script>
function toggleStockMode(mode) {
    document.getElementById('stock_mode_list').style.display = mode === 'list' ? 'block' : 'none';
    document.getElementById('stock_mode_qty').style.display = mode === 'qty' ? 'block' : 'none';
}

function editProduct(p, isGroup = false) {
    if (isGroup) {
        document.getElementById('ep_action').value = 'edit_group';
        document.getElementById('ep_ref_id').value = p.first_id;
        document.getElementById('ep_group_alert').style.display = 'block';
        document.getElementById('ep_id').value = ''; 
        // Populate from group g
        document.getElementById('ep_category').value = p.category_id;
        document.getElementById('ep_name').value = p.name;
        document.getElementById('ep_description').value = p.description || '';
        document.getElementById('ep_price').value = p.price;
        document.getElementById('ep_game_id').parentElement.style.display = 'none'; // Hide Game ID value for group edit
    } else {
        document.getElementById('ep_action').value = 'edit';
        document.getElementById('ep_id').value = p.id;
        document.getElementById('ep_ref_id').value = '';
        document.getElementById('ep_group_alert').style.display = 'none';
        document.getElementById('ep_category').value = p.category_id;
        document.getElementById('ep_name').value = p.name;
        document.getElementById('ep_description').value = p.description || '';
        document.getElementById('ep_price').value = p.price;
        document.getElementById('ep_game_id').parentElement.style.display = 'block';
        document.getElementById('ep_game_id').value = p.game_id_value;
    }
    
    var imgDiv = document.getElementById('ep_current_image');
    if (p.image) {
        imgDiv.innerHTML = '<img src="/uploads/products/' + p.image + '" style="width:60px;height:60px;object-fit:cover;border-radius:8px;">';
    } else {
        imgDiv.innerHTML = '<span style="color:var(--text-muted);font-size:0.8rem;">ไม่มีรูปเจาะจง (ใช้รูปหมวดหมู่)</span>';
    }

    document.getElementById('editModal').classList.add('active');
}

function addStock(g) {
    document.getElementById('stock_ref_id').value = g.first_id;
    document.getElementById('stock_product_name').textContent = g.name;
    document.getElementById('stockModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
