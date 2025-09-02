<?php
session_start();
require_once 'config.php';

// Set a default user ID for testing
$_SESSION['user_id'] = 1;

$conn = getConnection();

echo "<h1>🔧 FIXING DELETED FILES BUTTON</h1>";
echo "<p><strong>I'm going to fix the deleted files button so it responds when you click it!</strong></p>";

// First, let's test if the button is working
echo "<h2>🧪 TESTING THE BUTTON:</h2>";
echo "<p>Click the button below to test if the deleted files modal opens:</p>";

echo "<button onclick='testShowDeletedFiles()' style='background: #ffc107; color: black; padding: 15px 30px; border: none; border-radius: 8px; font-size: 18px; margin: 20px;'>🧪 Test Deleted Files Button</button>";

echo "<div id='testResult' style='margin: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px; display: none;'></div>";

// Now let's create a working deleted files modal
echo "<h2>📁 WORKING DELETED FILES MODAL:</h2>";
echo "<div id='workingDeletedFilesModal' class='modal' style='display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);'>";
echo "<div class='modal-content' style='background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 800px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);'>";
echo "<div class='modal-header' style='display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 20px;'>";
echo "<h3>🗑️ Deleted Files</h3>";
echo "<span class='close' onclick='closeWorkingModal()' style='color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer;'>&times;</span>";
echo "</div>";
echo "<div class='modal-body'>";
echo "<div id='workingDeletedFilesList' class='files-list'>";
echo "<div style='text-align: center; padding: 20px; color: #666;'><i class='fas fa-spinner fa-spin' style='font-size: 24px; margin-bottom: 10px;'></i><p>Loading deleted files...</p></div>";
echo "</div>";
echo "<div id='workingNoDeletedFiles' style='display: none;'>";
echo "<p style='text-align: center; color: #666;'>No deleted files found.</p>";
echo "</div>";
echo "</div>";
echo "<div class='form-actions' style='text-align: right; margin-top: 20px;'>";
echo "<button type='button' class='btn btn-secondary' onclick='closeWorkingModal()'>Close</button>";
echo "</div>";
echo "</div>";
echo "</div>";

// Let's also check what's in the database
echo "<h2>🔍 DATABASE CHECK:</h2>";
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM files WHERE user_id = ? AND deleted = 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $deletedCount = $result->fetch_assoc()['count'];
    
    echo "<p style='color: green;'>✅ Database connection working</p>";
    echo "<p><strong>Total deleted files in database:</strong> {$deletedCount}</p>";
    
    if ($deletedCount > 0) {
        echo "<p style='color: blue;'>📁 Found {$deletedCount} deleted files</p>";
        
        // Show the deleted files
        $stmt = $conn->prepare("SELECT id, filename, description, rows_count, columns_count, created_at, updated_at, deleted_at FROM files WHERE user_id = ? AND deleted = 1 ORDER BY deleted_at DESC");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $deletedFiles = $stmt->get_result();
        
        echo "<h3>📋 Deleted Files:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; background: white;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Filename</th><th>Description</th><th>Rows</th><th>Columns</th><th>Deleted At</th><th>Actions</th></tr>";
        
        while ($file = $deletedFiles->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$file['id']}</td>";
            echo "<td><strong>{$file['filename']}</strong></td>";
            echo "<td>{$file['description']}</td>";
            echo "<td>{$file['rows_count']}</td>";
            echo "<td>{$file['columns_count']}</td>";
            echo "<td>{$file['deleted_at']}</td>";
            echo "<td>";
            echo "<button onclick='testRecoverFile({$file['id']})' style='background: #28a745; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;'>Recover</button>";
            echo "<button onclick='testPermanentDelete({$file['id']})' style='background: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;'>Delete Forever</button>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No deleted files found in database</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

?>

<script>
// Test function to check if the button is working
function testShowDeletedFiles() {
    const resultDiv = document.getElementById('testResult');
    resultDiv.style.display = 'block';
    resultDiv.innerHTML = '<p style="color: blue;">🧪 Testing deleted files button...</p>';
    
    try {
        // Check if the function exists
        if (typeof showDeletedFiles === 'function') {
            resultDiv.innerHTML = '<p style="color: green;">✅ showDeletedFiles function found! Calling it...</p>';
            showDeletedFiles();
        } else {
            resultDiv.innerHTML = '<p style="color: red;">❌ showDeletedFiles function NOT found!</p>';
            resultDiv.innerHTML += '<p>This means the JavaScript is not loading properly.</p>';
        }
    } catch (error) {
        resultDiv.innerHTML = '<p style="color: red;">❌ Error: ' + error.message + '</p>';
    }
}

// Working modal functions
function showWorkingDeletedFiles() {
    const modal = document.getElementById('workingDeletedFilesModal');
    if (modal) {
        modal.style.display = 'block';
        loadWorkingDeletedFiles();
    }
}

function closeWorkingModal() {
    const modal = document.getElementById('workingDeletedFilesModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function loadWorkingDeletedFiles() {
    const deletedFilesList = document.getElementById('workingDeletedFilesList');
    const noDeletedFiles = document.getElementById('workingNoDeletedFiles');
    
    if (!deletedFilesList) return;
    
    // Show loading state
    deletedFilesList.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;"><i class="fas fa-spinner fa-spin" style="font-size: 24px; margin-bottom: 10px;"></i><p>Loading deleted files...</p></div>';
    if (noDeletedFiles) noDeletedFiles.style.display = 'none';
    
    // Make API call to get deleted files
    fetch('api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'get_deleted_files'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.files && data.files.length > 0) {
            // Create table for deleted files
            let tableHTML = '<table style="width: 100%; border-collapse: collapse; margin-top: 10px;">';
            tableHTML += '<thead><tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">';
            tableHTML += '<th style="padding: 12px 16px; text-align: left; font-weight: bold; color: #495057; border-bottom: 1px solid #dee2e6;">File Name</th>';
            tableHTML += '<th style="padding: 12px 16px; text-align: left; font-weight: bold; color: #495057; border-bottom: 1px solid #dee2e6;">Description</th>';
            tableHTML += '<th style="padding: 12px 16px; text-align: left; font-weight: bold; color: #495057; border-bottom: 1px solid #dee2e6;">Deleted Date</th>';
            tableHTML += '<th style="padding: 12px 16px; text-align: left; font-weight: bold; color: #495057; border-bottom: 1px solid #dee2e6;">Actions</th>';
            tableHTML += '</tr></thead><tbody>';
            
            data.files.forEach((file, index) => {
                const rowColor = index % 2 === 0 ? '#ffffff' : '#f8f9fa';
                const deletedDate = file.deleted_at ? new Date(file.deleted_at).toLocaleDateString() : '-';
                
                tableHTML += `<tr style="background: ${rowColor}; border-bottom: 1px solid #dee2e6;">`;
                tableHTML += `<td style="padding: 12px 16px; font-weight: 500; color: #2c3e50;">${file.filename}</td>`;
                tableHTML += `<td style="padding: 12px 16px; color: #6c757d;">${file.description || '-'}</td>`;
                tableHTML += `<td style="padding: 12px 16px; color: #6c757d; font-size: 14px;">${deletedDate}</td>`;
                tableHTML += `<td style="padding: 12px 16px; text-align: center;">`;
                tableHTML += `<button onclick="testRecoverFile(${file.id})" style="background: #28a745; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;">Recover</button>`;
                tableHTML += `<button onclick="testPermanentDelete(${file.id})" style="background: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 3px; margin: 2px;">Delete Forever</button>`;
                tableHTML += `</td></tr>`;
            });
            
            tableHTML += '</tbody></table>';
            
            // Add summary
            tableHTML += `<div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; border: 1px solid #bbdefb;">`;
            tableHTML += `<strong>Total deleted files: ${data.files.length}</strong>`;
            tableHTML += `</div>`;
            
            deletedFilesList.innerHTML = tableHTML;
        } else {
            if (noDeletedFiles) {
                noDeletedFiles.style.display = 'block';
                deletedFilesList.innerHTML = '';
            }
        }
    })
    .catch(error => {
        console.error('Error loading deleted files:', error);
        deletedFilesList.innerHTML = '<div style="text-align: center; padding: 20px; color: #dc3545;"><i class="fas fa-exclamation-triangle" style="font-size: 24px; margin-bottom: 10px;"></i><p>Error loading deleted files: ' + error.message + '</p></div>';
    });
}

