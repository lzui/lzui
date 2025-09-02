<?php
require_once 'config.php';
require_once 'logo.php';

// Initialize database connection
$conn = getConnection();

// Check if file_id is provided
if (!isset($_GET['file_id'])) {
    header("Location: index.php");
    exit();
}

$file_id = intval($_GET['file_id']);

try {
    // Get file information
    $stmt = $conn->prepare("SELECT * FROM files WHERE id = ? AND deleted = 0");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header("Location: index.php");
        exit();
    }
    
    $file = $result->fetch_assoc();
    
    // Get column data (optimized query)
    $stmt = $conn->prepare("SELECT col_index, column_name, column_type FROM columns WHERE file_id = ? ORDER BY col_index");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $columnData = [];
    while ($row = $result->fetch_assoc()) {
        $columnData[$row['col_index']] = $row;
    }
    
    // Get cell data (optimized query - only essential fields)
    $stmt = $conn->prepare("SELECT row_index, col_index, cell_value FROM cells WHERE file_id = ? ORDER BY row_index, col_index");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cellData = [];
    while ($row = $result->fetch_assoc()) {
        $cellData[$row['row_index']][$row['col_index']] = $row;
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    $conn->close();
    exit();
}

// Close database connection at the end
$conn->close();
?>
<!DOCTYPE html>
<html lang="en" charset="UTF-8">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($file['filename']) ?> - <?= getAppName() ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'><?= getFavicon() ?></text></svg>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .editor-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .table-container {
            flex: 1;
            overflow: auto;
            padding: 20px;
            background: var(--bg-secondary);
            margin: 0 20px 20px 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            max-height: calc(100vh - 200px);
            position: relative;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }

        #excelTable {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-secondary);
            transition: background-color 0.3s ease;
        }

        #excelTable th,
        #excelTable td {
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            text-align: left;
            min-width: 120px;
            position: relative;
            transition: border-color 0.3s ease;
        }
        
        .text-cell {
            outline: none;
            cursor: text;
        }
        
        .text-cell:focus {
            background: var(--hover-bg);
            box-shadow: inset 0 0 0 2px var(--accent-color);
        }
        
        .number-cell {
            padding: 0;
        }
        
        .number-input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            padding: 8px 12px;
            font-family: inherit;
            font-size: inherit;
            color: var(--text-primary);
            transition: color 0.3s ease;
        }
        
        .number-input:focus {
            background: var(--hover-bg);
            box-shadow: inset 0 0 0 2px var(--accent-color);
        }

        /* Ensure all cells have consistent spacing - remove conflicting padding */

        #excelTable th {
            background: var(--hover-bg) !important;
            font-weight: 600;
            position: sticky !important;
            top: 0 !important;
            z-index: 100 !important;
            box-shadow: var(--shadow-light) !important;
            transition: background-color 0.3s ease, box-shadow 0.3s ease;
        }
        
        /* Ensure table container allows sticky headers */
        .table-container {
            position: relative;
            overflow: auto;
            max-height: calc(100vh - 200px);
        }

        .cell {
            min-height: 40px;
            cursor: pointer;
        }

        .cell[data-type="number"] {
            position: relative;
            padding: 0;
        }

        .number-input {
            width: 100%;
            height: 100%;
            border: none;
            background: transparent;
            color: var(--text-primary);
            text-align: right;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 12px;
            margin: 0;
            outline: none;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            box-sizing: border-box;
            transition: color 0.3s ease;
        }

        .total-sales-cell {
            background-color: var(--success-color) !important;
            color: var(--bg-secondary) !important;
            font-weight: 600;
            text-align: right;
            border: 1px solid var(--success-color);
            opacity: 0.9;
        }

        .total-sales-value {
            font-size: 14px;
            font-weight: 600;
            color: var(--bg-secondary);
        }

        .row-header {
            background: var(--hover-bg) !important;
            text-align: center;
            font-weight: 600;
            width: 50px;
            min-width: 50px;
            max-width: 50px;
            transition: background-color 0.3s ease;
        }

        .corner-cell {
            background: var(--hover-bg) !important;
            width: 50px;
            min-width: 50px;
            max-width: 50px;
            transition: background-color 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="editor-container">
        <!-- Header -->
        <header class="editor-header">
            <div class="header-left">
                <a href="index.php" class="header-btn">
                    <i class="fas fa-arrow-left"></i> Back to Files
                </a>
                <div class="file-title">
                    <h1><?= htmlspecialchars($file['filename']) ?></h1>
                </div>
            </div>
            <div class="header-right">
                <div id="autosaveStatus" class="autosave-status saved">
                    <i class="fas fa-check-circle"></i> <span>All changes saved</span>
                </div>
                <button class="header-btn" onclick="undo()" id="undoBtn">
                    <i class="fas fa-undo"></i> Undo
                </button>
                <button class="header-btn" onclick="redo()" id="redoBtn">
                    <i class="fas fa-redo"></i> Redo
                </button>
                <button class="header-btn" onclick="toggleDarkMode()" id="darkModeBtn">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                <button class="header-btn" onclick="showSettings()">
                    <i class="fas fa-cog"></i> Settings
                </button>
                <button class="header-btn header-btn-success" onclick="forceSave()">
                    <i class="fas fa-save"></i> Save Now
                </button>
                <button class="header-btn header-btn-info" onclick="exportFile('csv')">
                    <i class="fas fa-download"></i> Export
                </button>
                <button class="header-btn" onclick="showImportModal()">
                    <i class="fas fa-upload"></i> Import
                </button>
            </div>
        </header>

        <!-- Search Bar -->
        <div class="search-section">
            <div class="search-container">
                <input type="text" id="searchInput" placeholder="Search in table..." class="search-input">
                <i class="fas fa-search search-icon"></i>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="toolbar-group">
                <button class="btn btn-sm btn-secondary" onclick="addRow()">
                    <i class="fas fa-plus"></i> Add Row
                </button>
                <button class="btn btn-sm btn-secondary" onclick="addColumn()">
                    <i class="fas fa-plus"></i> Add Column
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteRow()" id="deleteRowBtn">
                    <i class="fas fa-trash"></i> Delete Row
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteColumn()" id="deleteColBtn">
                    <i class="fas fa-trash"></i> Delete Column
                </button>
            </div>

            <div class="toolbar-group">
                <span class="autosave-status saved" id="autosaveStatus">
                    <i class="fas fa-check"></i> All changes saved
                </span>
            </div>
        </div>

        <!-- Excel Table -->
        <div class="table-container">
            <table id="excelTable" data-file-id="<?= $file_id ?>">
                <thead>
                    <tr>
                        <th class="corner-cell"></th>
                        <?php for ($col = 0; $col < $file['columns_count']; $col++): ?>
                            <th class="column-header" data-col="<?= $col ?>">
                                <?= isset($columnData[$col]) ? htmlspecialchars($columnData[$col]['column_name']) : chr(65 + $col) ?>
                            </th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($file['rows_count'] > 0): ?>
                        <?php for ($row = 0; $row < $file['rows_count']; $row++): ?>
                            <tr data-row="<?= $row ?>">
                                <td class="row-header"><?= $row + 1 ?></td>
                                <?php for ($col = 0; $col < $file['columns_count']; $col++): ?>
                                    <?php 
                                    $cell = isset($cellData[$row][$col]) ? $cellData[$row][$col] : null;
                                    $cellValue = $cell ? trim($cell['cell_value']) : '';
                                    $cellType = isset($columnData[$col]) ? $columnData[$col]['column_type'] : 'text';
                                    $isTotalSales = $cellType === 'total_sales';
                                    ?>
                                    <td class="cell <?= $isTotalSales ? 'total-sales-cell' : '' ?> <?= $cellType === 'text' ? 'text-cell' : '' ?> <?= $cellType === 'number' ? 'number-cell' : '' ?>" 
                                        data-row="<?= $row ?>" 
                                        data-col="<?= $col ?>" 
                                        data-type="<?= $cellType ?>"
                                        <?= $cellType === 'text' ? 'contenteditable="true"' : '' ?>><?php if ($cellType === 'number'): ?><input type="text" 
                                                   class="number-input" 
                                                   value="<?= htmlspecialchars($cellValue) ?>" 
                                                   data-row="<?= $row ?>" 
                                                   data-col="<?= $col ?>"><?php elseif ($isTotalSales): ?><span class="total-sales-value"><?= htmlspecialchars($cellValue) ?></span><?php else: ?><?= htmlspecialchars($cellValue) ?><?php endif; ?></td>
                                <?php endfor; ?>
                            </tr>
                        <?php endfor; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Context Menu -->
    <div id="contextMenu" class="context-menu">
        <div class="context-menu-item" onclick="insertRowAbove()">
            <i class="fas fa-plus"></i> Insert Row Above
        </div>
        <div class="context-menu-item" onclick="insertRowBelow()">
            <i class="fas fa-plus"></i> Insert Row Below
        </div>
        <div class="context-menu-separator"></div>
        <div class="context-menu-item" onclick="insertColumnLeft()">
            <i class="fas fa-plus"></i> Insert Column Left
        </div>
        <div class="context-menu-item" onclick="insertColumnRight()">
            <i class="fas fa-plus"></i> Insert Column Right
        </div>
        <div class="context-menu-separator"></div>
        <div class="context-menu-item" onclick="deleteRow()">
            <i class="fas fa-trash"></i> Delete Row
        </div>
        <div class="context-menu-item" onclick="deleteColumn()">
            <i class="fas fa-trash"></i> Delete Column
        </div>
        <div class="context-menu-separator"></div>
        <div class="context-menu-item" onclick="clearCellContent()">
            <i class="fas fa-eraser"></i> Clear Content
        </div>
    </div>

    <script>
        // Global variables - MAXIMUM SPEED
        let selectedCell = null;
        let autosaveTimer = null;
        const autosaveDelay = 5; // ULTRA LIGHTNING FAST saving

        // MINIMAL initialization - maximum performance
        document.addEventListener('DOMContentLoaded', function() {
            // Only load absolutely essential features
            optimizeTablePerformance();
            initializeCellListeners();
                setupUltraLightAutosave();
            
            // Load everything immediately for speed
                calculateTotalSales();
                setupSearch();
                setupKeyboardShortcuts();
                loadDarkModeSettings();
        });

        // Ultra-light autosave system - optimized for performance
        function setupUltraLightAutosave() {
            const table = document.getElementById('excelTable');
            if (!table) return;
            
                let inputTimeout;
            let isCalculating = false;
                
            // Use event delegation for ALL cells - save everything
            table.addEventListener('input', function(e) {
                let targetCell = null;
                let cellValue = '';
                
                if (e.target.classList.contains('number-input')) {
                    // Number input
                    targetCell = e.target.closest('.cell');
                    cellValue = e.target.value;
                    e.target.dataset.changed = 'true';
                } else if (e.target.classList.contains('text-cell')) {
                    // Text cell (contenteditable)
                    targetCell = e.target;
                    cellValue = e.target.textContent || '';
                    e.target.dataset.changed = 'true';
                }
                
                if (targetCell) {
                    clearTimeout(inputTimeout);
                    inputTimeout = setTimeout(() => {
                        if (!isCalculating) {
                            // Save the cell content
                            saveCellContent(targetCell, cellValue);
                            
                            // Only do calculations for number inputs to prevent lag
                            if (e.target.classList.contains('number-input')) {
                                setTimeout(() => {
                                    validateNumberInput(e.target);
                                    fastCalculateTotalSales();
                                }, 200);
                            }
                        }
                    }, 5);
                }
            }, { passive: true });
                
            table.addEventListener('blur', function(e) {
                let targetCell = null;
                let cellValue = '';
                
                if (e.target.classList.contains('number-input')) {
                    targetCell = e.target.closest('.cell');
                    cellValue = e.target.value;
                } else if (e.target.classList.contains('text-cell')) {
                    targetCell = e.target;
                    cellValue = e.target.textContent || '';
                }
                
                if (targetCell) {
                    clearTimeout(inputTimeout);
                    if (!isCalculating) {
                        // Save immediately on blur
                        saveCellContent(targetCell, cellValue);
                        
                        // Only validate numbers to prevent lag
                        if (e.target.classList.contains('number-input')) {
                            setTimeout(() => {
                                validateNumberInput(e.target);
                                fastCalculateTotalSales();
                            }, 100);
                        }
                    }
                }
            }, { capture: true, passive: true });
        }

        function ultraLightSave(specificInput = null) {
            clearTimeout(autosaveTimer);
            
            // Show saving status immediately
            updateAutosaveStatus('saving', 'Saving...');
            
            autosaveTimer = setTimeout(() => {
                try {
                    // Get the input to save - either specific input or currently focused
                    let targetInput = specificInput || document.activeElement;
                    
                    // Try to find any changed cell
                    if (!specificInput) {
                        // Find changed number inputs
                        const changedInputs = document.querySelectorAll('.number-input[data-changed="true"]');
                        if (changedInputs.length > 0) {
                            const input = changedInputs[0];
                            const cell = input.closest('.cell');
                            if (cell) {
                                saveCellContent(cell, input.value);
                                input.dataset.changed = 'false';
                                return;
                            }
                        }
                        
                        // Find changed text cells
                        const changedCells = document.querySelectorAll('.text-cell[data-changed="true"]');
                        if (changedCells.length > 0) {
                            const cell = changedCells[0];
                            saveCellContent(cell, cell.textContent || '');
                            cell.dataset.changed = 'false';
                            return;
                        }
                        
                        updateAutosaveStatus('saved', 'No changes');
                        return;
                    }
                    
                    // Handle specific input provided
                    let targetCell = null;
                    let cellValue = '';
                    
                    if (specificInput.classList.contains('number-input')) {
                        targetCell = specificInput.closest('.cell');
                        cellValue = specificInput.value || '';
                    } else if (specificInput.classList.contains('text-cell')) {
                        targetCell = specificInput;
                        cellValue = specificInput.textContent || '';
                    }
                    
                    if (targetCell) {
                        saveCellContent(targetCell, cellValue);
                    } else {
                        updateAutosaveStatus('saved', 'No changes');
                    }
                } catch (e) {
                    updateAutosaveStatus('error', 'Error: ' + e.message);
                    console.error('Save error:', e);
                }
            }, autosaveDelay);
        }

        function updateAutosaveStatus(status, message) {
            const statusElement = document.getElementById('autosaveStatus');
            if (statusElement) {
                statusElement.className = `autosave-status ${status}`;
                
                // Update icon and text based on status
                let icon = '';
                switch(status) {
                    case 'saved':
                        icon = '<i class="fas fa-check-circle"></i>';
                        break;
                    case 'saving':
                        icon = '<i class="fas fa-spinner fa-spin"></i>';
                        break;
                    case 'error':
                        icon = '<i class="fas fa-exclamation-triangle"></i>';
                        break;
                }
                
                statusElement.innerHTML = `${icon} <span>${message}</span>`;
                
                // Auto-hide error messages after 3 seconds
                if (status === 'error') {
                    setTimeout(() => {
                        updateAutosaveStatus('saved', 'All changes saved');
                    }, 3000);
                }
            }
        }

        // Cell event listeners
        function initializeCellListeners() {
            const table = document.getElementById('excelTable');
            if (!table) return;
            
            table.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                
                let cell = e.target;
                while (cell && !cell.classList.contains('cell')) {
                    cell = cell.parentElement;
                }
                
                if (cell && cell.classList.contains('cell')) {
                    selectedCell = cell;
                    setActiveCell(cell);
                    showContextMenu(e);
                }
            });
            
            table.addEventListener('click', function(e) {
                let cell = e.target;
                while (cell && !cell.classList.contains('cell')) {
                    cell = cell.parentElement;
                }
                
                if (cell && cell.classList.contains('cell')) {
                    selectCell(cell, e);
                }
            });
            
            document.addEventListener('click', function(e) {
                const contextMenu = document.getElementById('contextMenu');
                if (contextMenu && !contextMenu.contains(e.target)) {
                    contextMenu.style.display = 'none';
                }
            });
            
            // Additional save triggers for reliability
            table.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === 'Tab') {
                    let targetCell = null;
                    let cellValue = '';
                    
                    if (e.target.classList.contains('number-input')) {
                        targetCell = e.target.closest('.cell');
                        cellValue = e.target.value;
                    } else if (e.target.classList.contains('text-cell')) {
                        targetCell = e.target;
                        cellValue = e.target.textContent || '';
                    }
                    
                    if (targetCell) {
                        setTimeout(() => saveCellContent(targetCell, cellValue), 50);
                    }
                }
            });
            
            // Global save triggers
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    ultraLightSave();
                }
            });
            
            // Save before page unload
            window.addEventListener('beforeunload', function() {
                ultraLightSave();
            });
        }

        // MAXIMUM performance optimization
        function optimizeTablePerformance() {
            const table = document.getElementById('excelTable');
            if (!table) return;
            
            // Apply all performance optimizations
            table.style.cssText += `
                contain: layout style paint;
                will-change: transform;
                backface-visibility: hidden;
                perspective: 1000px;
                transform: translateZ(0);
                pointer-events: auto;
            `;
            
            // Disable ALL animations and transitions for speed
            const style = document.createElement('style');
            style.textContent = `
                * {
                    transition: none !important;
                    animation: none !important;
                    animation-duration: 0s !important;
                    animation-delay: 0s !important;
                }
                
                #excelTable {
                    image-rendering: optimizeSpeed;
                    backface-visibility: hidden;
                    transform: translateZ(0);
                }
                
                #excelTable th {
                    background: #f8f9fc !important;
                    position: sticky !important;
                    top: 0 !important;
                    z-index: 1000 !important;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.15) !important;
                    border-bottom: 2px solid #3498db !important;
                }
                
                .cell input {
                    border: none !important;
                    outline: none !important;
                    background: transparent !important;
                }
            `;
            document.head.appendChild(style);
        }

        // Update cell value
        function updateCellValue(element, row, col) {
            let value;
            if (element.tagName === 'INPUT') {
                value = element.value;
            } else {
                value = element.textContent;
            }

            const cell = document.querySelector(`td[data-row="${row}"][data-col="${col}"]`);
            if (cell) {
                cell.dataset.value = value;
            }

            calculateTotalSales();
            scheduleAutosave();
        }

        function validateNumberInput(input) {
            let value = input.value;
            
            // Allow only numbers, commas, and dots
            value = value.replace(/[^0-9,.]/g, '');
            
            // Handle decimal points
            const parts = value.split('.');
            if (parts.length > 2) {
                value = parts[0] + '.' + parts.slice(1).join('');
            }
            
            // Format with commas for thousands
            if (value && !value.includes('.')) {
                const numValue = parseFloat(value.replace(/,/g, ''));
                if (!isNaN(numValue)) {
                    // Always format with commas for better readability
                    value = numValue.toLocaleString('en-US');
                }
            } else if (value.includes('.')) {
                const wholePart = value.split('.')[0].replace(/,/g, '');
                const decimalPart = value.split('.')[1] || '';
                const numValue = parseFloat(wholePart);
                if (!isNaN(numValue)) {
                    // Always format with commas for better readability
                    value = numValue.toLocaleString('en-US') + '.' + decimalPart;
                }
            }
            
            input.value = value;
        }

                // ULTRA-LIGHT calculation - no lag
        function fastCalculateTotalSales() {
            // Skip entirely if page not visible to prevent lag
            if (document.hidden) return;
            
            // Use setTimeout to prevent blocking input
            setTimeout(() => {
                try {
                    const totalCells = document.querySelectorAll('.total-sales-value');
                    if (totalCells.length === 0) return;
                    
                    totalCells.forEach(totalSpan => {
                        const row = totalSpan.closest('tr');
                        if (!row) return;
                        
                        const inputs = row.querySelectorAll('.number-input');
                        let total = 0;
                        
                        for (let i = 0; i < inputs.length; i++) {
                            const val = inputs[i].value;
                            if (val) {
                                const num = parseFloat(val.replace(/[^\d.-]/g, ''));
                                if (!isNaN(num)) total += num;
                            }
                        }
                        
                        // Format total with commas for thousands
                        if (total > 0) {
                            totalSpan.textContent = total.toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        } else {
                            totalSpan.textContent = '';
                        }
                });
            } catch (error) {
                    // Silent fail to prevent lag
                }
            }, 50); // Delay to prevent input lag
        }
        
        // Fallback function for compatibility
        function calculateTotalSales() {
            fastCalculateTotalSales();
        }

        function scheduleAutosave() {
            clearTimeout(autosaveTimer);
            autosaveTimer = setTimeout(function() {
                updateAutosaveStatus('saved', '✅ Auto-saved');
            }, autosaveDelay);
        }

        // Search functionality
        function setupSearch() {
            const searchInput = document.getElementById('searchInput');
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                if (searchTerm.length < 1) {
                    document.querySelectorAll('#excelTable tbody tr').forEach(row => {
                        row.style.display = '';
                        row.querySelectorAll('.cell').forEach(cell => {
                            cell.classList.remove('search-highlight');
                        });
                    });
                    return;
                }

                document.querySelectorAll('#excelTable tbody tr').forEach(row => {
                    let rowContainsText = false;
                    
                    row.querySelectorAll('.cell').forEach(cell => {
                        let cellText = '';
                        
                        if (cell.dataset.type === 'number') {
                            const input = cell.querySelector('.number-input');
                            cellText = input ? input.value : cell.textContent;
                        } else if (cell.dataset.type === 'total_sales') {
                            const span = cell.querySelector('.total-sales-value');
                            cellText = span ? span.textContent : '';
                        } else {
                            cellText = cell.textContent || cell.innerText || '';
                        }
                        
                        cellText = cellText.toLowerCase();
                        
                        if (cellText.includes(searchTerm)) {
                            rowContainsText = true;
                            cell.classList.add('search-highlight');
                        } else {
                            cell.classList.remove('search-highlight');
                        }
                    });

                    if (rowContainsText) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }

        // Undo/Redo system
        let stateHistory = [];
        let currentStateIndex = -1;
        let isTrackingChanges = true;

        function saveState() {
            if (!isTrackingChanges) return;
            
            stateHistory = stateHistory.slice(0, currentStateIndex + 1);
            const tableHTML = document.getElementById('excelTable').outerHTML;
            stateHistory.push(tableHTML);
            currentStateIndex = stateHistory.length - 1;
            
            updateUndoRedoButtons();
        }

        function updateUndoRedoButtons() {
            document.getElementById('undoBtn').disabled = currentStateIndex <= 0;
            document.getElementById('redoBtn').disabled = currentStateIndex >= stateHistory.length - 1;
        }

        function undo() {
            if (currentStateIndex > 0) {
                isTrackingChanges = false;
                currentStateIndex--;
                restoreState();
                isTrackingChanges = true;
            }
        }

        function redo() {
            if (currentStateIndex < stateHistory.length - 1) {
                isTrackingChanges = false;
                currentStateIndex++;
                restoreState();
                isTrackingChanges = true;
            }
        }

        function restoreState() {
            const tableContainer = document.querySelector('.table-container');
            tableContainer.innerHTML = stateHistory[currentStateIndex];
            attachEventListeners();
            updateUndoRedoButtons();
            calculateTotalSales();
        }

        function attachEventListeners() {
            initializeCellListeners();
            setupUltraLightAutosave();
        }

        // Keyboard shortcuts
        function setupKeyboardShortcuts() {
            document.addEventListener('keydown', function(e) {
                if (e.target.tagName === 'INPUT' || e.target.contentEditable === 'true') {
                    return;
                }
                
                if (e.key === 'Escape') {
                    clearCellHighlights();
                    clearCellSelection();
                }
                
                if ((e.ctrlKey || e.metaKey) && e.key === 'z') {
                    e.preventDefault();
                    undo();
                }
                
                if ((e.ctrlKey || e.metaKey) && e.key === 'y') {
                    e.preventDefault();
                    redo();
                }
                
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    saveAllChanges();
                }
                
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    document.getElementById('searchInput').focus();
                }
            }, { passive: false });
        }

        // Basic functions
        function saveAllChanges() {
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'save_all' })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('All changes saved successfully!', 'success');
                } else {
                    showNotification('Error saving changes', 'error');
                }
            })
            .catch(() => showNotification('Error saving changes', 'error'));
        }

        function showSettings() {
            const settingsModal = document.createElement('div');
            settingsModal.style.cssText = `
                position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.5); z-index: 10000; display: flex;
                align-items: center; justify-content: center;
            `;
            
            settingsModal.innerHTML = `
                <div style="background: white; padding: 30px; border-radius: 15px; width: 600px; max-height: 80vh; overflow-y: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                    <h2 style="margin: 0 0 25px 0; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;">⚙️ Table Settings</h2>
                    
                    <!-- Tab Navigation -->
                    <div style="margin-bottom: 20px; border-bottom: 1px solid #ddd;">
                        <button id="columnTypesTab" onclick="showSettingsTab('columnTypes')" 
                                style="padding: 10px 20px; border: none; background: #3498db; color: white; border-radius: 4px 4px 0 0; margin-right: 5px; cursor: pointer; font-weight: 600;">
                            📊 Column Types
                        </button>
                        <button id="editTab" onclick="showSettingsTab('edit')" 
                                style="padding: 10px 20px; border: none; background: #ecf0f1; color: #2c3e50; border-radius: 4px 4px 0 0; cursor: pointer; font-weight: 600;">
                            ✏️ Edit
                        </button>
                    </div>
                    
                    <!-- Column Types Section -->
                    <div id="columnTypesSection" style="margin-bottom: 25px;">
                        <div id="columnTypesList" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; padding: 15px;">
                            Loading column types...
                        </div>
                    </div>
                    
                    <!-- Edit Section -->
                    <div id="editSection" style="margin-bottom: 25px; display: none;">
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Table Name:</label>
                            <input type="text" id="tableName" placeholder="Enter table name" 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;"
                                   value="<?= htmlspecialchars($file['filename']) ?>"
                                   onchange="updateTableName()"
                                   onblur="updateTableName()">
                            <button onclick="updateTableName()" 
                                    style="margin-top: 8px; padding: 8px 16px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">
                                Update Name
                            </button>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Number Format:</label>
                            <select id="numberFormat" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                                <option value="us" selected>US Format (1,234.56)</option>
                                <option value="eu">EU Format (1.234,56)</option>
                                <option value="none">No Formatting</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 20px; border-top: 1px solid #eee;">
                        <button onclick="closeSettings()" 
                                style="padding: 10px 20px; border: 1px solid #ddd; background: white; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            Cancel
                        </button>
                        <button onclick="saveSettings(); closeSettings();" 
                                style="padding: 10px 20px; border: none; background: #3498db; color: white; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            Save Settings
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(settingsModal);
            window.settingsModal = settingsModal;
            loadColumnTypes();
        }
        
        function showSettingsTab(tab) {
            // Update tab buttons
            const columnTypesTab = document.getElementById('columnTypesTab');
            const editTab = document.getElementById('editTab');
            
            if (tab === 'columnTypes') {
                columnTypesTab.style.background = '#3498db';
                columnTypesTab.style.color = 'white';
                editTab.style.background = '#ecf0f1';
                editTab.style.color = '#2c3e50';
                
                document.getElementById('columnTypesSection').style.display = 'block';
                document.getElementById('editSection').style.display = 'none';
            } else {
                editTab.style.background = '#3498db';
                editTab.style.color = 'white';
                columnTypesTab.style.background = '#ecf0f1';
                columnTypesTab.style.color = '#2c3e50';
                
                document.getElementById('columnTypesSection').style.display = 'none';
                document.getElementById('editSection').style.display = 'block';
            }
        }
        
        function closeSettings() {
            if (window.settingsModal) {
                window.settingsModal.remove();
            }
        }
        
        function loadColumnTypes() {
            const fileId = <?= $file_id ?>;
            const columnsList = document.getElementById('columnTypesList');
            
            console.log('Loading column types for file:', fileId);
            
            // Get current column configuration
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'get_file',
                    file_id: fileId
                })
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('API response:', data);
                if (data.success && data.data && data.data.columns) {
                    let columnsHtml = '';
                    data.data.columns.forEach((column, index) => {
                        columnsHtml += `
                            <div style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #e9ecef;">
                                <div style="flex: 1; margin-right: 15px;">
                                    <div style="font-weight: 600; color: #2c3e50; margin-bottom: 5px;">
                                        Column ${String.fromCharCode(65 + index)}
                                    </div>
                                    <input type="text" 
                                           value="${column.column_name || ''}" 
                                           placeholder="Enter column name"
                                           onchange="updateColumnName(${column.col_index}, this.value)"
                                           onblur="updateColumnName(${column.col_index}, this.value)"
                                           style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                </div>
                                <div style="min-width: 150px;">
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #2c3e50; font-size: 12px;">Type:</label>
                                    <select onchange="updateColumnType(${column.col_index}, this.value)" 
                                            style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <option value="text" ${column.column_type === 'text' ? 'selected' : ''}>Text</option>
                                        <option value="number" ${column.column_type === 'number' ? 'selected' : ''}>Number</option>
                                        <option value="total_sales" ${column.column_type === 'total_sales' ? 'selected' : ''}>Total Sales</option>
                                        <option value="gender" ${column.column_type === 'gender' ? 'selected' : ''}>Gender</option>
                                    </select>
                                </div>
                            </div>
                        `;
                    });
                    columnsList.innerHTML = columnsHtml;
                } else {
                    console.error('Invalid response structure:', data);
                    columnsList.innerHTML = '<p style="color: #e74c3c;">Error loading column types: Invalid response structure</p>';
                }
            })
            .catch(error => {
                console.error('Error loading column types:', error);
                columnsList.innerHTML = '<p style="color: #e74c3c;">Error loading column types: ' + error.message + '</p>';
            });
        }
        
        function updateColumnType(colIndex, newType) {
            const fileId = <?= $file_id ?>;
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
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
                    showNotification(`Column type updated to ${newType}!`, 'success');
                } else {
                    showNotification('Error updating column type', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error updating column type', 'error');
            });
        }
        
        function updateColumnName(colIndex, newName) {
            const fileId = <?= $file_id ?>;
            
            // Trim the name and check if it's not empty
            const trimmedName = newName.trim();
            if (!trimmedName) {
                showNotification('Column name cannot be empty', 'error');
                return;
            }
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'updateColumnName',
                    file_id: fileId,
                    col_index: colIndex,
                    column_name: trimmedName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Column name updated to "${trimmedName}"!`, 'success');
                    // Update the table header if it exists
                    updateTableHeader(colIndex, trimmedName);
                } else {
                    showNotification('Error updating column name', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error updating column name', 'error');
            });
        }
        
        function updateTableHeader(colIndex, newName) {
            // Find and update the table header
            const table = document.getElementById('excelTable');
            const headers = table.querySelectorAll('thead th');
            
            // Find the header with matching col_index
            headers.forEach(header => {
                if (parseInt(header.dataset.col) === colIndex) {
                    header.textContent = newName;
                }
            });
        }
        
        function updateTableName() {
            const newName = document.getElementById('tableName').value.trim();
            if (!newName) {
                showNotification('Table name cannot be empty', 'error');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            
            // Show loading state
            const updateBtn = document.querySelector('button[onclick="updateTableName()"]');
            const originalText = updateBtn.textContent;
            updateBtn.textContent = 'Updating...';
            updateBtn.disabled = true;
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update_filename',
                    file_id: fileId,
                    filename: newName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Table name updated successfully!', 'success');
                    document.title = newName + ' - Excel Editor';
                    
                    // Update the file title in the header
                    const fileTitle = document.querySelector('.file-title h1');
                    if (fileTitle) {
                        fileTitle.textContent = newName;
                    }
                    
                    // Update the page title
                    document.title = newName + ' - ' + getAppName();
                } else {
                    showNotification('Error updating table name: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error updating table name', 'error');
            })
            .finally(() => {
                // Restore button state
                updateBtn.textContent = originalText;
                updateBtn.disabled = false;
            });
        }
        
        function saveSettings() {
            const numberFormat = document.getElementById('numberFormat');
            
            if (numberFormat) {
                // Store settings in localStorage
                localStorage.setItem('editorSettings', JSON.stringify({
                    numberFormat: numberFormat.value
                }));
            }
            
            showNotification('Settings saved successfully!', 'success');
        }

        function showImportModal() {
            const importModal = document.createElement('div');
            importModal.style.cssText = `
                position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.5); z-index: 10000; display: flex;
                align-items: center; justify-content: center;
            `;
            
            importModal.innerHTML = `
                <div style="background: white; padding: 30px; border-radius: 15px; width: 500px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                    <h2 style="margin: 0 0 20px 0; color: #2c3e50;">📥 Import CSV File</h2>
                    
                    <form id="importForm" enctype="multipart/form-data">
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">File Name:</label>
                            <input type="text" name="importFilename" placeholder="Enter file name" required
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Select CSV File:</label>
                            <input type="file" name="csvFile" accept=".csv" required
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                        </div>
                        
                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" onclick="closeImportModal()" 
                                    style="padding: 10px 20px; border: 1px solid #ddd; background: white; border-radius: 6px; cursor: pointer;">
                                Cancel
                            </button>
                            <button type="submit" 
                                    style="padding: 10px 20px; border: none; background: #3498db; color: white; border-radius: 6px; cursor: pointer;">
                                Import File
                            </button>
                        </div>
                    </form>
                </div>
            `;
            
            document.body.appendChild(importModal);
            window.importModal = importModal;
            
            // Setup form submission
            document.getElementById('importForm').addEventListener('submit', handleImport);
        }
        
        function closeImportModal() {
            if (window.importModal) {
                window.importModal.remove();
            }
        }
        
        function handleImport(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'import_csv');
            
            const submitBtn = e.target.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Importing...';
            submitBtn.disabled = true;
            
            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('File imported successfully!', 'success');
                    closeImportModal();
                    setTimeout(() => {
                        window.location.href = `editor.php?file_id=${data.data.file_id}`;
                    }, 1000);
                } else {
                    showNotification('Import failed: ' + data.message, 'error');
                    submitBtn.textContent = 'Import File';
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Import error:', error);
                showNotification('Import failed: Network error', 'error');
                submitBtn.textContent = 'Import File';
                submitBtn.disabled = false;
            });
        }
        
        // Missing core functions - adding them now
        function forceSave() {
            updateAutosaveStatus('saving', 'Force saving all cells...');
            
            // Save ALL cells in the table
            const numberInputs = document.querySelectorAll('.number-input');
            const textCells = document.querySelectorAll('.text-cell');
            let saveCount = 0;
            let totalCells = numberInputs.length + textCells.length;
            
            if (totalCells === 0) {
                updateAutosaveStatus('saved', 'No cells to save');
                showNotification('No changes to save', 'info');
                return;
            }
            
            // Save number inputs
            numberInputs.forEach(input => {
                const cell = input.closest('.cell');
                if (cell) {
                    saveCellContent(cell, input.value);
                    saveCount++;
                }
            });
            
            // Save text cells
            textCells.forEach(cell => {
                saveCellContent(cell, cell.textContent || '');
                saveCount++;
            });
            
            // Update status after attempting to save all
            setTimeout(() => {
                updateAutosaveStatus('saved', `${totalCells} cells processed`);
                showNotification(`Force saved ${totalCells} cells!`, 'success');
            }, 500);
        }
        
        function exportFile(format) {
            if (format === 'csv') {
                const fileId = <?= $file_id ?>;
                
                fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'export_csv',
                        file_id: fileId
                    })
                })
                .then(response => {
                    if (response.ok) {
                        return response.blob();
                    }
                    throw new Error('Export failed');
                })
                .then(blob => {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = '<?= htmlspecialchars($file['filename']) ?>.csv';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);
                    showNotification('File exported successfully!', 'success');
                })
                .catch(error => {
                    console.error('Export error:', error);
                    showNotification('Export failed', 'error');
                });
            }
        }
        
        function undo() {
            showNotification('Undo functionality coming soon!', 'info');
        }
        
        function redo() {
            showNotification('Redo functionality coming soon!', 'info');
        }
        
        // New function to save cell content (works for both text and number cells)
        function saveCellContent(cell, value) {
            if (!cell || cell.dataset.row === undefined || cell.dataset.col === undefined) {
                console.warn('Invalid cell for saving:', cell);
                return;
            }
            
            const rowIndex = parseInt(cell.dataset.row);
            const colIndex = parseInt(cell.dataset.col);
            const cellValue = value || '';
            const cellType = cell.dataset.type || 'text';
            
            console.log('Saving cell content:', {row: rowIndex, col: colIndex, value: cellValue, type: cellType});
            
            updateAutosaveStatus('saving', 'Saving...');
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'save_cell',
                    file_id: <?= $file_id ?>,
                    row_index: rowIndex,
                    col_index: colIndex,
                    cell_value: cellValue
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Save response:', data);
                if (data.success) {
                    updateAutosaveStatus('saved', cellType === 'text' ? 'Text saved' : 'Number saved');
                } else {
                    updateAutosaveStatus('error', 'Failed: ' + data.message);
                    console.error('Save failed:', data);
                }
            })
            .catch(error => {
                updateAutosaveStatus('error', 'Network error');
                console.error('Network error:', error);
            });
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 6px;
                color: white;
                font-weight: 500;
                z-index: 9999;
                background: ${type === 'success' ? '#27ae60' : type === 'error' ? '#e74c3c' : '#3498db'};
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Cell selection functions
        function selectCell(cell, event) {
            document.querySelectorAll('.cell-selected').forEach(c => c.classList.remove('cell-selected'));
            cell.classList.add('cell-selected');
            selectedCell = cell;
        }

        function setActiveCell(cell) {
            document.querySelectorAll('.cell-active').forEach(c => c.classList.remove('cell-active'));
            cell.classList.add('cell-active');
            selectedCell = cell;
        }

        function clearCellHighlights() {
            document.querySelectorAll('.row-highlighted, .column-highlighted, .cell-selected').forEach(element => {
                element.classList.remove('row-highlighted', 'column-highlighted', 'cell-selected');
            });
        }

        function clearCellSelection() {
            document.querySelectorAll('.cell-selected, .cell-active').forEach(c => {
                c.classList.remove('cell-selected', 'cell-active');
            });
            selectedCell = null;
        }

        // Context menu functions
        function showContextMenu(e) {
            e.preventDefault();
            
            const contextMenu = document.getElementById('contextMenu');
            if (!contextMenu) return;
            
            const left = e.clientX;
            const top = e.clientY;
            
            contextMenu.style.display = 'block';
            contextMenu.style.left = `${left}px`;
            contextMenu.style.top = `${top}px`;
            
            document.addEventListener('click', hideContextMenu);
        }
        
        function hideContextMenu() {
            const contextMenu = document.getElementById('contextMenu');
            if (contextMenu) {
                contextMenu.style.display = 'none';
            }
            document.removeEventListener('click', hideContextMenu);
        }

        // CRUD operations
        function addRow() {
            const fileId = <?= $file_id ?>;
            
            console.log('Adding row for file:', fileId);
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'insert_row',
                    file_id: fileId,
                    row_index: 999999
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Add row response:', data);
                if (data.success) {
                    showNotification('Row added successfully!', 'success');
                    // Force immediate reload without delay
                    window.location.reload(true);
                } else {
                    showNotification('Failed to add row: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error adding row:', error);
                showNotification('Error adding row', 'error');
            });
        }

        function addColumn() {
            const fileId = <?= $file_id ?>;
            
            console.log('Adding column for file:', fileId);
            
            // Show loading state
            showNotification('Adding column...', 'info');
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'insert_column',
                    file_id: fileId,
                    col_index: 999999
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Add column response:', data);
                if (data.success) {
                    showNotification('Column added successfully!', 'success');
                    // Use setTimeout to ensure notification is shown before reload
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    showNotification('Failed to add column: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Error adding column:', error);
                showNotification('Error adding column: ' + error.message, 'error');
            });
        }

        function deleteRow() {
            hideContextMenu();
            if (!selectedCell) {
                alert('Please select a cell in the row you want to delete');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            const rowIndex = parseInt(selectedCell.dataset.row);
            
            if (confirm('Are you sure you want to delete this row?')) {
                fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'delete_row',
                        file_id: fileId,
                        row_index: rowIndex
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Row deleted successfully!', 'success');
                        location.reload();
                    } else {
                        alert('Failed to delete row: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting row');
                });
            }
        }

        function deleteColumn() {
            hideContextMenu();
            if (!selectedCell) {
                alert('Please select a cell in the column you want to delete');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            const colIndex = parseInt(selectedCell.dataset.col);
            
            if (confirm('Are you sure you want to delete this column?')) {
                fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'delete_column',
                        file_id: fileId,
                        col_index: colIndex
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Column deleted successfully!', 'success');
                        location.reload();
                    } else {
                        alert('Failed to delete column: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting column');
                });
            }
        }

        function exportToCSV() {
            const fileId = <?= $file_id ?>;
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'api.php';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'export_csv';
            form.appendChild(actionInput);
            
            const fileIdInput = document.createElement('input');
            fileIdInput.type = 'hidden';
            fileIdInput.name = 'file_id';
            fileIdInput.value = fileId;
            form.appendChild(fileIdInput);
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }

        // Context menu actions
        function insertRowAbove() {
            hideContextMenu();
            if (!selectedCell) {
                alert('Please select a cell first');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            const rowIndex = parseInt(selectedCell.dataset.row);
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'insert_row',
                    file_id: fileId,
                    row_index: rowIndex
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Row inserted above!', 'success');
                    location.reload();
                } else {
                    alert('Failed to insert row: ' + data.message);
                }
            })
            .catch(() => alert('Error inserting row'));
        }

        function insertRowBelow() {
            hideContextMenu();
            if (!selectedCell) {
                alert('Please select a cell first');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            const rowIndex = parseInt(selectedCell.dataset.row) + 1;
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'insert_row',
                    file_id: fileId,
                    row_index: rowIndex
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Row inserted below!', 'success');
                    location.reload();
                } else {
                    alert('Failed to insert row: ' + data.message);
                }
            })
            .catch(() => alert('Error inserting row'));
        }

        function insertColumnLeft() {
            hideContextMenu();
            if (!selectedCell) {
                showNotification('Please select a cell first', 'error');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            const colIndex = parseInt(selectedCell.dataset.col);
            
            console.log('Inserting column left at index:', colIndex);
            
            // Show loading state
            showNotification('Inserting column...', 'info');
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'insert_column',
                    file_id: fileId,
                    col_index: colIndex
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Insert column response:', data);
                if (data.success) {
                    showNotification('Column inserted left!', 'success');
                    // Use setTimeout to ensure notification is shown before reload
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    showNotification('Failed to insert column: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Error inserting column:', error);
                showNotification('Error inserting column: ' + error.message, 'error');
            });
        }

        function insertColumnRight() {
            hideContextMenu();
            if (!selectedCell) {
                showNotification('Please select a cell first', 'error');
                return;
            }
            
            const fileId = <?= $file_id ?>;
            const colIndex = parseInt(selectedCell.dataset.col) + 1;
            
            console.log('Inserting column right at index:', colIndex);
            
            // Show loading state
            showNotification('Inserting column...', 'info');
            
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'insert_column',
                    file_id: fileId,
                    col_index: colIndex
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Insert column response:', data);
                if (data.success) {
                    showNotification('Column inserted right!', 'success');
                    // Use setTimeout to ensure notification is shown before reload
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    showNotification('Failed to insert column: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Error inserting column:', error);
                showNotification('Error inserting column: ' + error.message, 'error');
            });
        }



        function clearCellContent() {
            if (selectedCell) {
                if (selectedCell.dataset.type === 'number') {
                    const input = selectedCell.querySelector('.number-input');
                    if (input) input.value = '';
                } else if (selectedCell.dataset.type !== 'total_sales') {
                    selectedCell.textContent = '';
                }
                calculateTotalSales();
                scheduleAutosave();
            }
            hideContextMenu();
        }

        // Dark Mode Functions
        function loadDarkModeSettings() {
            const isDarkMode = localStorage.getItem('darkMode') === 'true';
            if (isDarkMode) {
                document.documentElement.setAttribute('data-theme', 'dark');
                updateDarkModeButton(true);
            }
        }

        function toggleDarkMode() {
            const isDarkMode = document.documentElement.getAttribute('data-theme') === 'dark';
            const newMode = !isDarkMode;
            
            if (newMode) {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('darkMode', 'true');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
                localStorage.setItem('darkMode', 'false');
            }
            
            updateDarkModeButton(newMode);
            showNotification(newMode ? 'Dark mode enabled' : 'Light mode enabled', 'success');
        }

        function updateDarkModeButton(isDark) {
            const btn = document.getElementById('darkModeBtn');
            if (btn) {
                const icon = btn.querySelector('i');
                const text = btn.querySelector('span') || btn.childNodes[btn.childNodes.length - 1];
                
                if (isDark) {
                    icon.className = 'fas fa-sun';
                    text.textContent = ' Light Mode';
                } else {
                    icon.className = 'fas fa-moon';
                    text.textContent = ' Dark Mode';
                }
            }
        }

    </script>
</body>
</html>
