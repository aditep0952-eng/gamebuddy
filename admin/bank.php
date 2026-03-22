<?php
$page_title = 'ตั้งค่าบัญชีธนาคาร — Admin';
require_once __DIR__ . '/includes/header.php';

$error = flash('error');
$success = flash('success');

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bank_name = trim($_POST['bank_name'] ?? '');
    $bank_account = trim($_POST['bank_account'] ?? '');
    $bank_account_name = trim($_POST['bank_account_name'] ?? '');
    $promptpay_number = trim($_POST['promptpay_number'] ?? '');
    $auto_approve = isset($_POST['auto_approve_topup']) ? '1' : '0';

    if (empty($bank_name) || empty($bank_account) || empty($bank_account_name)) {
        $error = 'กรุณากรอกข้อมูลบัญชีธนาคารให้ครบ';
    } else {
        setSetting($pdo, 'bank_name', $bank_name);
        setSetting($pdo, 'bank_account', $bank_account);
        setSetting($pdo, 'bank_account_name', $bank_account_name);
        setSetting($pdo, 'promptpay_number', $promptpay_number);
        setSetting($pdo, 'auto_approve_topup', $auto_approve);
        $success = 'บันทึกข้อมูลบัญชีธนาคารสำเร็จ!';
    }
}

// Load current settings
$bank_name = getSetting($pdo, 'bank_name', 'ธนาคารกสิกรไทย');
$bank_account = getSetting($pdo, 'bank_account', '123-456-7890');
$bank_account_name = getSetting($pdo, 'bank_account_name', 'GameShop');
$promptpay_number = getSetting($pdo, 'promptpay_number', '098-765-4321');
$auto_approve = getSetting($pdo, 'auto_approve_topup', '1');

// Stats
$total_topups = $pdo->query("SELECT COUNT(*) FROM topup_requests WHERE status = 'approved'")->fetchColumn();
$total_amount = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM topup_requests WHERE status = 'approved'")->fetchColumn();
$pending_count = $pdo->query("SELECT COUNT(*) FROM topup_requests WHERE status = 'pending'")->fetchColumn();
?>

<div class="admin-header">
    <h1>🏦 ตั้งค่าบัญชีธนาคาร</h1>
</div>

<?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

    <!-- Bank Form -->
    <div class="card animate-in stagger-1">
        <div class="card-body" style="padding:30px;">
            <h3 style="margin-bottom:20px;display:flex;align-items:center;gap:8px;">
                <span style="font-size:1.5rem;">🏦</span> ข้อมูลบัญชีธนาคาร
            </h3>
            <form method="POST">
                <div class="form-group">
                    <label>ชื่อธนาคาร</label>
                    <input type="text" name="bank_name" class="form-control" value="<?= e($bank_name) ?>" required placeholder="เช่น ธนาคารกสิกรไทย">
                </div>
                <div class="form-group">
                    <label>เลขบัญชี</label>
                    <input type="text" name="bank_account" class="form-control" value="<?= e($bank_account) ?>" required placeholder="เช่น 123-456-7890">
                </div>
                <div class="form-group">
                    <label>ชื่อบัญชี</label>
                    <input type="text" name="bank_account_name" class="form-control" value="<?= e($bank_account_name) ?>" required placeholder="เช่น นายสมชาย ...">
                </div>
                <div class="form-group">
                    <label>เลข PromptPay</label>
                    <input type="text" name="promptpay_number" class="form-control" value="<?= e($promptpay_number) ?>" placeholder="เช่น 098-765-4321">
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:12px;padding:16px;background:rgba(124,58,237,0.08);border-radius:var(--radius-md);">
                    <label style="margin:0;display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="auto_approve_topup" value="1" <?= $auto_approve === '1' ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--purple-500);">
                        <span>⚡ อนุมัติเติมเงินอัตโนมัติเมื่ออัพโหลดสลีป</span>
                    </label>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;">💾 บันทึกข้อมูลธนาคาร</button>
            </form>
        </div>
    </div>

    <!-- Preview + Stats -->
    <div class="animate-in stagger-2">
        <div class="card" style="margin-bottom:20px;">
            <div class="card-body" style="padding:30px;">
                <h3 style="margin-bottom:20px;display:flex;align-items:center;gap:8px;">
                    <span style="font-size:1.5rem;">👁️</span> ตัวอย่างที่ลูกค้าเห็น
                </h3>
                <div style="background:var(--bg-secondary);border-radius:var(--radius-md);padding:24px;border:1px solid var(--border-color);">
                    <div style="background:rgba(124,58,237,0.1);border-radius:var(--radius-md);padding:20px;">
                        <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:8px;">🏦 <span id="pv_bank"><?= e($bank_name) ?></span></p>
                        <p style="font-size:1.2rem;font-weight:700;color:var(--text-primary);" id="pv_acc"><?= e($bank_account) ?></p>
                        <p style="font-size:0.85rem;color:var(--text-muted);margin-top:4px;">ชื่อบัญชี: <span id="pv_name"><?= e($bank_account_name) ?></span></p>
                        <hr style="border-color:var(--border-color);margin:12px 0;">
                        <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:8px;">📱 PromptPay</p>
                        <p style="font-size:1.2rem;font-weight:700;color:var(--text-primary);" id="pv_pp"><?= e($promptpay_number) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body" style="padding:24px;">
                <h4 style="margin-bottom:12px;">📊 สถิติการเติมเงิน</h4>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div style="background:rgba(110,231,183,0.1);padding:16px;border-radius:var(--radius-md);text-align:center;">
                        <div style="font-size:1.5rem;font-weight:700;color:#6ee7b7;"><?= $total_topups ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);">เติมเงินสำเร็จ</div>
                    </div>
                    <div style="background:rgba(251,191,36,0.1);padding:16px;border-radius:var(--radius-md);text-align:center;">
                        <div style="font-size:1.5rem;font-weight:700;color:var(--accent-gold);"><?= formatMoney($total_amount) ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);">ยอดเติมรวม</div>
                    </div>
                </div>
                <?php if ($pending_count > 0): ?>
                <div style="margin-top:12px;background:rgba(251,191,36,0.1);padding:12px;border-radius:var(--radius-md);text-align:center;">
                    <span class="badge badge-warning">⏳ <?= $pending_count ?> รายการรออนุมัติ</span>
                    <a href="/admin/topup.php" style="display:block;margin-top:8px;font-size:0.85rem;color:var(--purple-400);">ไปจัดการ →</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelector('[name=bank_name]').addEventListener('input', e => document.getElementById('pv_bank').textContent = e.target.value);
document.querySelector('[name=bank_account]').addEventListener('input', e => document.getElementById('pv_acc').textContent = e.target.value);
document.querySelector('[name=bank_account_name]').addEventListener('input', e => document.getElementById('pv_name').textContent = e.target.value);
document.querySelector('[name=promptpay_number]').addEventListener('input', e => document.getElementById('pv_pp').textContent = e.target.value);
</script>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns: 1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
