<?php
session_start();
require_once 'config.php';

// Check if user is logged in (for now, we'll use a simple session)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default user for demo
}

$conn = getConnection();

// Get user's files (excluding deleted ones)
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM files WHERE user_id = ? AND deleted = 0 ORDER BY updated_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$files = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en" charset="UTF-8">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RCU12. TRADE FAIR SALES MONITORING REPORT - Professional Dashboard</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Professional Dashboard Styles */
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px 40px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .header-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0 0 8px 0;
        }
        
        .header-title h2 {
            color: #6c757d;
            font-size: 1.2rem;
            font-weight: 500;
            margin: 0;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
        }
        
        .stat-icon.files { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.recent { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-icon.deleted { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
            margin: 5px 0 0 0;
        }
        
        .files-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }
        
        .files-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }
        
        .file-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            border: 1px solid #e1e8ed;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .file-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #667eea);
            background-size: 200% 100%;
            animation: shimmer 3s linear infinite;
        }
        
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        
        .file-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.15);
        }
        
        .file-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            margin-bottom: 15px;
        }
        
        .file-info h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 8px 0;
            word-break: break-word;
        }
        
        .file-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-bottom: 20px;
        }
        
        .file-meta span {
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .file-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #495057;
        }
        
        @media (max-width: 768px) {
            .dashboard-container { padding: 15px; }
            .dashboard-header { padding: 20px; border-radius: 15px; }
            .header-content { flex-direction: column; text-align: center; }
            .header-title h1 { font-size: 2rem; }
            .dashboard-stats { grid-template-columns: 1fr; }
            .files-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <div class="header-content">
                <div class="header-title">
                    <h1><i class="fas fa-chart-line"></i> RCU12. TRADE FAIR</h1>
                    <h2> Sales Monitoring Report</h2>
                </div>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="createNewFile()">
                        <i class="fas fa-plus"></i> New Report
                    </button>
                    <button class="btn btn-success" onclick="showImportModal()">
                        <i class="fas fa-upload"></i> Import Data
                    </button>
                    <a href="deleted_files.php" class="btn btn-danger">
                        <i class="fas fa-trash-restore"></i> Recycle Bin
                    </a>
                </div>
            </div>
        </header>

        <?php
        // Get statistics
        $total_files = $files->num_rows;
        $stmt = $conn->prepare("SELECT COUNT(*) as deleted_count FROM files WHERE user_id = ? AND deleted = 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $deleted_count = $stmt->get_result()->fetch_assoc()['deleted_count'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as recent_count FROM files WHERE user_id = ? AND deleted = 0 AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $recent_count = $stmt->get_result()->fetch_assoc()['recent_count'];
        ?>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon files"><i class="fas fa-file-excel"></i></div>
                <h3 class="stat-number"><?= $total_files ?></h3>
                <p class="stat-label">Total Reports</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon recent"><i class="fas fa-clock"></i></div>
                <h3 class="stat-number"><?= $recent_count ?></h3>
                <p class="stat-label">Recent (7 days)</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon deleted"><i class="fas fa-trash"></i></div>
                <h3 class="stat-number"><?= $deleted_count ?></h3>
                <p class="stat-label">In Recycle Bin</p>
            </div>
        </div>

        <div class="files-section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-folder-open"></i> My Reports</h2>
                <div style="display: flex; gap: 10px;">
                    <input type="text" id="searchFiles" placeholder="Search reports..." style="padding: 8px 15px; border: 1px solid #ddd; border-radius: 8px; width: 250px;">
                    <button class="btn btn-sm btn-primary" onclick="filterFiles()"><i class="fas fa-search"></i></button>
                </div>
            </div>
            <div class="files-grid" id="filesGrid">
                <?php if ($files->num_rows > 0): ?>
                    <?php $files->data_seek(0); // Reset pointer ?>
                    <?php while ($file = $files->fetch_assoc()): ?>
                        <div class="file-card" data-file-id="<?= $file['id'] ?>" data-filename="<?= htmlspecialchars($file['filename']) ?>">
                            <div class="file-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="file-info">
                                <h3><?= htmlspecialchars($file['filename']) ?></h3>
                                <div class="file-meta">
                                    <span><i class="fas fa-table"></i> <?= $file['rows_count'] ?> rows × <?= $file['columns_count'] ?> columns</span>
                                    <span><i class="fas fa-clock"></i> <?= date('M j, Y g:i A', strtotime($file['updated_at'])) ?></span>
                                    <span><i class="fas fa-calendar"></i> Created <?= date('M j, Y', strtotime($file['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="file-actions">
                                <button class="btn btn-sm btn-primary" onclick="openFile(<?= $file['id'] ?>)">
                                    <i class="fas fa-edit"></i> Open
                                </button>
                                <button class="btn btn-sm btn-success" onclick="duplicateFile(<?= $file['id'] ?>, event)">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteFile(<?= $file['id'] ?>, event)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-line"></i>
                        <h3>No Reports Yet</h3>
                        <p>Create your first sales monitoring report to track your trade fair performance.</p>
                        <button class="btn btn-primary" onclick="createNewFile()">
                            <i class="fas fa-plus"></i> Create New Report
                        </button>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Create New File Modal -->
    <div id="createFileModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New File</h3>
                <span class="close" onclick="closeModal('createFileModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="createFileForm">
                    <div class="form-group">
                        <label for="filename">File Name</label>
                        <input type="text" id="filename" name="filename" required placeholder="Enter file name">
                    </div>
                    <div class="form-group">
                        <label for="description">Description (Optional)</label>
                        <textarea id="description" name="description" placeholder="Enter file description"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="rows">Number of Rows</label>
                            <input type="number" id="rows" name="rows" value="10" min="1" max="1000">
                        </div>
                        <div class="form-group">
                            <label for="columns">Number of Columns</label>
                            <input type="number" id="columns" name="columns" value="10" min="1" max="100">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('createFileModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create File</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import CSV Modal -->
    <div id="importModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Import CSV File</h3>
                <span class="close" onclick="closeModal('importModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="importForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="csvFile">Select CSV File</label>
                        <input type="file" id="csvFile" name="csvFile" accept=".csv" required>
                    </div>
                    <div class="form-group">
                        <label for="importFilename">File Name</label>
                        <input type="text" id="importFilename" name="importFilename" required placeholder="Enter file name">
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('importModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Deleted Files Modal -->
    <div id="deletedFilesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Deleted Files</h3>
                <span class="close" onclick="closeModal('deletedFilesModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div id="deletedFilesList" class="files-list">
                    <!-- Deleted files will be loaded here -->
                </div>
                <div id="noDeletedFiles" style="display: none;">
                    <p>No deleted files found.</p>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deletedFilesModal')">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Delete file function with recycle bin confirmation
        function deleteFile(fileId, event) {
            event.preventDefault();
            
            if (!confirm('Are you sure you want to delete this file?\n\nThis will move the file to the Recycle Bin where you can recover it later or delete it permanently.')) {
                return;
            }
            
            fetch('api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'delete_file',
                    file_id: fileId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File moved to Recycle Bin successfully!\n\nYou can recover it from the "Deleted Files" section.');
                    // Remove the file card from the UI
                    const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
                    if (fileCard) {
                        fileCard.remove();
                    }
                    
                    // Check if no more files
                    const remainingFiles = document.querySelectorAll('.file-card');
                    if (remainingFiles.length === 0) {
                        location.reload(); // Reload to show empty state
                    }
                } else {
                    alert('Error deleting file: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting file. Please try again.');
            });
        }
        
        // Create new file function
        function createNewFile() {
            document.getElementById('createFileModal').style.display = 'block';
        }
        
        // Open file function
        function openFile(fileId) {
            window.location.href = `editor.php?file_id=${fileId}`;
        }
        
        // Duplicate file function
        function duplicateFile(fileId, event) {
            event.preventDefault();
            
            if (!confirm('Are you sure you want to duplicate this file?')) {
                return;
            }
            
            fetch('api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'duplicate_file',
                    file_id: fileId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File duplicated successfully!');
                    location.reload(); // Reload to show the new file
                } else {
                    alert('Error duplicating file: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error duplicating file. Please try again.');
            });
        }
        
        // Show import modal
        function showImportModal() {
            document.getElementById('importModal').style.display = 'block';
        }
        
        // Close modal function
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Handle create file form submission
        document.getElementById('createFileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'create_file');
            
            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File created successfully!');
                    window.location.href = `editor.php?file_id=${data.file_id}`;
                } else {
                    alert('Error creating file: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error creating file. Please try again.');
            });
        });
        
        // Handle import form submission
        document.getElementById('importForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'import_csv');
            formData.append('preserveColumnWidths', 'false');
            
            // Show loading state
            const submitButton = e.target.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            submitButton.textContent = 'Importing...';
            submitButton.disabled = true;
            
            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('CSV imported successfully!');
                    window.location.href = `editor.php?file_id=${data.file_id}`;
                } else {
                    alert('Error importing file: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error importing file. Please try again.');
            })
            .finally(() => {
                // Reset button state
                submitButton.textContent = originalText;
                submitButton.disabled = false;
            });
        });
        
        // ==========================================
        // PROFESSIONAL SEARCH FUNCTIONALITY
        // ==========================================
        function filterFiles() {
            const searchTerm = document.getElementById('searchFiles').value.toLowerCase();
            const fileCards = document.querySelectorAll('.file-card');
            let visibleCount = 0;
            
            fileCards.forEach(card => {
                const filename = card.dataset.filename.toLowerCase();
                if (filename.includes(searchTerm)) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Show/hide empty state based on search results
            const emptyState = document.querySelector('.empty-state');
            if (visibleCount === 0 && searchTerm.trim() !== '') {
                if (!document.querySelector('.no-results')) {
                    const noResults = document.createElement('div');
                    noResults.className = 'empty-state no-results';
                    noResults.innerHTML = `
                        <i class="fas fa-search"></i>
                        <h3>No Results Found</h3>
                        <p>No reports match your search for "${searchTerm}"</p>
                        <button class="btn btn-primary" onclick="clearSearch()">
                            <i class="fas fa-times"></i> Clear Search
                        </button>
                    `;
                    document.getElementById('filesGrid').appendChild(noResults);
                }
            } else {
                const noResults = document.querySelector('.no-results');
                if (noResults) noResults.remove();
            }
        }
        
        function clearSearch() {
            document.getElementById('searchFiles').value = '';
            filterFiles();
        }
        
        // Real-time search with debouncing
        let searchTimeout;
        document.getElementById('searchFiles')?.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(filterFiles, 300);
        });
        
        // Enhanced file operations
        function openFile(fileId) {
            showNotification('📂 Opening report...', 'info');
            setTimeout(() => {
                window.location.href = `editor.php?file_id=${fileId}`;
            }, 500);
        }
        
        // Professional notification system
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = message;
            
            document.body.appendChild(notification);
            setTimeout(() => notification.classList.add('show'), 100);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Add click handlers to file cards
        document.querySelectorAll('.file-card').forEach(card => {
            card.addEventListener('click', function(e) {
                if (e.target.closest('.file-actions')) return;
                const fileId = this.dataset.fileId;
                openFile(fileId);
            });
        });
        
        console.log('🚀 Professional Dashboard System loaded successfully!');
    </script>
</body>
</html>