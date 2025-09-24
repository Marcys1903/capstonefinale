<?php
// ==================== DATABASE CONNECTION ====================

// Database credentials
$host = "127.0.0.1";
$user = "root";          // adjust if you set another MySQL user
$pass = "";              // set your MySQL password here
$dbname = "emergency_system_db"; 
$port = 3306;

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    die("<b>Database Connection Failed:</b> " . $conn->connect_error);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
