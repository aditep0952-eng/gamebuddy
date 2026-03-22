<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'ใช้โค้ด — GameShop';

if (!isLoggedIn()) {
    flash('error', 'กรุณาเข้าสู่ระบบก่อนใช้โค้ด');
    redirect('/login.php');
}

$error = flash('error');
$success = flash('success');
$balance = getUserBalance($pdo, $_SESSION['user_id']);
$redeemed_value = null;

// Handle code redemption
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));

    if (empty($code)) {
        $error = 'กรุณากรอกโค้ด';
    } else {
        // Find the code
        $stmt = $pdo->prepare("SELECT * FROM promo_codes WHERE code = ? AND is_active = 1");
        $stmt->execute([$code]);
        $promo = $stmt->fetch();

        if (!$promo) {
            $error = 'โค้ดไม่ถูกต้องหรือถูกปิดใช้งาน';
        } elseif ($promo['expires_at'] && strtotime($promo['expires_at']) < time()) {
            $error = 'โค้ดนี้หมดอายุแล้ว';
        } elseif ($promo['used_count'] >= $promo['max_uses']) {
            $error = 'โค้ดนี้ถูกใช้งานครบจำนวนแล้ว';
        } else {
            // Check if user already used this code
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM promo_code_uses WHERE code_id = ? AND user_id = ?");
            $stmt->execute([$promo['id'], $_SESSION['user_id']]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'คุณเคยใช้โค้ดนี้ไปแล้ว';
            } else {
                try {
                    $pdo->beginTransaction();

                    if ($promo['type'] === 'balance') {
                        // Add balance
                        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                        $stmt->execute([$promo['value'], $_SESSION['user_id']]);
                    }

                    // Record usage
                    $stmt = $pdo->prepare("INSERT INTO promo_code_uses (code_id, user_id) VALUES (?, ?)");
                    $stmt->execute([$promo['id'], $_SESSION['user_id']]);

                    // Update used count
                    $stmt = $pdo->prepare("UPDATE promo_codes SET used_count = used_count + 1 WHERE id = ?");
                    $stmt->execute([$promo['id']]);

                    $pdo->commit();

                    $redeemed_value = $promo['value'];
                    $balance = getUserBalance($pdo, $_SESSION['user_id']);

                    if ($promo['type'] === 'balance') {
                        $success = 'ใช้โค้ดสำเร็จ! ได้รับ ' . formatMoney($promo['value']);
                    } else {
                        $success = 'ใช้โค้ดส่วนลดสำเร็จ! ส่วนลด ' . formatMoney($promo['value']);
                        // Store discount in session for next purchase
                        $_SESSION['discount_code_id'] = $promo['id'];
                        $_SESSION['discount_value'] = $promo['value'];
                    }
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    $error = 'เกิดข้อผิดพลาด: ' . $ex->getMessage();
                }
            }
        }
    }
}

// Get user's code usage history
$stmt = $pdo->prepare("
    SELECT pc.code, pc.type, pc.value, pcu.created_at 
    FROM promo_code_uses pcu 
    JOIN promo_codes pc ON pc.id = pcu.code_id 
    WHERE pcu.user_id = ? 
    ORDER BY pcu.created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$history = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header animate-in">
        <div class="breadcrumb">
            <a href="/">🏠 หน้าแรก</a>
            <span>›</span>
            <span class="current">ใช้โค้ด</span>
        </div>
        <h1>🎟️ ใช้โค้ดส่วนลด</h1>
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
        <!-- Redeem Form -->
        <div class="card animate-in stagger-1">
            <div class="card-body" style="padding:30px;">
                <?php if ($redeemed_value): ?>
                <!-- Success State -->
                <div class="text-center" style="padding:20px 0;">
                    <div style="font-size:4rem;margin-bottom:16px;">🎉</div>
                    <h2 style="color:var(--text-primary);margin-bottom:8px;">ใช้โค้ดสำเร็จ!</h2>
                    <div style="background:var(--gradient-main);border-radius:var(--radius-md);padding:20px;margin:20px 0;">
                        <div style="font-size:2rem;font-weight:900;color:white;">+<?= formatMoney($redeemed_value) ?></div>
                    </div>
                    <p style="color:var(--text-muted);margin-bottom:20px;">ยอดเงินใหม่: <strong style="color:var(--accent-gold);"><?= formatMoney($balance) ?></strong></p>
                    <div style="display:flex;gap:12px;justify-content:center;">
                        <a href="/redeem.php" class="btn btn-primary">🎟️ ใช้โค้ดอีก</a>
                        <a href="/categories.php" class="btn btn-secondary">🛒 ซื้อสินค้า</a>
                    </div>
                </div>
                <?php else: ?>
                <!-- Input Form -->
                <h3 style="margin-bottom:20px;">🎟️ กรอกโค้ดส่วนลด</h3>
                <div class="alert alert-info" style="margin-bottom:20px;">
                    ℹ️ กรอกโค้ดจากโปรโมชัน เพื่อรับเงินหรือส่วนลดพิเศษ
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>โค้ด</label>
                        <input type="text" name="code" class="form-control" placeholder="เช่น WELCOME100" required 
                               style="text-transform:uppercase;font-size:1.3rem;text-align:center;letter-spacing:3px;font-weight:700;padding:16px;">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;font-size:1.1rem;padding:14px;">🎁 ใช้โค้ด</button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Usage History -->
        <div class="animate-in stagger-2">
            <h3 style="margin-bottom:16px;">📋 ประวัติการใช้โค้ด</h3>
            <?php if (empty($history)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding:40px;">
                    <div style="font-size:3rem;margin-bottom:10px;">🎟️</div>
                    <p style="color:var(--text-muted);">ยังไม่เคยใช้โค้ด</p>
                </div>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>โค้ด</th>
                            <th>ประเภท</th>
                            <th>มูลค่า</th>
                            <th>วันที่ใช้</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                        <tr>
                            <td><code style="font-weight:700;color:var(--purple-400);"><?= e($h['code']) ?></code></td>
                            <td><?= $h['type'] === 'balance' ? '💰 เติมเงิน' : '🏷️ ส่วนลด' ?></td>
                            <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($h['value']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
