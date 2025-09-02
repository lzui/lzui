<?php
$host = 'localhost';
$user = 'root';
$pass = '';

// First connect without specifying a database
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS monitoring_report";
if ($conn->query($sql) === TRUE) {
    echo "Database 'monitoring_report' created successfully or already exists.<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db('monitoring_report');

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'users' created successfully or already exists.<br>";
} else {
    echo "Error creating users table: " . $conn->error . "<br>";
}

// Create default user if it doesn't exist
$stmt = $conn->prepare("SELECT id FROM users WHERE id = 1");
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $default_username = 'demo_user';
    $default_password = password_hash('demo123', PASSWORD_DEFAULT);
    $default_email = 'demo@example.com';
    
    $stmt = $conn->prepare("INSERT INTO users (id, username, password, email) VALUES (1, ?, ?, ?)");
    $stmt->bind_param("sss", $default_username, $default_password, $default_email);
    
    if ($stmt->execute()) {
        echo "Default user created successfully.<br>";
    } else {
        echo "Error creating default user: " . $conn->error . "<br>";
    }
} else {
    echo "Default user already exists.<br>";
}

// Create files table
$sql = "CREATE TABLE IF NOT EXISTS files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    filename VARCHAR(255) NOT NULL,
    description TEXT,
    rows_count INT DEFAULT 0,
    columns_count INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'files' created successfully or already exists.<br>";
} else {
    echo "Error creating files table: " . $conn->error . "<br>";
}

// Create cells table
$sql = "CREATE TABLE IF NOT EXISTS cells (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    row_index INT NOT NULL,
    col_index INT NOT NULL,
    cell_value TEXT,
                cell_type ENUM('text', 'number', 'date', 'total_sales') DEFAULT 'text',
    cell_color VARCHAR(7) DEFAULT '#FFFFFF',
    cell_bold BOOLEAN DEFAULT FALSE,
    cell_italic BOOLEAN DEFAULT FALSE,
    cell_underline BOOLEAN DEFAULT FALSE,
    is_merged BOOLEAN DEFAULT FALSE,
    merge_info TEXT DEFAULT NULL,
    is_cleared BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cell (file_id, row_index, col_index)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'cells' created successfully or already exists.<br>";
} else {
    echo "Error creating cells table: " . $conn->error . "<br>";
}

// Create columns table for column settings
$sql = "CREATE TABLE IF NOT EXISTS columns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    col_index INT NOT NULL,
    column_name VARCHAR(100) DEFAULT '',
                column_type ENUM('text', 'number', 'date', 'total_sales') DEFAULT 'text',
    column_width INT DEFAULT 150,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
    UNIQUE KEY unique_column (file_id, col_index)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'columns' created successfully or already exists.<br>";
} else {
    echo "Error creating columns table: " . $conn->error . "<br>";
}

// Create undo_redo table for tracking changes
$sql = "CREATE TABLE IF NOT EXISTS undo_redo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    action_type ENUM('cell_edit', 'row_add', 'row_delete', 'col_add', 'col_delete', 'color_change') NOT NULL,
    action_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'undo_redo' created successfully or already exists.<br>";
} else {
    echo "Error creating undo_redo table: " . $conn->error . "<br>";
}

$conn->close();
echo "<br><strong>Setup completed successfully!</strong><br>";
echo "You can now access the Excel-like system at: <a href='index.php'>index.php</a>";
?> 