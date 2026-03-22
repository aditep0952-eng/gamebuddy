<?php
$page_title = 'จัดการเติมเงิน — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $topup_id = intval($_POST['topup_id'] ?? 0);
    $admin_note = trim($_POST['admin_note'] ?? '');

    if ($topup_id) {
        // Get topup request
        $stmt = $pdo->prepare("SELECT * FROM topup_requests WHERE id = ? AND status = 'pending'");
        $stmt->execute([$topup_id]);
        $topup = $stmt->fetch();

        if ($topup) {
            if ($action === 'approve') {
                try {
                    $pdo->beginTransaction();
                    
                    // Update topup status
                    $stmt = $pdo->prepare("UPDATE topup_requests SET status = 'approved', admin_note = ?, approved_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$admin_note, $topup_id]);
                    
                    // Add balance to user
                    $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $stmt->execute([$topup['amount'], $topup['user_id']]);
                    
                    $pdo->commit();
                    $success = 'อนุมัติเติมเงิน ' . formatMoney($topup['amount']) . ' สำเร็จ';
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    $error = 'เกิดข้อผิดพลาด: ' . $ex->getMessage();
                }
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE topup_requests SET status = 'rejected', admin_note = ? WHERE id = ?");
                $stmt->execute([$admin_note, $topup_id]);
                $success = 'ปฏิเสธคำขอเติมเงินสำเร็จ';
            }
        } else {
            $error = 'ไม่พบคำขอหรือดำเนินการไปแล้ว';
        }
    }
}

// Filter
$filter = $_GET['status'] ?? 'pending';
$sql = "SELECT t.*, u.username FROM topup_requests t JOIN users u ON u.id = t.user_id";
if ($filter === 'pending') $sql .= " WHERE t.status = 'pending'";
elseif ($filter === 'approved') $sql .= " WHERE t.status = 'approved'";
elseif ($filter === 'rejected') $sql .= " WHERE t.status = 'rejected'";
$sql .= " ORDER BY t.created_at DESC";
$topups = $pdo->query($sql)->fetchAll();

$pending_count = $pdo->query("SELECT COUNT(*) FROM topup_requests WHERE status = 'pending'")->fetchColumn();
$auto_approve = getSetting($pdo, 'auto_approve_topup', '1');
?>

<div class="admin-header">
    <h1>💰 จัดการเติมเงิน</h1>
    <div style="display:flex;align-items:center;gap:12px;">
        <?php if ($auto_approve === '1'): ?>
        <span class="badge badge-success" style="font-size:0.85rem;padding:6px 12px;">⚡ อนุมัติอัตโนมัติ: เปิด</span>
        <?php else: ?>
        <span class="badge badge-warning" style="font-size:0.85rem;padding:6px 12px;">🔒 อนุมัติอัตโนมัติ: ปิด</span>
        <?php endif; ?>
        <?php if ($pending_count > 0): ?>
        <span class="badge badge-warning" style="font-size:0.9rem;padding:8px 16px;">⏳ <?= $pending_count ?> รายการรออนุมัติ</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<!-- Filters -->
<div style="display:flex;gap:12px;margin-bottom:20px;">
    <a href="?status=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-warning' : 'btn-secondary' ?>">⏳ รออนุมัติ</a>
    <a href="?status=approved" class="btn btn-sm <?= $filter === 'approved' ? 'btn-success' : 'btn-secondary' ?>">✅ อนุมัติแล้ว</a>
    <a href="?status=rejected" class="btn btn-sm <?= $filter === 'rejected' ? 'btn-danger' : 'btn-secondary' ?>">❌ ปฏิเสธ</a>
    <a href="?status=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">ทั้งหมด</a>
</div>

<?php if (empty($topups)): ?>
<div class="card"><div class="card-body text-center" style="padding:40px;color:var(--text-muted);">📭 ไม่มีรายการ</div></div>
<?php else: ?>
<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ผู้ใช้</th>
                <th>จำนวน</th>
                <th>วิธี</th>
                <th>สลีป</th>
                <th>วันที่</th>
                <th>สถานะ</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topups as $t): ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td style="font-weight:600;"><?= e($t['username']) ?></td>
                <td style="font-weight:700;color:var(--accent-gold);font-size:1.05rem;"><?= formatMoney($t['amount']) ?></td>
                <td><?= $t['payment_method'] === 'promptpay' ? '📱 PromptPay' : '🏦 โอนธนาคาร' ?></td>
                <td>
                    <?php if (!empty($t['slip_image'])): ?>
                    <a href="<?= e($t['slip_image']) ?>" target="_blank" class="btn btn-secondary btn-sm" style="font-size:0.75rem;" onclick="event.preventDefault();showSlip('<?= e($t['slip_image']) ?>', '<?= e($t['username']) ?>', '<?= formatMoney($t['amount']) ?>')">
                        🖼️ ดูสลีป
                    </a>
                    <?php else: ?>
                    <code style="font-size:0.8rem;"><?= e($t['slip_reference'] ?? '-') ?></code>
                    <?php endif; ?>
                </td>
                <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                <td>
                    <?php if ($t['status'] === 'approved'): ?>
                    <span class="badge badge-success">✅ อนุมัติ</span>
                    <?php elseif ($t['status'] === 'rejected'): ?>
                    <span class="badge badge-danger">❌ ปฏิเสธ</span>
                    <?php else: ?>
                    <span class="badge badge-warning">⏳ รอ</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($t['status'] === 'pending'): ?>
                    <div style="display:flex;gap:6px;">
                        <form method="POST" onsubmit="return confirm('อนุมัติเติมเงิน <?= formatMoney($t['amount']) ?> ให้ <?= e($t['username']) ?>?')">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="topup_id" value="<?= $t['id'] ?>">
                            <input type="hidden" name="admin_note" value="">
                            <button type="submit" class="btn btn-success btn-sm">✅</button>
                        </form>
                        <form method="POST" onsubmit="return confirm('ปฏิเสธคำขอนี้?')">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="topup_id" value="<?= $t['id'] ?>">
                            <input type="hidden" name="admin_note" value="">
                            <button type="submit" class="btn btn-danger btn-sm">❌</button>
                        </form>
                    </div>
                    <?php else: ?>
                    <span style="font-size:0.8rem;color:var(--text-muted);"><?= e($t['admin_note'] ?? '-') ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Slip Preview Modal -->
<div class="modal-overlay" id="slipModal" onclick="if(event.target===this)this.classList.remove('active')">
    <div class="modal" style="max-width:500px;">
        <h2>🖼️ สลีปการโอนเงิน</h2>
        <p style="color:var(--text-muted);margin-bottom:12px;">
            <span id="slip_user"></span> — <span id="slip_amount" style="color:var(--accent-gold);font-weight:700;"></span>
        </p>
        <div style="text-align:center;">
            <img id="slip_img" src="" alt="สลีป" style="max-width:100%;max-height:500px;border-radius:var(--radius-md);border:1px solid var(--border-color);">
        </div>
        <div style="margin-top:16px;text-align:center;">
            <a id="slip_link" href="" target="_blank" class="btn btn-secondary btn-sm">📥 เปิดรูปเต็ม</a>
            <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('slipModal').classList.remove('active')">ปิด</button>
        </div>
    </div>
</div>

<script>
function showSlip(imgUrl, username, amount) {
    document.getElementById('slip_img').src = imgUrl;
    document.getElementById('slip_link').href = imgUrl;
    document.getElementById('slip_user').textContent = username;
    document.getElementById('slip_amount').textContent = amount;
    document.getElementById('slipModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
