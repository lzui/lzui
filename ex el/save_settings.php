<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['file_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$file_id = intval($data['file_id']);
$conn = getConnection();

try {
    // Begin transaction
    $conn->begin_transaction();
    
    // Log the incoming data for debugging
    error_log("Saving data for file_id: $file_id");
    error_log("Cells count: " . (isset($data['cells']) ? count($data['cells']) : 0));
    error_log("Columns count: " . (isset($data['columns']) ? count($data['columns']) : 0));
    
    // Handle cell data saving
    if (isset($data['cells'])) {
        // Use UPSERT (INSERT ... ON DUPLICATE KEY UPDATE) to avoid duplicate key errors
        $upsertStmt = $conn->prepare("
            INSERT INTO cells (file_id, row_index, col_index, cell_value, cell_color, cell_bold, cell_italic, cell_underline, is_merged, merge_info, is_cleared) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                cell_value = VALUES(cell_value),
                cell_color = VALUES(cell_color),
                cell_bold = VALUES(cell_bold),
                cell_italic = VALUES(cell_italic),
                cell_underline = VALUES(cell_underline),
                is_merged = VALUES(is_merged),
                merge_info = VALUES(merge_info),
                is_cleared = VALUES(is_cleared)
        ");
        
        foreach ($data['cells'] as $cell) {
            $row_index = intval($cell['row_index']);
            $col_index = intval($cell['col_index']);
            $cell_value = $cell['cell_value'];
            $cell_color = isset($cell['cell_color']) ? $cell['cell_color'] : '#FFFFFF';
            $cell_bold = isset($cell['cell_bold']) ? (int)$cell['cell_bold'] : 0;
            $cell_italic = isset($cell['cell_italic']) ? (int)$cell['cell_italic'] : 0;
            $cell_underline = isset($cell['cell_underline']) ? (int)$cell['cell_underline'] : 0;
            $is_merged = isset($cell['is_merged']) ? (int)$cell['is_merged'] : 0;
            $merge_info = isset($cell['merge_info']) ? $cell['merge_info'] : '';
            $is_cleared = isset($cell['is_cleared']) ? (int)$cell['is_cleared'] : 0;
            
            // Ensure sales and total sales values are properly saved
            if (isset($cell['cell_type']) && $cell['cell_type'] === 'total_sales') {
                // For total sales cells, ensure the value is numeric and formatted
                if (is_numeric($cell_value)) {
                    $cell_value = number_format((float)$cell_value, 2, '.', '');
                }
            } elseif (isset($cell['cell_type']) && $cell['cell_type'] === 'number') {
                // For number cells, ensure proper numeric formatting
                if (is_numeric($cell_value)) {
                    $cell_value = (float)$cell_value;
                }
            }
            
            $upsertStmt->bind_param("iiissiiissi", $file_id, $row_index, $col_index, $cell_value, $cell_color, $cell_bold, $cell_italic, $cell_underline, $is_merged, $merge_info, $is_cleared);
            if (!$upsertStmt->execute()) {
                throw new Exception("Failed to save cell data: " . $upsertStmt->error);
            }
        }
        
        // Clean up any orphaned cells that are no longer in the current table structure
        if (isset($data['table_structure'])) {
            $rows_count = intval($data['table_structure']['rows_count']);
            $columns_count = intval($data['table_structure']['columns_count']);
            
            // Delete cells that are outside the current table bounds
            $cleanupStmt = $conn->prepare("DELETE FROM cells WHERE file_id = ? AND (row_index >= ? OR col_index >= ?)");
            $cleanupStmt->bind_param("iii", $file_id, $rows_count, $columns_count);
            $cleanupStmt->execute();
            
            $deletedCells = $cleanupStmt->affected_rows;
            error_log("Cleaned up $deletedCells orphaned cells for file_id: $file_id");
        }
    }
    
    // Update table structure if provided
    if (isset($data['table_structure'])) {
        $rows_count = intval($data['table_structure']['rows_count']);
        $columns_count = intval($data['table_structure']['columns_count']);
        
        $updateStructureStmt = $conn->prepare("UPDATE files SET rows_count = ?, columns_count = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $updateStructureStmt->bind_param("iii", $rows_count, $columns_count, $file_id);
        $updateStructureStmt->execute();
    }
    
            // Handle column settings saving
        if (isset($data['columns'])) {
            // Use UPSERT for columns as well
            $upsertColStmt = $conn->prepare("
                INSERT INTO columns (file_id, col_index, column_name, column_type, column_width) 
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    column_name = VALUES(column_name),
                    column_type = VALUES(column_type),
                    column_width = VALUES(column_width)
            ");
            
            foreach ($data['columns'] as $column) {
                $col_index = intval($column['col_index']);
                $column_name = $column['column_name'];
                $column_type = $column['column_type'] ?? 'text'; // Default to text if not specified
                $column_width = isset($column['column_width']) ? intval($column['column_width']) : 150; // Default width
                
                $upsertColStmt->bind_param("iissi", $file_id, $col_index, $column_name, $column_type, $column_width);
                if (!$upsertColStmt->execute()) {
                    throw new Exception("Failed to save column settings: " . $upsertColStmt->error);
                }
            }
        
        // Clean up any orphaned columns that are no longer in the current table structure
        if (isset($data['table_structure'])) {
            $columns_count = intval($data['table_structure']['columns_count']);
            
            // Delete columns that are outside the current table bounds
            $cleanupColStmt = $conn->prepare("DELETE FROM columns WHERE file_id = ? AND col_index >= ?");
            $cleanupColStmt->bind_param("ii", $file_id, $columns_count);
            $cleanupColStmt->execute();
            
            $deletedColumns = $cleanupColStmt->affected_rows;
            error_log("Cleaned up $deletedColumns orphaned columns for file_id: $file_id");
        }
    }
    
    // Handle file info saving (filename and description)
    if (isset($data['filename']) && isset($data['description'])) {
        $updateFileStmt = $conn->prepare("UPDATE files SET filename = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $updateFileStmt->bind_param("ssi", $data['filename'], $data['description'], $file_id);
        $updateFileStmt->execute();
    }
    
    // Commit transaction
    $conn->commit();
    
    error_log("Successfully saved data for file_id: $file_id");
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    error_log("Error saving data for file_id: $file_id - " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}