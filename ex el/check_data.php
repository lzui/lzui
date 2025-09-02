<?php
require_once 'config.php';

echo "<h2>Database Data Check</h2>";

try {
    $conn = getConnection();
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Check what tables exist
    $result = $conn->query("SHOW TABLES");
    echo "<h3>Tables in database:</h3>";
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_array()) {
            echo "- " . $row[0] . "<br>";
        }
    }
    
    // Check files table
    echo "<h3>Files in database:</h3>";
    $result = $conn->query("SELECT COUNT(*) as count FROM files");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "Total files: $count<br>";
        
        if ($count > 0) {
            $files = $conn->query("SELECT id, filename, description, created_at FROM files ORDER BY created_at DESC LIMIT 5");
            while ($file = $files->fetch_assoc()) {
                echo "- File ID: {$file['id']}, Name: {$file['filename']}, Created: {$file['created_at']}<br>";
            }
        }
    }
    
    // Check cells table
    echo "<h3>Data cells in database:</h3>";
    $result = $conn->query("SELECT COUNT(*) as count FROM cells");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "Total data cells: $count<br>";
        
        if ($count > 0) {
            $cells = $conn->query("SELECT file_id, COUNT(*) as cell_count FROM cells GROUP BY file_id LIMIT 5");
            while ($cell = $cells->fetch_assoc()) {
                echo "- File ID: {$cell['file_id']} has {$cell['cell_count']} cells<br>";
            }
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<p><a href="index.php">← Back to main page</a></p>

