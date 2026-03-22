<?php
$page_title = 'จัดการผู้ใช้ — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'adjust_balance') {
        $user_id = intval($_POST['user_id']);
        $amount = floatval($_POST['amount']);
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);
        flash('success', ($amount >= 0 ? 'เพิ่ม' : 'หัก') . 'ยอดเงิน ' . formatMoney(abs($amount)) . ' สำเร็จ');
    } elseif ($action === 'toggle_admin') {
        $user_id = intval($_POST['user_id']);
        if ($user_id != $_SESSION['user_id']) {
            // Check current status
            $stmt = $pdo->prepare("SELECT is_admin, username FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $target = $stmt->fetch();
            if ($target) {
                $new_status = $target['is_admin'] ? 0 : 1;
                $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?")->execute([$new_status, $user_id]);
                if ($new_status) {
                    flash('success', '✅ ให้สิทธิ์ Admin แก่ "' . $target['username'] . '" สำเร็จ');
                } else {
                    flash('success', '✅ ลบสิทธิ์ Admin ของ "' . $target['username'] . '" สำเร็จ');
                }
            }
        } else {
            flash('error', 'ไม่สามารถเปลี่ยนสิทธิ์ตัวเองได้');
        }
    }

    redirect('/admin/users.php');
}

$search = trim($_GET['search'] ?? '');
$params = [];
$sql = "
    SELECT u.*, 
           (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count,
           (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = u.id) as total_spent
    FROM users u WHERE 1=1
";

if ($search) {
    $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.id = ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = $search;
}

$sql .= " ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="admin-header">
    <h1>👥 จัดการผู้ใช้</h1>
    <div style="display:flex;gap:12px;align-items:center;">
        <form method="GET" style="display:flex;gap:4px;">
            <input type="text" name="search" class="form-control" placeholder="ค้นหาชื่อ, อีเมล, ID..." value="<?= e($search) ?>" style="width:200px;height:36px;font-size:0.85rem;padding:0 12px;">
            <button type="submit" class="btn btn-secondary btn-sm">🔍</button>
        </form>
        <span class="badge badge-info"><?= count($users) ?> คน</span>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ผู้ใช้</th>
                <th>อีเมล</th>
                <th>ยอดเงิน</th>
                <th>ออเดอร์</th>
                <th>ซื้อรวม</th>
                <th>สิทธิ์</th>
                <th>สมัครเมื่อ</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td style="font-weight:600;"><?= e($u['username']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($u['balance']) ?></td>
                <td><span class="badge badge-info"><?= $u['order_count'] ?></span></td>
                <td><?= formatMoney($u['total_spent']) ?></td>
                <td>
                    <?php if ($u['is_admin']): ?>
                    <span class="badge badge-warning" style="font-size:0.85rem;">👑 Admin</span>
                    <?php else: ?>
                    <span class="badge badge-info" style="font-size:0.85rem;">👤 User</span>
                    <?php endif; ?>
                </td>
                <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                        <button class="btn btn-secondary btn-sm" onclick="adjustBalance(<?= $u['id'] ?>, '<?= e($u['username']) ?>')" title="ปรับยอดเงิน">💰 เงิน</button>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('<?= $u['is_admin'] ? 'ลบสิทธิ์ Admin ของ ' . e($u['username']) : 'ให้สิทธิ์ Admin แก่ ' . e($u['username']) ?>?')">
                            <input type="hidden" name="action" value="toggle_admin">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <?php if ($u['is_admin']): ?>
                                <button type="submit" class="btn btn-danger btn-sm" title="ลบสิทธิ์ Admin">👤 ลบ Admin</button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-warning btn-sm" title="ให้สิทธิ์ Admin">👑 ให้ Admin</button>
                            <?php endif; ?>
                        </form>
                        <?php else: ?>
                            <span style="color:var(--text-muted);font-size:0.8rem;">(ตัวเอง)</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Adjust Balance Modal -->
<div class="modal-overlay" id="balanceModal">
    <div class="modal">
        <h2>💰 ปรับยอดเงิน</h2>
        <p style="color:var(--text-muted);margin-bottom:20px;">ผู้ใช้: <strong id="bal_username"></strong></p>
        <form method="POST">
            <input type="hidden" name="action" value="adjust_balance">
            <input type="hidden" name="user_id" id="bal_user_id">
            <div class="form-group">
                <label>จำนวนเงิน (บวก=เพิ่ม, ลบ=หัก)</label>
                <input type="number" name="amount" class="form-control" step="0.01" placeholder="เช่น 100 หรือ -50" required>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">ยืนยัน</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('balanceModal').classList.remove('active')">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function adjustBalance(userId, username) {
    document.getElementById('bal_user_id').value = userId;
    document.getElementById('bal_username').textContent = username;
    document.getElementById('balanceModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
