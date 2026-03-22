<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'เติมเงิน — GameShop';

if (!isLoggedIn()) {
    flash('error', 'กรุณาเข้าสู่ระบบก่อนเติมเงิน');
    redirect('/login.php');
}

$error = flash('error');
$success = flash('success');
$balance = getUserBalance($pdo, $_SESSION['user_id']);

// ดึงข้อมูลบัญชีธนาคารจาก settings
$bank_name = getSetting($pdo, 'bank_name', 'ธนาคารกสิกรไทย');
$bank_account = getSetting($pdo, 'bank_account', '123-456-7890');
$bank_account_name = getSetting($pdo, 'bank_account_name', 'GameShop');
$promptpay_number = getSetting($pdo, 'promptpay_number', '098-765-4321');
$auto_approve = getSetting($pdo, 'auto_approve_topup', '1');

// Handle top-up request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $method = $_POST['payment_method'] ?? 'bank_transfer';

    if ($amount < 10) {
        $error = 'จำนวนเงินขั้นต่ำ 10 บาท';
    } else {
        $slip_image_path = null;

        // จัดการอัพโหลดสลีป
        if (isset($_FILES['slip_image']) && $_FILES['slip_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $file_type = $_FILES['slip_image']['type'];
            $file_size = $_FILES['slip_image']['size'];

            if (!in_array($file_type, $allowed_types)) {
                $error = 'รองรับไฟล์รูปภาพ JPG, PNG, WEBP, GIF เท่านั้น';
            } elseif ($file_size > 5 * 1024 * 1024) {
                $error = 'ขนาดไฟล์สูงสุด 5MB';
            } else {
                $ext = pathinfo($_FILES['slip_image']['name'], PATHINFO_EXTENSION);
                $filename = 'slip_' . $_SESSION['user_id'] . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                $upload_dir = __DIR__ . '/uploads/slips/';

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $target_path = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['slip_image']['tmp_name'], $target_path)) {
                    $slip_image_path = '/uploads/slips/' . $filename;
                } else {
                    $error = 'ไม่สามารถอัพโหลดไฟล์ได้ กรุณาลองใหม่';
                }
            }
        }

        if (!$error) {
            if (!$slip_image_path) {
                $error = 'กรุณาอัพโหลดสลีปการโอนเงิน';
            } else {
                try {
                    $pdo->beginTransaction();

                    // กำหนดสถานะ — ถ้าเปิด auto ให้อนุมัติทันที
                    $status = ($auto_approve === '1') ? 'approved' : 'pending';
                    $approved_at = ($status === 'approved') ? date('Y-m-d H:i:s') : null;

                    // บันทึก topup request
                    $stmt = $pdo->prepare("INSERT INTO topup_requests (user_id, amount, payment_method, slip_reference, slip_image, status, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $amount, $method, 'อัพโหลดสลีป', $slip_image_path, $status, $approved_at]);

                    // ถ้า auto approve ให้เพิ่มเงินทันที
                    if ($status === 'approved') {
                        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                        $stmt->execute([$amount, $_SESSION['user_id']]);
                    }

                    $pdo->commit();

                    // Discord Notification
                    $webhook_url = getSetting($pdo, 'webhook_topup');
                    if (!empty($webhook_url)) {
                        $embed = [
                            "title" => "💰 มีรายการเติมเงินใหม่!",
                            "color" => ($status === 'approved') ? 3066993 : 15158332, // Green for approved, Orange for pending
                            "fields" => [
                                ["name" => "👤 ผู้ใช้งาน", "value" => $_SESSION['username'], "inline" => true],
                                ["name" => "💵 จำนวนเงิน", "value" => formatMoney($amount), "inline" => true],
                                ["name" => "💳 วิธีชำระ", "value" => ($method === 'promptpay' ? 'PromptPay' : 'โอนธนาคาร'), "inline" => true],
                                ["name" => "📜 สถานะ", "value" => ($status === 'approved' ? '✅ อนุมัติทันที' : '⏳ รอตรวจสอบ'), "inline" => false]
                            ],
                            "timestamp" => date("c")
                        ];
                        sendDiscordWebhook($webhook_url, $embed);
                    }

                    if ($status === 'approved') {
                        $success = '✅ เติมเงิน ' . formatMoney($amount) . ' สำเร็จ! เงินเข้าบัญชีเรียบร้อย';
                    } else {
                        $success = 'ส่งคำขอเติมเงิน ' . formatMoney($amount) . ' สำเร็จ! กรุณารอแอดมินอนุมัติ';
                    }

                    $balance = getUserBalance($pdo, $_SESSION['user_id']);
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    $error = 'เกิดข้อผิดพลาด: ' . $ex->getMessage();
                }
            }
        }
    }
}