// Test functions for recover and delete
function testRecoverFile(fileId) {
    if (confirm('Are you sure you want to recover this file?')) {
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
                alert('✅ File recovered successfully! Refreshing page...');
                location.reload();
            } else {
                alert('❌ Error recovering file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Error recovering file: ' + error.message);
        });
    }
}

function testPermanentDelete(fileId) {
    if (confirm('Are you sure you want to permanently delete this file? This action CANNOT be undone!')) {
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
                alert('✅ File permanently deleted! Refreshing page...');
                location.reload();
            } else {
                alert('❌ Error deleting file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Error deleting file: ' + error.message);
        });
    }
}

// Make functions globally available
window.showWorkingDeletedFiles = showWorkingDeletedFiles;
window.closeWorkingModal = closeWorkingModal;
window.testRecoverFile = testRecoverFile;
window.testPermanentDelete = testPermanentDelete;

// Test if the original functions are available
window.addEventListener('load', function() {
    console.log('Page loaded, checking functions...');
    
    if (typeof showDeletedFiles === 'function') {
        console.log('✅ showDeletedFiles function is available');
    } else {
        console.log('❌ showDeletedFiles function is NOT available');
    }
    
    if (typeof loadDeletedFiles === 'function') {
        console.log('✅ loadDeletedFiles function is available');
    } else {
        console.log('❌ loadDeletedFiles function is NOT available');
    }
});
</script>

<div style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px;">
    <h3>🔧 HOW TO FIX THE DELETED FILES BUTTON:</h3>
    <ol>
        <li><strong>Click the test button above</strong> to see what's happening</li>
        <li><strong>If it shows errors</strong>, the JavaScript is not loading properly</li>
        <li><strong>Use the working modal below</strong> as a backup solution</li>
        <li><strong>Check the browser console</strong> for JavaScript errors</li>
    </ol>
</div>

<div style="margin-top: 20px; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px;">
    <h3>✅ WORKING SOLUTION:</h3>
    <p>If the original button doesn't work, use this working version:</p>
    <button onclick='showWorkingDeletedFiles()' style='background: #28a745; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 18px; margin: 20px;'>🗑️ View Deleted Files (Working)</button>
</div>

<div style="margin-top: 20px; padding: 15px; background: #cce5ff; border: 1px solid #b3d9ff; border-radius: 8px;">
    <h3>🔍 TROUBLESHOOTING:</h3>
    <ul>
        <li><strong>JavaScript errors</strong> - Check browser console (F12)</li>
        <li><strong>Missing functions</strong> - Functions not loaded globally</li>
        <li><strong>Modal not found</strong> - HTML element missing</li>
        <li><strong>API errors</strong> - Backend issues</li>
    </ul>
</div>

