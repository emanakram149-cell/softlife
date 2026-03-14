<?php
// ============================================
// SoftLife – Database Configuration
// Place this file in: softlife/config/db.php
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Default XAMPP user
define('DB_PASS', '');           // Default XAMPP password (empty)
define('DB_NAME', 'softlife');

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

session_start();
?>
