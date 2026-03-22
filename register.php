<?php
require_once __DIR__ . '/config/database.php';
$page_title = 'สมัครสมาชิก — GameShop';

$error = '';
$username = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'กรุณากรอกข้อมูลให้ครบ';
    } elseif (strlen($username) < 3) {
        $error = 'ชื่อผู้ใช้ต้องมีอย่างน้อย 3 ตัวอักษร';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif ($password !== $confirm) {
        $error = 'รหัสผ่านไม่ตรงกัน';
    } else {
        // Check existing
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = 'ชื่อผู้ใช้หรืออีเมลนี้ถูกใช้งานแล้ว';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hash]);
            
            flash('success', 'สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ');
            redirect('/login.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container animate-in">
    <div class="auth-card">
        <h2>✨ สมัครสมาชิก</h2>
        <p class="subtitle">สร้างบัญชีเพื่อเริ่มซื้อไอดีเกม</p>

        <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้</label>
                <input type="text" name="username" class="form-control" placeholder="ชื่อผู้ใช้" required value="<?= e($username) ?>">
            </div>
            <div class="form-group">
                <label>อีเมล</label>
                <input type="email" name="email" class="form-control" placeholder="email@example.com" required value="<?= e($email) ?>">
            </div>
            <div class="form-group">
                <label>รหัสผ่าน</label>
                <input type="password" name="password" class="form-control" placeholder="อย่างน้อย 6 ตัวอักษร" required>
            </div>
            <div class="form-group">
                <label>ยืนยันรหัสผ่าน</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="กรอกรหัสผ่านอีกครั้ง" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:10px;">สมัครสมาชิก</button>
        </form>

        <div class="auth-footer">
            มีบัญชีอยู่แล้ว? <a href="/login.php">เข้าสู่ระบบ</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
