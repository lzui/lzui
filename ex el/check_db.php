<?php
require_once 'config.php';

$conn = getConnection();
$result = $conn->query('DESCRIBE cells');

echo "Cells table structure:\n";
while ($row = $result->fetch_assoc()) {
    echo "Field: {$row['Field']}, Type: {$row['Type']}\n";
}

$conn->close();
?>