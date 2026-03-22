<?php
require_once __DIR__ . '/config/database.php';
try {
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, icon) VALUES (?, ?, ?, ?)");
    $stmt->execute(['รายละเอียดการใช้งาน', 'guide', 'ข้อมูลและวิธีการใช้งานหน้าเว็บเบื้องต้น', '📖']);
    echo "Category added successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
