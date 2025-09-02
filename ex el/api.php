<?php
// ================================
// API for Excel-like System
// ================================

// Error handling at top
ini_set('display_errors', 0);
error_reporting(0);

// Set UTF-8 encoding to prevent Â characters
header("Content-Type: application/json; charset=UTF-8");
mb_internal_encoding("UTF-8");

// Start session
session_start();

// Load DB config
require_once "config.php";

// Assign demo user if not logged in
if (!isset($_SESSION["user_id"])) {
    $_SESSION["user_id"] = 1;
}
$user_id = $_SESSION["user_id"];

// Connect
$conn = getConnection();

// ================================
// Utility: send JSON response
// ================================
function sendResponse($success, $message, $data = null) {
    while (ob_get_level()) ob_end_clean();

    $response = [
        "success" => $success,
        "message" => $message
    ];
    if ($data !== null) $response["data"] = $data;

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK);
    exit;
}

// ================================
// Parse Input
// ================================
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Fallback for form-data
if (!$data || !is_array($data)) {
    $data = $_POST ?: [];
    if (!$data && is_string($input) && strlen($input) > 0) {
        parse_str($input, $parsed);
        if (is_array($parsed) && $parsed) $data = $parsed;
    }
}

if (empty($data) || !isset($data["action"])) {
    sendResponse(false, "Invalid request");
}

$action = $data["action"];

// ================================
// HANDLERS
// ================================

try {
    switch ($action) {
        case "create_file":
            handleCreateFile($conn, $data, $user_id);
            break;
        case "duplicate_file":
            handleDuplicateFile($conn, $data, $user_id);
            break;
        case "delete_file":
            handleDeleteFile($conn, $data, $user_id);
            break;
        case "get_deleted_files":
            handleGetDeletedFiles($conn, $user_id);
            break;
        case "recover_file":
            handleRecoverFile($conn, $data, $user_id);
            break;
        case "import_csv":
            handleImportCSV($conn, $user_id);
            break;
        case "insert_row":
            handleInsertRow($conn, $data, $user_id);
            break;
        case "insert_column":
            handleInsertColumn($conn, $data, $user_id);
            break;
        case "delete_row":
            handleDeleteRow($conn, $data, $user_id);
            break;
        case "delete_column":
            handleDeleteColumn($conn, $data, $user_id);
            break;
        case "export_csv":
            handleExportCSV($conn, $data, $user_id);
            break;
        case "restore_file":
            handleRestoreFile($conn, $data, $user_id);
            break;
        case "permanent_delete":
            handlePermanentDelete($conn, $data, $user_id);
            break;
        case "updateColumnType":
            handleUpdateColumnType($conn, $data, $user_id);
            break;
        case "updateColumnName":
            handleUpdateColumnName($conn, $data, $user_id);
            break;
        case "get_file":
            handleGetFile($conn, $data, $user_id);
            break;
        case "save_cell":
            handleSaveCell($conn, $data, $user_id);
            break;
        case "save_file":
            handleSaveFile($conn, $data, $user_id);
            break;
        case "update_filename":
            handleUpdateFilename($conn, $data, $user_id);
            break;
        default:
            sendResponse(false, "Unknown action: $action");
    }
} catch (Exception $e) {
    sendResponse(false, "Server error: " . $e->getMessage());
}

// ================================
// FUNCTIONS
// ================================

// ---- CREATE FILE
function handleCreateFile($conn, $data, $user_id) {
    if (!isset($data["filename"], $data["rows"], $data["columns"])) {
        sendResponse(false, "Missing fields");
    }

    $filename = $data["filename"];
    $desc = $data["description"] ?? "";
    $rows = intval($data["rows"]);
    $cols = intval($data["columns"]);

    $stmt = $conn->prepare("INSERT INTO files (user_id, filename, description, rows_count, columns_count, created_at, updated_at, deleted, deleted_at) 
                            VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 0, NULL)");
    $stmt->bind_param("issii", $user_id, $filename, $desc, $rows, $cols);

    if ($stmt->execute()) {
        $file_id = $conn->insert_id;
        createDefaultColumns($conn, $file_id, $cols);
        sendResponse(true, "File created", ["file_id" => $file_id]);
    } else {
        sendResponse(false, "Create failed: " . $stmt->error);
    }
}

