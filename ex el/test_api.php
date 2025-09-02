<?php
session_start();
require_once 'config.php';

// Set a default user ID for testing
$_SESSION['user_id'] = 1;

echo "<h1>API Endpoint Test</h1>";

// Test the API endpoint directly
echo "<h2>Testing get_deleted_files API</h2>";
echo "<button onclick='testAPI()'>Test API</button>";
echo "<div id='apiResult'></div>";

// Also show the raw database query
echo "<h2>Direct Database Query</h2>";
$conn = getConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id, filename, description, deleted, deleted_at FROM files WHERE user_id = ? AND deleted = 1 ORDER BY deleted_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<p>Query executed. Found " . $result->num_rows . " deleted files.</p>";

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Filename</th><th>Description</th><th>Deleted</th><th>Deleted At</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>{$row['description']}</td>";
        echo "<td>{$row['deleted']}</td>";
        echo "<td>{$row['deleted_at']}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No deleted files found in database.</p>";
}

?>

<script>
function testAPI() {
    console.log('Testing API...');
    
    fetch('api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'get_deleted_files'
        })
    })
    .then(response => {
        console.log('Response received:', response);
        return response.json();
    })
    .then(data => {
        console.log('Data received:', data);
        document.getElementById('apiResult').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('apiResult').innerHTML = '<p style="color: red;">Error: ' + error.message + '</p>';
    });
}
</script>