// Fetch top-up history
$stmt = $pdo->prepare("SELECT * FROM topup_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$_SESSION['user_id']]);
$topup_history = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header animate-in">
        <div class="breadcrumb">
            <a href="/">🏠 หน้าแรก</a>
            <span>›</span>
            <span class="current">เติมเงิน</span>
        </div>
        <h1>💰 เติมเงิน</h1>
    </div>

    <!-- Wallet Card -->
    <div class="wallet-card animate-in">
        <h3>💳 ยอดเงินคงเหลือ</h3>
        <div class="wallet-balance"><?= formatMoney($balance) ?></div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error animate-in">⚠️ <?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success animate-in">✅ <?= e($success) ?></div>
    <?php endif; ?>

    <div class="grid grid-2">
        <!-- Top-up Form -->
        <div class="card animate-in stagger-1">
            <div class="card-body" style="padding:30px;">
                <h3 style="margin-bottom:20px;">📝 แจ้งเติมเงิน</h3>

                <div class="alert alert-info" style="margin-bottom:20px;">
                    ℹ️ โอนเงินมาที่บัญชีด้านล่าง แล้วอัพโหลดสลีป เงินจะเข้าอัตโนมัติ!
                </div>

                <div style="background:rgba(124,58,237,0.1);border-radius:var(--radius-md);padding:20px;margin-bottom:20px;">
                    <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:8px;">🏦 <?= e($bank_name) ?></p>
                    <p style="font-size:1.2rem;font-weight:700;color:var(--text-primary);"><?= e($bank_account) ?></p>
                    <p style="font-size:0.85rem;color:var(--text-muted);margin-top:4px;">ชื่อบัญชี: <?= e($bank_account_name) ?></p>
                    <hr style="border-color:var(--border-color);margin:12px 0;">
                    <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:8px;">📱 PromptPay</p>
                    <p style="font-size:1.2rem;font-weight:700;color:var(--text-primary);"><?= e($promptpay_number) ?></p>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>จำนวนเงิน (บาท)</label>
                        <input type="number" name="amount" class="form-control" placeholder="เช่น 100" min="10" step="1" required>
                        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelector('[name=amount]').value=50">50฿</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelector('[name=amount]').value=100">100฿</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelector('[name=amount]').value=200">200฿</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelector('[name=amount]').value=500">500฿</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelector('[name=amount]').value=1000">1,000฿</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>วิธีชำระเงิน</label>
                        <select name="payment_method" class="form-control">
                            <option value="bank_transfer">โอนธนาคาร</option>
                            <option value="promptpay">PromptPay</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>📸 อัพโหลดสลีปการโอนเงิน <span style="color:#fca5a5;">*</span></label>
                        <div class="slip-upload-area" id="slipUploadArea" onclick="document.getElementById('slipInput').click()">
                            <div id="slipPreview" style="display:none;"><img id="slipPreviewImg" src="" alt="preview" style="max-width:100%;max-height:200px;border-radius:8px;"></div>
                            <div id="slipPlaceholder">
                                <div style="font-size:3rem;margin-bottom:8px;">📤</div>
                                <p style="color:var(--text-muted);">คลิกเพื่ออัพโหลดสลีป</p>
                                <p style="color:var(--text-muted);font-size:0.8rem;">รองรับ JPG, PNG, WEBP (สูงสุด 5MB)</p>
                            </div>
                        </div>
                        <input type="file" name="slip_image" id="slipInput" accept="image/*" style="display:none;" required onchange="previewSlip(this)">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">📤 อัพโหลดสลีปและเติมเงิน</button>
                </form>
            </div>
        </div>

        <!-- Top-up History -->
        <div class="animate-in stagger-2">
            <h3 style="margin-bottom:16px;">📋 ประวัติการเติมเงิน</h3>
            <?php if (empty($topup_history)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding:40px;">
                    <div style="font-size:3rem;margin-bottom:10px;">📭</div>
                    <p style="color:var(--text-muted);">ยังไม่มีรายการเติมเงิน</p>
                </div>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>วันที่</th>
                            <th>จำนวน</th>
                            <th>วิธี</th>
                            <th>สลีป</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topup_history as $topup): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($topup['created_at'])) ?></td>
                            <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($topup['amount']) ?></td>
                            <td><?= $topup['payment_method'] === 'promptpay' ? 'PromptPay' : 'โอนธนาคาร' ?></td>
                            <td>
                                <?php if (!empty($topup['slip_image'])): ?>
                                <a href="<?= e($topup['slip_image']) ?>" target="_blank" class="btn btn-secondary btn-sm" style="font-size:0.75rem;">🖼️ ดูสลีป</a>
                                <?php else: ?>
                                <span style="color:var(--text-muted);font-size:0.8rem;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($topup['status'] === 'approved'): ?>
                                <span class="badge badge-success">✅ อนุมัติ</span>
                                <?php elseif ($topup['status'] === 'rejected'): ?>
                                <span class="badge badge-danger">❌ ปฏิเสธ</span>
                                <?php else: ?>
                                <span class="badge badge-warning">⏳ รอตรวจสอบ</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.slip-upload-area {
    border: 2px dashed var(--border-color);
    border-radius: var(--radius-md);
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: rgba(124,58,237,0.03);
}
.slip-upload-area:hover {
    border-color: var(--purple-500);
    background: rgba(124,58,237,0.08);
    transform: translateY(-2px);
}
.slip-upload-area.has-file {
    border-color: #6ee7b7;
    background: rgba(110,231,183,0.05);
}
</style>

<script>
function previewSlip(input) {
    const preview = document.getElementById('slipPreview');
    const previewImg = document.getElementById('slipPreviewImg');
    const placeholder = document.getElementById('slipPlaceholder');
    const area = document.getElementById('slipUploadArea');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
            placeholder.style.display = 'none';
            area.classList.add('has-file');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
