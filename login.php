<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'เข้าสู่ระบบ — GameShop';

$error = flash('error');
$success = flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกข้อมูลให้ครบ';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin'];
            
            if ($user['is_admin']) {
                redirect('/admin/');
            } else {
                redirect('/');
            }
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container animate-in">
    <div class="auth-card">
        <h2>🔑 เข้าสู่ระบบ</h2>
        <p class="subtitle">ยินดีต้อนรับกลับมา!</p>

        <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= e($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้ หรือ อีเมล</label>
                <input type="text" name="username" class="form-control" placeholder="username หรือ email" required value="<?= e($username ?? '') ?>">
            </div>
            <div class="form-group">
                <label>รหัสผ่าน</label>
                <input type="password" name="password" class="form-control" placeholder="รหัสผ่าน" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:10px;">เข้าสู่ระบบ</button>
        </form>

        <div class="auth-footer">
            ยังไม่มีบัญชี? <a href="/register.php">สมัครสมาชิก</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
