<?php
$host = 'localhost';
$user = 'root';
$pass = '';

echo "<h2>Database Restoration Process</h2>";

try {
    // First connect without specifying a database
    $conn = new mysqli($host, $user, $pass);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    echo "<p style='color: green;'>✅ Connected to MySQL server</p>";
    
    // Check if monitoring_report database exists
    $result = $conn->query("SHOW DATABASES LIKE 'monitoring_report'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✅ Database 'monitoring_report' exists</p>";
        
        // Select the database
        $conn->select_db('monitoring_report');
        
        // Check what tables exist
        $result = $conn->query("SHOW TABLES");
        echo "<h3>Existing tables:</h3>";
        $existingTables = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_array()) {
                $existingTables[] = $row[0];
                echo "- " . $row[0] . "<br>";
            }
        }
        
        // Check if we need to create missing tables
        $requiredTables = ['users', 'files', 'cells', 'columns', 'undo_redo'];
        $missingTables = array_diff($requiredTables, $existingTables);
        
        if (!empty($missingTables)) {
            echo "<h3>Missing tables that need to be created:</h3>";
            foreach ($missingTables as $table) {
                echo "- $table<br>";
            }
            echo "<p>Run setup.php to create missing tables.</p>";
        } else {
            echo "<p style='color: green;'>✅ All required tables exist</p>";
        }
        
        // Check for data
        if (in_array('files', $existingTables)) {
            $result = $conn->query("SELECT COUNT(*) as count FROM files");
            $fileCount = $result->fetch_assoc()['count'];
            echo "<p>Files in database: $fileCount</p>";
        }
        
        if (in_array('cells', $existingTables)) {
            $result = $conn->query("SELECT COUNT(*) as count FROM cells");
            $cellCount = $result->fetch_assoc()['count'];
            echo "<p>Data cells in database: $cellCount</p>";
        }
        
    } else {
        echo "<p style='color: orange;'>⚠️ Database 'monitoring_report' does not exist</p>";
        echo "<p>Creating database...</p>";
        
        $sql = "CREATE DATABASE monitoring_report";
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>✅ Database 'monitoring_report' created successfully</p>";
            echo "<p>Now run setup.php to create the required tables.</p>";
        } else {
            echo "<p style='color: red;'>❌ Error creating database: " . $conn->error . "</p>";
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<h3>Next Steps:</h3>
<ol>
    <li>If tables are missing, run: <a href="setup.php">setup.php</a></li>
    <li>Check your data: <a href="check_data.php">check_data.php</a></li>
    <li>Go back to main page: <a href="index.php">index.php</a></li>
</ol>

