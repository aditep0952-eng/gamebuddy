<?php
$page_title = 'จัดการหมวดหมู่ — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '🎮');
        $image_filename = '';

        if (empty($name) || empty($slug)) {
            $error = 'กรุณากรอกชื่อและ slug';
        } else {
            // Handle image upload
            if (!empty($_FILES['category_image']['name']) && $_FILES['category_image']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $ext = strtolower(pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed)) {
                    $image_filename = 'cat_' . $slug . '_' . time() . '.' . $ext;
                    $target = __DIR__ . '/../uploads/categories/' . $image_filename;
                    if (!move_uploaded_file($_FILES['category_image']['tmp_name'], $target)) {
                        $image_filename = '';
                    }
                }
            }

            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, icon, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $description, $icon, $image_filename]);
            $success = 'เพิ่มหมวดหมู่ "' . $name . '" สำเร็จ';
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '🎮');

        // Handle image upload
        $image_filename = null; // null = don't change
        if (!empty($_FILES['category_image']['name']) && $_FILES['category_image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $image_filename = 'cat_' . $slug . '_' . time() . '.' . $ext;
                $target = __DIR__ . '/../uploads/categories/' . $image_filename;

                // Delete old image
                $old = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
                $old->execute([$id]);
                $old_img = $old->fetchColumn();
                if ($old_img && file_exists(__DIR__ . '/../uploads/categories/' . $old_img)) {
                    @unlink(__DIR__ . '/../uploads/categories/' . $old_img);
                }

                if (!move_uploaded_file($_FILES['category_image']['tmp_name'], $target)) {
                    $image_filename = null;
                }
            }
        }

        if ($image_filename !== null) {
            $stmt = $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, icon=?, image=? WHERE id=?");
            $stmt->execute([$name, $slug, $description, $icon, $image_filename, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, icon=? WHERE id=?");
            $stmt->execute([$name, $slug, $description, $icon, $id]);
        }
        $success = 'อัปเดตหมวดหมู่สำเร็จ';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'ไม่สามารถลบได้ มีสินค้าในหมวดหมู่นี้';
        } else {
            // Delete image
            $old = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
            $old->execute([$id]);
            $old_img = $old->fetchColumn();
            if ($old_img && file_exists(__DIR__ . '/../uploads/categories/' . $old_img)) {
                @unlink(__DIR__ . '/../uploads/categories/' . $old_img);
            }
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'ลบหมวดหมู่สำเร็จ';
        }
    } elseif ($action === 'remove_image') {
        $id = intval($_POST['id']);
        $old = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
        $old->execute([$id]);
        $old_img = $old->fetchColumn();
        if ($old_img && file_exists(__DIR__ . '/../uploads/categories/' . $old_img)) {
            @unlink(__DIR__ . '/../uploads/categories/' . $old_img);
        }
        $pdo->prepare("UPDATE categories SET image = '' WHERE id = ?")->execute([$id]);
        $success = 'ลบรูปหมวดหมู่สำเร็จ';
    }

    if ($success) flash('success', $success);
    if ($error) flash('error', $error);
    redirect('/admin/categories.php');
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id 
    GROUP BY c.id 
    ORDER BY c.id
")->fetchAll();
?>

<div class="admin-header">
    <h1>📂 จัดการหมวดหมู่</h1>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('active')">➕ เพิ่มหมวดหมู่</button>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>รูป/ไอคอน</th>
                <th>ชื่อ</th>
                <th>Slug</th>
                <th>คำอธิบาย</th>
                <th>สินค้า</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= $cat['id'] ?></td>
                <td style="text-align:center;">
                    <?php if (!empty($cat['image'])): ?>
                        <img src="/uploads/categories/<?= e($cat['image']) ?>" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                    <?php else: ?>
                        <span style="font-size:1.8rem;"><?= $cat['icon'] ?></span>
                    <?php endif; ?>
                </td>
                <td style="font-weight:600;"><?= e($cat['name']) ?></td>
                <td><code><?= e($cat['slug']) ?></code></td>
                <td><?= e(mb_strimwidth($cat['description'] ?? '', 0, 40, '...')) ?></td>
                <td><span class="badge badge-info"><?= $cat['product_count'] ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button class="btn btn-secondary btn-sm" onclick="editCategory(<?= htmlspecialchars(json_encode($cat)) ?>)">✏️</button>
                        <?php if (!empty($cat['image'])): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('ลบรูปหมวดหมู่นี้?')">
                            <input type="hidden" name="action" value="remove_image">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" class="btn btn-warning btn-sm">🖼️</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('ลบหมวดหมู่นี้?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <h2>➕ เพิ่มหมวดหมู่</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>ไอคอน (Emoji)</label>
                <input type="text" name="icon" class="form-control" value="🎮" required>
            </div>
            <div class="form-group">
                <label>ชื่อหมวดหมู่</label>
                <input type="text" name="name" class="form-control" placeholder="เช่น Roblox" required>
            </div>
            <div class="form-group">
                <label>Slug (URL)</label>
                <input type="text" name="slug" class="form-control" placeholder="เช่น roblox" required>
            </div>
            <div class="form-group">
                <label>คำอธิบาย</label>
                <textarea name="description" class="form-control" placeholder="คำอธิบายหมวดหมู่"></textarea>
            </div>
            <div class="form-group">
                <label>🖼️ รูปหมวดหมู่ (ทดแทน Emoji)</label>
                <input type="file" name="category_image" class="form-control" accept="image/*">
                <small style="color:var(--text-muted);">ถ้าอัปโหลดรูป จะใช้รูปแทน emoji icon</small>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">บันทึก</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <h2>✏️ แก้ไขหมวดหมู่</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>ไอคอน (Emoji)</label>
                <input type="text" name="icon" id="edit_icon" class="form-control" required>
            </div>
            <div class="form-group">
                <label>ชื่อหมวดหมู่</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Slug (URL)</label>
                <input type="text" name="slug" id="edit_slug" class="form-control" required>
            </div>
            <div class="form-group">
                <label>คำอธิบาย</label>
                <textarea name="description" id="edit_description" class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label>🖼️ เปลี่ยนรูปหมวดหมู่</label>
                <input type="file" name="category_image" class="form-control" accept="image/*">
                <small style="color:var(--text-muted);">เว้นว่างถ้าไม่ต้องการเปลี่ยน</small>
                <div id="edit_current_image" style="margin-top:8px;"></div>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">อัปเดต</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('editModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function editCategory(cat) {
    document.getElementById('edit_id').value = cat.id;
    document.getElementById('edit_icon').value = cat.icon;
    document.getElementById('edit_name').value = cat.name;
    document.getElementById('edit_slug').value = cat.slug;
    document.getElementById('edit_description').value = cat.description || '';
    
    var imgDiv = document.getElementById('edit_current_image');
    if (cat.image) {
        imgDiv.innerHTML = '<img src="/uploads/categories/' + cat.image + '" style="width:60px;height:60px;object-fit:cover;border-radius:8px;">';
    } else {
        imgDiv.innerHTML = '<span style="color:var(--text-muted);">ไม่มีรูป (ใช้ emoji: ' + cat.icon + ')</span>';
    }
    
    document.getElementById('editModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
