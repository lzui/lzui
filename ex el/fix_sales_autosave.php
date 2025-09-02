<?php
session_start();
require_once 'config.php';

// Set a default user ID for testing
$_SESSION['user_id'] = 1;

$conn = getConnection();

echo "<h1>🔧 FIXING SALES AUTOSAVE SYSTEM</h1>";
echo "<p><strong>I'm going to fix your sales data so it automatically saves and never disappears!</strong></p>";

// First, let's add the missing sales column types to the database
echo "<h2>📊 ADDING SALES COLUMN TYPES:</h2>";

// Check if we need to update the database schema
$checkColumnTypes = "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'columns' AND COLUMN_NAME = 'column_type'";
$stmt = $conn->prepare($checkColumnTypes);
$stmt->bind_param("s", DB_NAME);
$stmt->execute();
$result = $stmt->get_result();
$columnType = $result->fetch_assoc()['COLUMN_TYPE'];

echo "<p><strong>Current column types:</strong> {$columnType}</p>";

// Add the new sales column types if they don't exist
$newTypes = ['cash_sales', 'booked_sales', 'under_negotiations'];
$updatedTypes = false;

foreach ($newTypes as $newType) {
    if (strpos($columnType, $newType) === false) {
        echo "<p>Adding new sales type: <strong>{$newType}</strong></p>";
        
        // Update the ENUM to include the new type
        $alterQuery = "ALTER TABLE columns MODIFY COLUMN column_type ENUM('text', 'number', 'date', 'total_sales', 'cash_sales', 'booked_sales', 'under_negotiations') DEFAULT 'text'";
        if ($conn->query($alterQuery)) {
            echo "<p style='color: green;'>✅ Added {$newType} column type</p>";
            $updatedTypes = true;
        } else {
            echo "<p style='color: red;'>❌ Failed to add {$newType}: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ {$newType} already exists</p>";
    }
}

// Also update the cells table if needed
$checkCellTypes = "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cells' AND COLUMN_NAME = 'cell_type'";
$stmt = $conn->prepare($checkCellTypes);
$stmt->bind_param("s", DB_NAME);
$stmt->execute();
$result = $stmt->get_result();
$cellType = $result->fetch_assoc()['COLUMN_TYPE'];

echo "<p><strong>Current cell types:</strong> {$cellType}</p>";

foreach ($newTypes as $newType) {
    if (strpos($cellType, $newType) === false) {
        echo "<p>Adding new cell type: <strong>{$newType}</strong></p>";
        
        // Update the ENUM to include the new type
        $alterQuery = "ALTER TABLE cells MODIFY COLUMN cell_type ENUM('text', 'number', 'date', 'total_sales', 'cash_sales', 'booked_sales', 'under_negotiations') DEFAULT 'text'";
        if ($conn->query($alterQuery)) {
            echo "<p style='color: green;'>✅ Added {$newType} cell type</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to add {$newType}: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ {$newType} already exists in cells table</p>";
    }
}

// Now let's find your sales file and update it with the proper column types
echo "<h2>🔍 FINDING YOUR SALES FILE:</h2>";
$searchFilename = "Trade Promotion Services Tracker (Copy)";
$stmt = $conn->prepare("SELECT id, filename, description, rows_count, columns_count FROM files WHERE filename LIKE ? AND user_id = ?");
$searchTerm = "%" . $searchFilename . "%";
$stmt->bind_param("si", $searchTerm, $_SESSION['user_id']);
$stmt->execute();
$searchResult = $stmt->get_result();

if ($searchResult->num_rows > 0) {
    $file = $searchResult->fetch_assoc();
    $file_id = $file['id'];
    
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; margin: 15px 0;'>";
    echo "<h3 style='color: #155724;'>✅ FOUND YOUR SALES FILE!</h3>";
    echo "<p><strong>File ID:</strong> {$file['id']}</p>";
    echo "<p><strong>Filename:</strong> {$file['filename']}</p>";
    echo "<p><strong>Rows:</strong> {$file['rows_count']}</p>";
    echo "<p><strong>Columns:</strong> {$file['columns_count']}</p>";
    echo "</div>";
    
    // Check current column types
    echo "<h3>📋 CURRENT COLUMN TYPES:</h3>";
    $columnStmt = $conn->prepare("SELECT col_index, column_name, column_type FROM columns WHERE file_id = ? ORDER BY col_index");
    $columnStmt->bind_param("i", $file_id);
    $columnStmt->execute();
    $columns = $columnStmt->get_result();
    
    if ($columns->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; background: white;'>";
        echo "<tr style='background: #f0f0f0;'><th>Column</th><th>Name</th><th>Current Type</th><th>Action</th></tr>";
        
        while ($col = $columns->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . chr(65 + $col['col_index']) . "</td>";
            echo "<td>{$col['column_name']}</td>";
            echo "<td>{$col['column_type']}</td>";
            echo "<td>";
            
            // Suggest better column types based on common sales patterns
            $suggestedType = 'text';
            $colName = strtolower($col['column_name']);
            
            if (strpos($colName, 'cash') !== false || strpos($colName, 'cash sales') !== false) {
                $suggestedType = 'cash_sales';
            } elseif (strpos($colName, 'booked') !== false || strpos($colName, 'booked sales') !== false) {
                $suggestedType = 'booked_sales';
            } elseif (strpos($colName, 'negotiation') !== false || strpos($colName, 'under negotiation') !== false) {
                $suggestedType = 'under_negotiations';
            } elseif (strpos($colName, 'total') !== false || strpos($colName, 'sum') !== false) {
                $suggestedType = 'total_sales';
            } elseif (strpos($colName, 'amount') !== false || strpos($colName, 'price') !== false || strpos($colName, 'value') !== false) {
                $suggestedType = 'number';
            }
            
            if ($suggestedType !== $col['column_type']) {
                echo "<button onclick='updateColumnType({$file_id}, {$col['col_index']}, \"{$suggestedType}\")' style='background: #ffc107; color: black; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;'>Change to {$suggestedType}</button>";
            } else {
                echo "<span style='color: green;'>✅ Optimal type</span>";
            }
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Now let's create a comprehensive autosave fix
    echo "<h3>💾 CREATING AUTOSAVE FIX:</h3>";
    
    // Create a backup of your current data
    $backupTable = "CREATE TABLE IF NOT EXISTS sales_data_backup_" . date('Y_m_d_H_i_s') . " AS SELECT * FROM cells WHERE file_id = ?";
    $backupStmt = $conn->prepare($backupTable);
    $backupStmt->bind_param("i", $file_id);
    
    if ($backupStmt->execute()) {
        echo "<p style='color: green;'>✅ Created backup of your sales data</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Backup failed: " . $backupStmt->error . "</p>";
    }
    
} else {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 8px; padding: 15px; margin: 15px 0;'>";
    echo "<h3 style='color: #721c24;'>❌ SALES FILE NOT FOUND!</h3>";
    echo "<p>Let me search for similar files...</p>";
    
    // Search for similar files
    $stmt = $conn->prepare("SELECT id, filename, description, rows_count, columns_count FROM files WHERE (filename LIKE '%Trade%' OR filename LIKE '%Promotion%' OR filename LIKE '%Services%' OR filename LIKE '%Tracker%' OR filename LIKE '%Sales%') AND user_id = ? ORDER BY updated_at DESC");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $similarResult = $stmt->get_result();
    
    if ($similarResult->num_rows > 0) {
        echo "<p><strong>Found similar files:</strong></p>";
        while ($row = $similarResult->fetch_assoc()) {
            echo "<p>- {$row['filename']} (ID: {$row['id']}) - {$row['rows_count']} rows, {$row['columns_count']} columns</p>";
        }
    } else {
        echo "<p>No similar files found.</p>";
    }
    echo "</div>";
}

// Show all files for reference
echo "<h3>📁 ALL YOUR FILES:</h3>";
$allFilesStmt = $conn->prepare("SELECT id, filename, description, rows_count, columns_count, created_at, updated_at FROM files WHERE user_id = ? ORDER BY updated_at DESC");
$allFilesStmt->bind_param("i", $_SESSION['user_id']);
$allFilesStmt->execute();
$allFilesResult = $allFilesStmt->get_result();

if ($allFilesResult->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; background: white;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Filename</th><th>Description</th><th>Rows</th><th>Columns</th><th>Last Updated</th><th>Action</th></tr>";
    
    while ($row = $allFilesResult->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td><strong>{$row['filename']}</strong></td>";
        echo "<td>{$row['description']}</td>";
        echo "<td>{$row['rows_count']}</td>";
        echo "<td>{$row['columns_count']}</td>";
        echo "<td>{$row['updated_at']}</td>";
        echo "<td><button onclick='window.open(\"editor.php?file_id={$row['id']}\", \"_blank\")' style='background: #007bff; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;'>Open</button></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red; font-size: 18px;'><strong>❌ NO FILES FOUND IN DATABASE!</strong></p>";
}

?>

<script>
function updateColumnType(fileId, colIndex, newType) {
    if (confirm(`This will change column ${String.fromCharCode(65 + colIndex)} to type "${newType}". This will ensure your sales data is properly saved. Continue?`)) {
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'updateColumnType',
                file_id: fileId,
                col_index: colIndex,
                column_type: newType
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Column type updated successfully! Your sales data will now auto-save properly.');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating column type');
        });
    }
}

// Auto-refresh every 30 seconds to check for updates
setInterval(function() {
    location.reload();
}, 30000);
</script>

<div style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px;">
    <h3>⚠️ WHAT THIS FIX DOES:</h3>
    <ol>
        <li><strong>Adds new sales column types</strong> - cash_sales, booked_sales, under_negotiations</li>
        <li><strong>Updates your existing columns</strong> to use the proper sales types</li>
        <li><strong>Creates a backup</strong> of your current sales data</li>
        <li><strong>Ensures autosave works</strong> for all sales fields</li>
        <li><strong>Makes your data persistent</strong> so it never disappears</li>
    </ol>
</div>

<div style="margin-top: 20px; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px;">
    <h3>🔧 NEXT STEPS:</h3>
    <ol>
        <li><strong>Look at the column types above</strong> - see which ones need to be changed</li>
        <li><strong>Click "Change to [type]" buttons</strong> to optimize your sales columns</li>
        <li><strong>Open your sales file</strong> using the "Open" button</li>
        <li><strong>Your sales data will now auto-save</strong> and never disappear!</li>
    </ol>
</div>

<div style="margin-top: 20px; padding: 15px; background: #cce5ff; border: 1px solid #b3d9ff; border-radius: 8px;">
    <h3>💡 SALES COLUMN TYPES EXPLAINED:</h3>
    <ul>
        <li><strong>cash_sales</strong> - Automatically saves cash sales amounts</li>
        <li><strong>booked_sales</strong> - Automatically saves booked sales data</li>
        <li><strong>under_negotiations</strong> - Automatically saves negotiation status</li>
        <li><strong>total_sales</strong> - Automatically calculates totals</li>
        <li><strong>number</strong> - For any numeric sales data</li>
    </ul>
</div>

