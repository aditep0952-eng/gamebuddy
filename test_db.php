<?php
echo "=== GameShop DB Test ===\n";

try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "1. MySQL connection: OK\n";
} catch (PDOException $e) {
    die("1. MySQL connection: FAILED - " . $e->getMessage() . "\n");
}

// Check if database exists
$dbs = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('myshop', $dbs)) {
    echo "2. Database 'myshop': EXISTS\n";
} else {
    die("2. Database 'myshop': NOT FOUND! Please import myshop.sql first.\n");
}

$pdo->exec("USE myshop");

// Check tables
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "3. Tables found: " . implode(', ', $tables) . "\n";

if (!in_array('users', $tables)) {
    die("   ERROR: 'users' table does not exist!\n");
}

// Check users
$users = $pdo->query("SELECT id, username, email, balance, is_admin, created_at FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
echo "4. Users in database: " . count($users) . "\n";
foreach ($users as $u) {
    echo "   - ID={$u['id']} | {$u['username']} | {$u['email']} | balance={$u['balance']} | admin={$u['is_admin']} | {$u['created_at']}\n";
}

// Test insert
echo "5. Testing INSERT...\n";
try {
    $test_hash = password_hash('test123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute(['__test_user__', '__test__@test.com', $test_hash]);
    $new_id = $pdo->lastInsertId();
    echo "   INSERT OK - new user ID: {$new_id}\n";
    
    // Cleanup
    $pdo->exec("DELETE FROM users WHERE username = '__test_user__'");
    echo "   Cleanup OK - test user removed\n";
} catch (PDOException $e) {
    echo "   INSERT FAILED: " . $e->getMessage() . "\n";
}

echo "\n=== Done ===\n";
