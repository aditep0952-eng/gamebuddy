<?php
$page_title = 'จัดการคู่มือการใช้งาน — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $icon = trim($_POST['icon'] ?? '📖');
        $priority = intval($_POST['priority'] ?? 0);

        if (empty($title)) {
            $error = 'กรุณากรอกหัวข้อ';
        } else {
            $stmt = $pdo->prepare("INSERT INTO guides (title, content, icon, priority) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content, $icon, $priority]);
            $success = 'เพิ่มหัวข้อคู่มือสำเร็จ';
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $title = trim($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $icon = trim($_POST['icon'] ?? '📖');
        $priority = intval($_POST['priority'] ?? 0);

        $stmt = $pdo->prepare("UPDATE guides SET title=?, content=?, icon=?, priority=? WHERE id=?");
        $stmt->execute([$title, $content, $icon, $priority, $id]);
        $success = 'อัปเดตหัวข้อคู่มือสำเร็จ';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $pdo->prepare("DELETE FROM guides WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'ลบหัวข้อคู่มือสำเร็จ';
    }
}

$guides = $pdo->query("SELECT * FROM guides ORDER BY priority ASC, id DESC")->fetchAll();
?>

<div class="admin-header">
    <h1>📖 จัดการคู่มือการใช้งาน</h1>
    <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').classList.add('active')">➕ เพิ่มหัวข้อใหม่</button>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th width="80">ลำดับ</th>
                <th width="80">ไอคอน</th>
                <th>หัวข้อ</th>
                <th>เนื้อหา</th>
                <th width="150">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($guides as $g): ?>
            <tr>
                <td><span class="badge badge-info"><?= $g['priority'] ?></span></td>
                <td style="font-size:1.5rem; text-align:center;"><?= $g['icon'] ?></td>
                <td style="font-weight:600;"><?= e($g['title']) ?></td>
                <td><small style="color:var(--text-muted);"><?= e(mb_strimwidth(strip_tags($g['content']), 0, 100, '...')) ?></small></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <button class="btn btn-secondary btn-sm" onclick='editGuide(<?= json_encode($g) ?>)'>✏️</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('ลบหัวข้อคู่มือนี้?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $g['id'] ?>">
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
        <h2>➕ เพิ่มหัวข้อคู่มือ</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>ไอคอน (Emoji)</label>
                <input type="text" name="icon" class="form-control" value="📖" required>
            </div>
            <div class="form-group">
                <label>หัวข้อ</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>เนื้อหา (HTML ได้)</label>
                <textarea name="content" class="form-control" rows="8"></textarea>
            </div>
            <div class="form-group">
                <label>ลำดับความสำคัญ (น้อยไปมาก)</label>
                <input type="number" name="priority" class="form-control" value="0">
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
        <h2>✏️ แก้ไขหัวข้อคู่มือ</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="eg_id">
            <div class="form-group">
                <label>ไอคอน (Emoji)</label>
                <input type="text" name="icon" id="eg_icon" class="form-control" required>
            </div>
            <div class="form-group">
                <label>หัวข้อ</label>
                <input type="text" name="title" id="eg_title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>เนื้อหา (HTML ได้)</label>
                <textarea name="content" id="eg_content" class="form-control" rows="8"></textarea>
            </div>
            <div class="form-group">
                <label>ลำดับความสำคัญ</label>
                <input type="number" name="priority" id="eg_priority" class="form-control">
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">อัปเดต</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('editModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function editGuide(g) {
    document.getElementById('eg_id').value = g.id;
    document.getElementById('eg_icon').value = g.icon;
    document.getElementById('eg_title').value = g.title;
    document.getElementById('eg_content').value = g.content;
    document.getElementById('eg_priority').value = g.priority;
    document.getElementById('editModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