// ---- GET FILE (for editor.js)
function handleGetFile($conn, $data, $user_id) {
    if (!isset($data["file_id"])) sendResponse(false, "Missing file_id");
    $file_id = intval($data["file_id"]);

    $stmt = $conn->prepare("SELECT * FROM files WHERE id = ? AND user_id = ? AND deleted = 0");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) sendResponse(false, "File not found");
    $file = $res->fetch_assoc();

    // Get columns
    $cols = [];
    $stmt = $conn->prepare("SELECT col_index, column_name, column_type FROM columns WHERE file_id = ? ORDER BY col_index ASC");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $cols[] = $r;

    // Get cells
    $cells = [];
    $stmt = $conn->prepare("SELECT row_index, col_index, cell_value FROM cells WHERE file_id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $cells[] = $r;

    sendResponse(true, "File loaded", ["file" => $file, "columns" => $cols, "cells" => $cells]);
}

// ---- SAVE SINGLE CELL
function handleSaveCell($conn, $data, $user_id) {
    // Check required fields (cell_value can be empty)
    if (!isset($data["file_id"], $data["row_index"], $data["col_index"])) {
        sendResponse(false, "Missing required fields: file_id, row_index, col_index");
    }
    
    $file_id = intval($data["file_id"]);
    $r = intval($data["row_index"]);
    $c = intval($data["col_index"]);
    
    // Handle cell_value - can be empty string
    $v = isset($data["cell_value"]) ? $data["cell_value"] : '';
    
    // Clean and normalize the cell value to prevent encoding issues
    if ($v !== '') {
        $v = trim($v);
        $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8'); // Remove invalid UTF-8 sequences
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v); // Remove control characters
    }
    
    // Verify file belongs to user for security
    $stmt = $conn->prepare("SELECT id FROM files WHERE id = ? AND user_id = ? AND deleted = 0");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendResponse(false, "File not found or access denied");
    }
    
    // Use REPLACE to ensure data is always saved correctly
    $stmt = $conn->prepare("REPLACE INTO cells (file_id, row_index, col_index, cell_value, updated_at) 
                            VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiis", $file_id, $r, $c, $v);
    
    if ($stmt->execute()) {
        // Update file timestamp for change tracking
        $stmt = $conn->prepare("UPDATE files SET updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        
        sendResponse(true, "Text saved successfully", [
            "file_id" => $file_id,
            "row" => $r,
            "col" => $c,
            "value" => $v,
            "length" => strlen($v)
        ]);
    } else {
        sendResponse(false, "Database error: " . $stmt->error);
    }
}

// ---- SAVE WHOLE FILE
function handleSaveFile($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["data"])) sendResponse(false, "Missing fields");
    $file_id = intval($data["file_id"]);
    $grid = $data["data"];

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("DELETE FROM cells WHERE file_id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();

        $stmt = $conn->prepare("INSERT INTO cells (file_id, row_index, col_index, cell_value) VALUES (?, ?, ?, ?)");
        foreach ($grid as $rIndex => $row) {
            foreach ($row as $cIndex => $val) {
                $stmt->bind_param("iiis", $file_id, $rIndex, $cIndex, $val);
                $stmt->execute();
            }
        }
        updateFileTimestamp($conn, $file_id);
        $conn->commit();
        sendResponse(true, "File saved");
    } catch (Exception $e) {
        $conn->rollback();
        sendResponse(false, "Save failed: " . $e->getMessage());
    }
}

