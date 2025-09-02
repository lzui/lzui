<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'monitoring_report');

// System configuration
define('AUTOSAVE_INTERVAL', 30000); // 30 seconds
define('MAX_UNDO_STEPS', 50);
define('DEFAULT_ROWS', 0);
define('DEFAULT_COLUMNS', 10);

// Database connection function
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Helper function to sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Helper function to generate random string
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length));
}

// Helper function to format date
function formatDate($date) {
    return date('Y-m-d', strtotime($date));
}

// Helper function to check if value is numeric
function isNumericValue($value) {
    return is_numeric($value) && $value !== '';
}

// Helper function to calculate row total
function calculateRowTotal($cells) {
    $total = 0;
    foreach ($cells as $cell) {
        if (isNumericValue($cell)) {
            $total += floatval($cell);
        }
    }
    return $total;
}
?> 