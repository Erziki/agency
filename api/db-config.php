<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'creaostq_arraid');
define('DB_PASS', '5UVE1ms[T8pd');
define('DB_NAME', 'creaostq_arraid');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}

// Set charset to utf8mb4
$conn->set_charset('utf8mb4');

// Enable error reporting for debugging (disable in production)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

?>