// ---- OTHER HANDLERS (same as in your version, cleaned up)
function handleDuplicateFile($conn, $data, $user_id) {
    if (!isset($data["file_id"])) sendResponse(false, "Missing file_id");
    $src_id = intval($data["file_id"]);

    $stmt = $conn->prepare("SELECT filename, description, rows_count, columns_count FROM files WHERE id = ?");
    $stmt->bind_param("i", $src_id);
    $stmt->execute();
    $stmt->bind_result($f, $d, $r, $c);
    if (!$stmt->fetch()) sendResponse(false, "Source file not found");
    $stmt->close();

    $newName = $f . " (Copy)";
    $stmt = $conn->prepare("INSERT INTO files (user_id, filename, description, rows_count, columns_count, created_at, updated_at, deleted, deleted_at) 
                            VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 0, NULL)");
    $stmt->bind_param("issii", $user_id, $newName, $d, $r, $c);
    $stmt->execute();
    $new_id = $conn->insert_id;

    copyColumnSettings($conn, $src_id, $new_id);
    copyCellData($conn, $src_id, $new_id);
    sendResponse(true, "Duplicated", ["file_id" => $new_id]);
}

function handleDeleteFile($conn, $data, $user_id) {
    if (!isset($data["file_id"])) sendResponse(false, "Missing file_id");
    $file_id = intval($data["file_id"]);
    $permanent = isset($data["permanent"]) && $data["permanent"];

    if ($permanent) {
        $conn->query("DELETE FROM cells WHERE file_id = $file_id");
        $conn->query("DELETE FROM columns WHERE file_id = $file_id");
        $conn->query("DELETE FROM files WHERE id = $file_id");
        sendResponse(true, "Permanently deleted");
    } else {
        $now = date("Y-m-d H:i:s");
        $stmt = $conn->prepare("UPDATE files SET deleted = 1, deleted_at = ? WHERE id = ?");
        $stmt->bind_param("si", $now, $file_id);
        $stmt->execute();
        sendResponse(true, "Moved to trash");
    }
}

function handleGetDeletedFiles($conn, $user_id) {
    $res = $conn->query("SELECT * FROM files WHERE user_id = $user_id AND deleted = 1 ORDER BY deleted_at DESC");
    $files = [];
    while ($row = $res->fetch_assoc()) $files[] = $row;
    sendResponse(true, "Deleted files", ["files" => $files]);
}

function handleRecoverFile($conn, $data, $user_id) {
    if (!isset($data["file_id"])) sendResponse(false, "Missing file_id");
    $file_id = intval($data["file_id"]);
    $stmt = $conn->prepare("UPDATE files SET deleted = 0, deleted_at = NULL WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    sendResponse(true, "Recovered");
}

function handleImportCSV($conn, $user_id) {
    try {
        if (!isset($_FILES["csvFile"], $_POST["importFilename"])) {
            sendResponse(false, "Missing CSV file or filename");
        }
        
        $filename = trim($_POST["importFilename"]);
        if (empty($filename)) {
            sendResponse(false, "Filename cannot be empty");
        }
        
        // Check file upload errors
        if ($_FILES["csvFile"]["error"] !== UPLOAD_ERR_OK) {
            sendResponse(false, "File upload error: " . $_FILES["csvFile"]["error"]);
        }
        
        $csv = file_get_contents($_FILES["csvFile"]["tmp_name"]);
        if ($csv === false) {
            sendResponse(false, "Could not read uploaded file");
        }
        
        $lines = explode("\n", str_replace("\r", "", $csv));
        $lines = array_filter($lines, function($line) { return trim($line) !== ''; });
        
        if (count($lines) < 1) {
            sendResponse(false, "CSV file is empty or invalid");
        }

        $headers = str_getcsv($lines[0]);
        $cols = count($headers);
        $rows = count($lines) - 1;

        $conn->begin_transaction();
        
        $stmt = $conn->prepare("INSERT INTO files (user_id, filename, description, rows_count, columns_count, created_at, updated_at, deleted, deleted_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 0, NULL)");
        $desc = "Imported from CSV";
        $stmt->bind_param("issii", $user_id, $filename, $desc, $rows, $cols);
        $stmt->execute();
        $file_id = $conn->insert_id;

        createImportColumns($conn, $file_id, $headers);
        importCSVData($conn, $file_id, $lines, $headers);
        
        $conn->commit();
        sendResponse(true, "CSV imported successfully", ["file_id" => $file_id]);
    } catch (Exception $e) {
        $conn->rollback();
        sendResponse(false, "Import failed: " . $e->getMessage());
    }
}

function handleUpdateFilename($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["filename"])) {
        sendResponse(false, "Missing file_id or filename");
    }
    
    $file_id = intval($data["file_id"]);
    $filename = trim($data["filename"]);
    
    if (empty($filename)) {
        sendResponse(false, "Filename cannot be empty");
    }
    
    $stmt = $conn->prepare("UPDATE files SET filename = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sii", $filename, $file_id, $user_id);
    
    if ($stmt->execute()) {
        sendResponse(true, "Filename updated successfully");
    } else {
        sendResponse(false, "Failed to update filename: " . $stmt->error);
    }
}

