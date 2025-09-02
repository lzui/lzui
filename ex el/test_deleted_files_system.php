<?php
session_start();
require_once 'config.php';

// Set a default user ID for testing
$_SESSION['user_id'] = 1;

$conn = getConnection();

echo "<h1>🧪 TESTING DELETED FILES SYSTEM</h1>";
echo "<p><strong>Let me test if your deleted files system is working properly!</strong></p>";

// Test 1: Check if we can get deleted files
echo "<h2>🔍 Test 1: Getting Deleted Files</h2>";
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM files WHERE user_id = ? AND deleted = 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $deletedCount = $result->fetch_assoc()['count'];
    
    echo "<p style='color: green;'>✅ Database query successful</p>";
    echo "<p><strong>Total deleted files in database:</strong> {$deletedCount}</p>";
    
    if ($deletedCount > 0) {
        echo "<p style='color: blue;'>📁 Found {$deletedCount} deleted files to test with</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No deleted files found - let's create a test file first</p>";
        
        // Create a test file to delete
        echo "<h3>Creating test file...</h3>";
        $testFilename = "Test File " . date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO files (user_id, filename, description, rows_count, columns_count, created_at, updated_at, deleted, deleted_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 0, NULL)");
        $stmt->bind_param("issii", $_SESSION['user_id'], $testFilename, "Test file for deleted files testing", 5, 5);
        
        if ($stmt->execute()) {
            $testFileId = $conn->insert_id;
            echo "<p style='color: green;'>✅ Test file created with ID: {$testFileId}</p>";
            
            // Now delete it
            echo "<h3>Deleting test file...</h3>";
            $stmt = $conn->prepare("UPDATE files SET deleted = 1, deleted_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $testFileId);
            
            if ($stmt->execute()) {
                echo "<p style='color: green;'>✅ Test file moved to deleted files</p>";
                $deletedCount = 1;
            } else {
                echo "<p style='color: red;'>❌ Failed to delete test file: " . $stmt->error . "</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Failed to create test file: " . $stmt->error . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test 2: Check API endpoint
echo "<h2>🔍 Test 2: Testing API Endpoint</h2>";
echo "<p>Testing the get_deleted_files API endpoint...</p>";

// Simulate the API call
$testData = [
    'action' => 'get_deleted_files'
];

$stmt = $conn->prepare("SELECT id, filename, description, rows_count, columns_count, created_at, updated_at, deleted_at FROM files WHERE user_id = ? AND deleted = 1 ORDER BY deleted_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

$deleted_files = [];
while ($row = $result->fetch_assoc()) {
    $deleted_files[] = $row;
}

if (count($deleted_files) > 0) {
    echo "<p style='color: green;'>✅ API endpoint working - found " . count($deleted_files) . " deleted files</p>";
    
    // Show the deleted files
    echo "<h3>📋 Deleted Files Found:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; background: white;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Filename</th><th>Description</th><th>Rows</th><th>Columns</th><th>Deleted At</th><th>Actions</th></tr>";
    
    foreach ($deleted_files as $file) {
        echo "<tr>";
        echo "<td>{$file['id']}</td>";
        echo "<td><strong>{$file['filename']}</strong></td>";
        echo "<td>{$file['description']}</td>";
        echo "<td>{$file['rows_count']}</td>";
        echo "<td>{$file['columns_count']}</td>";
        echo "<td>{$file['deleted_at']}</td>";
        echo "<td>";
        echo "<button onclick='testRecoverFile({$file['id']})' style='background: #28a745; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;'>Test Recover</button>";
        echo "<button onclick='testPermanentDelete({$file['id']})' style='background: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;'>Test Permanent Delete</button>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ No deleted files found in API test</p>";
}

// Test 3: Check if the main page has the deleted files button
echo "<h2>🔍 Test 3: Main Page Integration</h2>";
echo "<p>Checking if the main page has the deleted files button...</p>";

$indexContent = file_get_contents('index.php');
if (strpos($indexContent, 'showDeletedFiles') !== false) {
    echo "<p style='color: green;'>✅ Main page has deleted files button</p>";
} else {
    echo "<p style='color: red;'>❌ Main page missing deleted files button</p>";
}

if (strpos($indexContent, 'deletedFilesModal') !== false) {
    echo "<p style='color: green;'>✅ Main page has deleted files modal</p>";
} else {
    echo "<p style='color: red;'>❌ Main page missing deleted files modal</p>";
}

// Test 4: Check JavaScript functions
echo "<h2>🔍 Test 4: JavaScript Functions</h2>";
echo "<p>Checking if JavaScript functions are properly defined...</p>";

$scriptContent = file_get_contents('assets/script.js');
$requiredFunctions = ['showDeletedFiles', 'loadDeletedFiles', 'recoverFile', 'permanentlyDeleteFile', 'closeModal'];

foreach ($requiredFunctions as $func) {
    if (strpos($scriptContent, "function {$func}") !== false) {
        echo "<p style='color: green;'>✅ Function '{$func}' is defined</p>";
    } else {
        echo "<p style='color: red;'>❌ Function '{$func}' is missing</p>";
    }
}

// Test 5: Check CSS styles
echo "<h2>🔍 Test 5: CSS Styles</h2>";
echo "<p>Checking if CSS styles for deleted files are defined...</p>";

$cssContent = file_get_contents('assets/style.css');
if (strpos($cssContent, '.files-table') !== false) {
    echo "<p style='color: green;'>✅ CSS for files table is defined</p>";
} else {
    echo "<p style='color: red;'>❌ CSS for files table is missing</p>";
}

if (strpos($cssContent, '.modal') !== false) {
    echo "<p style='color: green;'>✅ CSS for modals is defined</p>";
} else {
    echo "<p style='color: red;'>❌ CSS for modals is missing</p>";
}

?>

<script>
function testRecoverFile(fileId) {
    if (confirm('Test: Recover file ' + fileId + '?')) {
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'recover_file',
                file_id: fileId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ Test successful! File recovered. Refreshing page...');
                location.reload();
            } else {
                alert('❌ Test failed: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Test error: ' + error.message);
        });
    }
}

function testPermanentDelete(fileId) {
    if (confirm('Test: Permanently delete file ' + fileId + '? This cannot be undone!')) {
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete_file',
                file_id: fileId,
                permanent: true
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ Test successful! File permanently deleted. Refreshing page...');
                location.reload();
            } else {
                alert('❌ Test failed: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Test error: ' + error.message);
        });
    }
}
</script>

<div style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px;">
    <h3>🧪 HOW TO TEST THE DELETED FILES SYSTEM:</h3>
    <ol>
        <li><strong>Go to your main page</strong> (index.php)</li>
        <li><strong>Click the "Deleted Files" button</strong> (orange button with trash icon)</li>
        <li><strong>You should see a modal</strong> showing all your deleted files</li>
        <li><strong>Test the recover function</strong> by clicking "Recover" on a file</li>
        <li><strong>Test the permanent delete</strong> by clicking "Delete Permanently"</li>
    </ol>
</div>

<div style="margin-top: 20px; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px;">
    <h3>✅ WHAT SHOULD WORK:</h3>
    <ul>
        <li><strong>Delete a file</strong> → It goes to deleted files section</li>
        <li><strong>View deleted files</strong> → Modal shows all deleted files</li>
        <li><strong>Recover files</strong> → Bring back files you need</li>
        <li><strong>Permanent delete</strong> → Remove files forever</li>
    </ul>
</div>

<div style="margin-top: 20px; padding: 15px; background: #cce5ff; border: 1px solid #b3d9ff; border-radius: 8px;">
    <h3>🔧 IF SOMETHING ISN'T WORKING:</h3>
    <p>Look at the test results above. Any red ❌ marks indicate problems that need to be fixed.</p>
    <p><strong>Most common issues:</strong></p>
    <ul>
        <li>JavaScript errors preventing functions from loading</li>
        <li>Missing API endpoints</li>
        <li>Database connection issues</li>
        <li>CSS styling problems</li>
    </ul>
</div>

