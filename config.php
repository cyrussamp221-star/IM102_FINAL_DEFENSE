<?php
// ============================================
// Database Configuration
// Update DB_NAME if you import the SQL file under a different name
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bakeshop_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . " — Make sure XAMPP's Apache and MySQL are running, and that you imported sql/bakeshop_db.sql");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