function handleUpdateColumnType($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["col_index"], $data["column_type"])) sendResponse(false, "Missing fields");
    $fid = intval($data["file_id"]);
    $cIndex = intval($data["col_index"]);
    $ctype = $data["column_type"];
    $stmt = $conn->prepare("UPDATE columns SET column_type = ? WHERE file_id = ? AND col_index = ?");
    $stmt->bind_param("sii", $ctype, $fid, $cIndex);
    $stmt->execute();
    $stmt = $conn->prepare("UPDATE cells SET cell_type = ? WHERE file_id = ? AND col_index = ?");
    $stmt->bind_param("sii", $ctype, $fid, $cIndex);
    $stmt->execute();
    sendResponse(true, "Column type updated");
}

function handleUpdateColumnName($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["col_index"], $data["column_name"])) sendResponse(false, "Missing fields");
    $fid = intval($data["file_id"]);
    $cIndex = intval($data["col_index"]);
    $cname = trim($data["column_name"]);
    
    if (empty($cname)) {
        sendResponse(false, "Column name cannot be empty");
    }
    
    $stmt = $conn->prepare("UPDATE columns SET column_name = ? WHERE file_id = ? AND col_index = ?");
    $stmt->bind_param("sii", $cname, $fid, $cIndex);
    
    if ($stmt->execute()) {
        sendResponse(true, "Column name updated");
    } else {
        sendResponse(false, "Failed to update column name: " . $stmt->error);
    }
}

// ================================
// HELPERS
// ================================
function createDefaultColumns($conn, $fid, $cols) {
    $stmt = $conn->prepare("INSERT INTO columns (file_id, col_index, column_name, column_type) VALUES (?, ?, ?, ?)");
    for ($i = 0; $i < $cols; $i++) {
        $name = chr(65 + $i);
        $type = "text";
        $stmt->bind_param("iiss", $fid, $i, $name, $type);
        $stmt->execute();
    }
}

