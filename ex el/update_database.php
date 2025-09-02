<?php
// Database update script to add deleted and deleted_at columns to files table

// Include configuration file
require_once "config.php";

// Connect to database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected to database successfully.\n";

// SQL statements to execute
$sql = [
    // Add deleted column if it doesn't exist
    "ALTER TABLE files ADD COLUMN IF NOT EXISTS deleted TINYINT(1) NOT NULL DEFAULT 0;",
    
    // Add deleted_at column if it doesn't exist
    "ALTER TABLE files ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL DEFAULT NULL;",
    
    // Create index for faster queries on deleted files
    "CREATE INDEX IF NOT EXISTS idx_files_deleted ON files(deleted);"
];

// Execute each SQL statement
$success = true;
foreach ($sql as $query) {
    echo "Executing: $query\n";
    if (!$conn->query($query)) {
        echo "Error: " . $conn->error . "\n";
        $success = false;
    } else {
        echo "Success!\n";
    }
}

// Close connection
$conn->close();

if ($success) {
    echo "\nDatabase update completed successfully!\n";
} else {
    echo "\nDatabase update completed with errors. Please check the output above.\n";
}

echo "\nYou can now use the deleted files management feature.\n";
?>