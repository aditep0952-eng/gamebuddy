<?php
require_once 'config/database.php';
try {
    $stmt = $pdo->query("DESCRIBE site_settings");
    echo json_encode($stmt->fetchAll(), JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo $e->getMessage();
}