function copyColumnSettings($conn, $src, $dst) {
    $conn->query("INSERT INTO columns (file_id, col_index, column_name, column_type)
                  SELECT $dst, col_index, column_name, column_type FROM columns WHERE file_id = $src");
}

function copyCellData($conn, $src, $dst) {
    $conn->query("INSERT INTO cells (file_id, row_index, col_index, cell_value)
                  SELECT $dst, row_index, col_index, cell_value FROM cells WHERE file_id = $src");
}

function updateFileTimestamp($conn, $fid) {
    $conn->query("UPDATE files SET updated_at = NOW() WHERE id = $fid");
}

function createImportColumns($conn, $fid, $headers) {
    $stmt = $conn->prepare("INSERT INTO columns (file_id, col_index, column_name, column_type) VALUES (?, ?, ?, ?)");
    foreach ($headers as $i => $h) {
        $name = trim($h);
        $type = "text";
        $stmt->bind_param("iiss", $fid, $i, $name, $type);
        $stmt->execute();
    }
}

function importCSVData($conn, $fid, $lines, $headers) {
    // Check if cell_type column exists in cells table
    $result = $conn->query("SHOW COLUMNS FROM cells LIKE 'cell_type'");
    $has_cell_type = $result->num_rows > 0;
    
    if ($has_cell_type) {
        $stmt = $conn->prepare("INSERT INTO cells (file_id, row_index, col_index, cell_value, cell_type, updated_at) VALUES (?, ?, ?, ?, ?, NOW())");
    } else {
        $stmt = $conn->prepare("INSERT INTO cells (file_id, row_index, col_index, cell_value, updated_at) VALUES (?, ?, ?, ?, NOW())");
    }
    
    for ($r = 1; $r < count($lines); $r++) {
        if (!trim($lines[$r])) continue;
        $rowData = str_getcsv($lines[$r]);
        foreach ($headers as $c => $_) {
            $val = isset($rowData[$c]) ? trim($rowData[$c]) : "";
            
            if ($has_cell_type) {
                $type = is_numeric($val) ? "number" : "text";
                $stmt->bind_param("iiiss", $fid, $r - 1, $c, $val, $type);
            } else {
                $stmt->bind_param("iiis", $fid, $r - 1, $c, $val);
            }
            $stmt->execute();
        }
    }
}

// ================================
// NEW API FUNCTIONS FOR EDITOR
// ================================

function handleInsertRow($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["row_index"])) {
        sendResponse(false, "Missing file_id or row_index");
    }
    
    $file_id = intval($data["file_id"]);
    $row_index = intval($data["row_index"]);
    
    $conn->begin_transaction();
    try {
        // Get the maximum row index first to avoid conflicts
        $stmt = $conn->prepare("SELECT MAX(row_index) FROM cells WHERE file_id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $max_row = $result->fetch_row()[0] ?? -1;
        
        // Shift existing rows down starting from the highest row to avoid unique constraint conflicts
        for ($r = $max_row; $r >= $row_index; $r--) {
            $stmt = $conn->prepare("UPDATE cells SET row_index = ? WHERE file_id = ? AND row_index = ?");
            $new_row = $r + 1;
            $stmt->bind_param("iii", $new_row, $file_id, $r);
            $stmt->execute();
        }
        
        // Update file row count
        $stmt = $conn->prepare("UPDATE files SET rows_count = rows_count + 1, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        
        $conn->commit();
        sendResponse(true, "Row inserted");
    } catch (Exception $e) {
        $conn->rollback();
        sendResponse(false, "Failed to insert row: " . $e->getMessage());
    }
}

function handleInsertColumn($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["col_index"])) {
        sendResponse(false, "Missing file_id or col_index");
    }
    
    $file_id = intval($data["file_id"]);
    $col_index = intval($data["col_index"]);
    
    $conn->begin_transaction();
    try {
        // Get the maximum column index first to avoid conflicts
        $stmt = $conn->prepare("SELECT MAX(col_index) FROM cells WHERE file_id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $max_col = $result->fetch_row()[0] ?? -1;
        
        // Shift existing columns right starting from the highest column to avoid unique constraint conflicts
        for ($c = $max_col; $c >= $col_index; $c--) {
            $stmt = $conn->prepare("UPDATE cells SET col_index = ? WHERE file_id = ? AND col_index = ?");
            $new_col = $c + 1;
            $stmt->bind_param("iii", $new_col, $file_id, $c);
            $stmt->execute();
        }
        
        // Shift column settings starting from the highest
        $stmt = $conn->prepare("SELECT MAX(col_index) FROM columns WHERE file_id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $max_col_setting = $result->fetch_row()[0] ?? -1;
        
        for ($c = $max_col_setting; $c >= $col_index; $c--) {
            $stmt = $conn->prepare("UPDATE columns SET col_index = ? WHERE file_id = ? AND col_index = ?");
            $new_col = $c + 1;
            $stmt->bind_param("iii", $new_col, $file_id, $c);
            $stmt->execute();
        }
        
        // Add new column
        $stmt = $conn->prepare("INSERT INTO columns (file_id, col_index, column_name, column_type) VALUES (?, ?, ?, ?)");
        $col_name = chr(65 + $col_index);
        $col_type = "text";
        $stmt->bind_param("iiss", $file_id, $col_index, $col_name, $col_type);
        $stmt->execute();
        
        // Update file column count
        $stmt = $conn->prepare("UPDATE files SET columns_count = columns_count + 1, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        
        $conn->commit();
        sendResponse(true, "Column inserted");
    } catch (Exception $e) {
        $conn->rollback();
        sendResponse(false, "Failed to insert column: " . $e->getMessage());
    }
}

function handleDeleteRow($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["row_index"])) {
        sendResponse(false, "Missing file_id or row_index");
    }
    
    $file_id = intval($data["file_id"]);
    $row_index = intval($data["row_index"]);
    
    // Delete the row
    $stmt = $conn->prepare("DELETE FROM cells WHERE file_id = ? AND row_index = ?");
    $stmt->bind_param("ii", $file_id, $row_index);
    $stmt->execute();
    
    // Shift remaining rows up
    $stmt = $conn->prepare("UPDATE cells SET row_index = row_index - 1 WHERE file_id = ? AND row_index > ?");
    $stmt->bind_param("ii", $file_id, $row_index);
    $stmt->execute();
    
    // Update file row count
    $stmt = $conn->prepare("UPDATE files SET rows_count = rows_count - 1, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    
    sendResponse(true, "Row deleted");
}

function handleDeleteColumn($conn, $data, $user_id) {
    if (!isset($data["file_id"], $data["col_index"])) {
        sendResponse(false, "Missing file_id or col_index");
    }
    
    $file_id = intval($data["file_id"]);
    $col_index = intval($data["col_index"]);
    
    // Delete the column cells
    $stmt = $conn->prepare("DELETE FROM cells WHERE file_id = ? AND col_index = ?");
    $stmt->bind_param("ii", $file_id, $col_index);
    $stmt->execute();
    
    // Delete the column setting
    $stmt = $conn->prepare("DELETE FROM columns WHERE file_id = ? AND col_index = ?");
    $stmt->bind_param("ii", $file_id, $col_index);
    $stmt->execute();
    
    // Shift remaining columns left
    $stmt = $conn->prepare("UPDATE cells SET col_index = col_index - 1 WHERE file_id = ? AND col_index > ?");
    $stmt->bind_param("ii", $file_id, $col_index);
    $stmt->execute();
    
    $stmt = $conn->prepare("UPDATE columns SET col_index = col_index - 1 WHERE file_id = ? AND col_index > ?");
    $stmt->bind_param("ii", $file_id, $col_index);
    $stmt->execute();
    
    // Update file column count
    $stmt = $conn->prepare("UPDATE files SET columns_count = columns_count - 1, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    
    sendResponse(true, "Column deleted");
}

function handleExportCSV($conn, $data, $user_id) {
    if (!isset($data["file_id"])) {
        sendResponse(false, "Missing file_id");
    }
    
    $file_id = intval($data["file_id"]);
    
    // Get file info
    $stmt = $conn->prepare("SELECT filename FROM files WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    
    if (!$file) {
        sendResponse(false, "File not found");
    }
    
    // Get columns
    $stmt = $conn->prepare("SELECT col_index, column_name FROM columns WHERE file_id = ? ORDER BY col_index");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $columns = $stmt->get_result();
    
    // Get all cells including input values
    $stmt = $conn->prepare("SELECT row_index, col_index, cell_value FROM cells WHERE file_id = ? ORDER BY row_index, col_index");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $cells = $stmt->get_result();
    
    // Also get column types to handle number inputs
    $stmt = $conn->prepare("SELECT col_index, column_type FROM columns WHERE file_id = ? ORDER BY col_index");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $column_types = $stmt->get_result();
    
    $type_map = [];
    while ($col = $column_types->fetch_assoc()) {
        $type_map[$col['col_index']] = $col['column_type'];
    }
    
    // Build CSV data
    $csv_data = [];
    $max_row = 0;
    $max_col = 0;
    
    while ($cell = $cells->fetch_assoc()) {
        $row = $cell['row_index'];
        $col = $cell['col_index'];
        $value = $cell['cell_value'];
        
        // Preserve all cell values - text, numbers, everything
        if (isset($type_map[$col])) {
            $column_type = $type_map[$col];
            
            if ($column_type === 'number') {
                // For number columns, clean but preserve the number
                $value = preg_replace('/[^0-9.-]/', '', $value);
            } elseif ($column_type === 'total_sales') {
                // For total sales, keep calculated values
                $value = $value;
            } else {
                // For text and all other types, preserve exactly as entered
                $value = $value;
            }
        }
        
        $csv_data[$row][$col] = $value;
        $max_row = max($max_row, $row);
        $max_col = max($max_col, $col);
    }
    
    // Add column headers first
    $header_row = [];
    $columns->data_seek(0); // Reset result pointer
    while ($col = $columns->fetch_assoc()) {
        $header_row[$col['col_index']] = $col['column_name'];
    }
    
    // Fill missing headers
    for ($i = 0; $i <= $max_col; $i++) {
        if (!isset($header_row[$i])) {
            $header_row[$i] = chr(65 + $i); // A, B, C, etc.
        }
    }
    
    // Generate CSV with headers
    $csv_content = "";
    
    // Add header row
    $csv_content .= implode(",", array_map(function($field) {
        return '"' . str_replace('"', '""', $field) . '"';
    }, $header_row)) . "\n";
    
    // Add data rows
    for ($row = 0; $row <= $max_row; $row++) {
        $row_data = [];
        for ($col = 0; $col <= $max_col; $col++) {
            $value = isset($csv_data[$row][$col]) ? $csv_data[$row][$col] : "";
            // Ensure all values are treated as text to preserve everything
            $row_data[] = (string)$value;
        }
        $csv_content .= implode(",", array_map(function($field) {
            return '"' . str_replace('"', '""', $field) . '"';
        }, $row_data)) . "\n";
    }
    
    // Set headers for download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $file['filename'] . '.csv"');
    header('Content-Length: ' . strlen($csv_content));
    
    echo $csv_content;
    exit;
}

function handleRestoreFile($conn, $data, $user_id) {
    if (!isset($data["file_id"])) {
        sendResponse(false, "Missing file_id");
    }
    
    $file_id = intval($data["file_id"]);
    
    $stmt = $conn->prepare("UPDATE files SET deleted = 0, deleted_at = NULL WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    
    if ($stmt->execute()) {
        sendResponse(true, "File restored successfully");
    } else {
        sendResponse(false, "Failed to restore file");
    }
}

function handlePermanentDelete($conn, $data, $user_id) {
    if (!isset($data["file_id"])) {
        sendResponse(false, "Missing file_id");
    }
    
    $file_id = intval($data["file_id"]);
    
    // Delete all related data
    $conn->begin_transaction();
    try {
        // Delete cells
        $stmt = $conn->prepare("DELETE FROM cells WHERE file_id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        
        // Delete columns
        $stmt = $conn->prepare("DELETE FROM columns WHERE file_id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        
        // Delete file
        $stmt = $conn->prepare("DELETE FROM files WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $file_id, $user_id);
        $stmt->execute();
        
        $conn->commit();
        sendResponse(true, "File permanently deleted");
    } catch (Exception $e) {
        $conn->rollback();
        sendResponse(false, "Failed to delete file: " . $e->getMessage());
    }
}
?>
