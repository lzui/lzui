<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default user for demo
}

$conn = getConnection();

// Get user's deleted files
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM files WHERE user_id = ? AND deleted = 1 ORDER BY deleted_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$deleted_files = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en" charset="UTF-8">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Recycle Bin - RCU12 Trade Fair</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Professional Recycle Bin Styles */
        body {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        .recycle-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .recycle-header {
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
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0 0 8px 0;
        }
        
        .header-title p {
            color: #6c757d;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .recycle-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }
        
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
        
        .recycle-content {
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
        
        .deleted-file-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            border-left: 4px solid #e74c3c;
            transition: all 0.3s ease;
        }
        
        .deleted-file-card:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .file-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .file-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }
        
        .file-details h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 5px 0;
        }
        
        .file-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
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
        
        .empty-recycle {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-recycle i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        
        .empty-recycle h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #495057;
        }
        
        .bulk-actions {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .bulk-actions span {
            font-weight: 600;
            color: #495057;
        }
        
        @media (max-width: 768px) {
            .recycle-container { padding: 15px; }
            .recycle-header { padding: 20px; border-radius: 15px; }
            .header-content { flex-direction: column; text-align: center; }
            .header-title h1 { font-size: 2rem; }
            .recycle-stats { grid-template-columns: 1fr; }
            .file-header { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>
    <div class="recycle-container">
        <header class="recycle-header">
            <div class="header-content">
                <div class="header-title">
                    <h1><i class="fas fa-recycle"></i> Professional Recycle Bin</h1>
                    <p>Safely manage and restore your deleted reports</p>
                </div>
                <div class="header-actions">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </header>

        <?php
        // Get statistics
        $total_deleted = $deleted_files->num_rows;
        $stmt = $conn->prepare("SELECT COUNT(*) as old_count FROM files WHERE user_id = ? AND deleted = 1 AND deleted_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $old_count = $stmt->get_result()->fetch_assoc()['old_count'];
        ?>

        <div class="recycle-stats">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-trash"></i></div>
                <h3 class="stat-number"><?= $total_deleted ?></h3>
                <p class="stat-label">Total Deleted</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <h3 class="stat-number"><?= $old_count ?></h3>
                <p class="stat-label">Older than 30 days</p>
            </div>
        </div>

        <div class="recycle-content">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-trash"></i> Deleted Reports</h2>
                <?php if ($total_deleted > 0): ?>
                    <div class="bulk-actions">
                        <span>Bulk Actions:</span>
                        <button class="btn btn-sm btn-success" onclick="restoreAll()">
                            <i class="fas fa-undo"></i> Restore All
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteAllPermanent()">
                            <i class="fas fa-trash-alt"></i> Delete All Permanently
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($total_deleted > 0): ?>
                <?php $deleted_files->data_seek(0); // Reset pointer ?>
                <?php while ($file = $deleted_files->fetch_assoc()): ?>
                    <div class="deleted-file-card" data-file-id="<?= $file['id'] ?>">
                        <div class="file-header">
                            <div class="file-icon">
                                <i class="fas fa-trash-alt"></i>
                            </div>
                            <div class="file-details">
                                <h3><?= htmlspecialchars($file['filename']) ?></h3>
                                <div class="file-meta">
                                    <span><i class="fas fa-table"></i> <?= $file['rows_count'] ?> rows × <?= $file['columns_count'] ?> columns</span>
                                    <span><i class="fas fa-calendar-times"></i> Deleted <?= date('M j, Y g:i A', strtotime($file['deleted_at'])) ?></span>
                                    <span><i class="fas fa-clock"></i> Created <?= date('M j, Y', strtotime($file['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="file-actions">
                                                     <button class="btn btn-success btn-sm" onclick="recoverFile(<?= $file['id'] ?>)">
                             <i class="fas fa-undo"></i> Restore
                         </button>
                         <button class="btn btn-danger btn-sm" onclick="permanentlyDeleteFile(<?= $file['id'] ?>)">
                             <i class="fas fa-trash-alt"></i> Delete Permanently
                         </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-recycle">
                    <i class="fas fa-trash"></i>
                    <h3>Recycle Bin is Empty</h3>
                    <p>No deleted reports found. All your data is safe and sound!</p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            <?php endif; ?>
                        <i class="fas fa-file-alt"></i>
                        <div class="overview-text">
                            <span class="overview-number"><?= $deleted_files->num_rows ?></span>
                            <span class="overview-label">Files in Recycle Bin</span>
                        </div>
                    </div>
                    <div class="overview-item">
                        <i class="fas fa-clock"></i>
                        <div class="overview-text">
                            <span class="overview-number">30</span>
                            <span class="overview-label">Days Retention</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="deleted-files-section">
                <div id="deletedFilesContainer">
                    <?php if ($deleted_files->num_rows > 0): ?>
                        <?php while ($file = $deleted_files->fetch_assoc()): ?>
                            <div class="deleted-file-card" data-file-id="<?= $file['id'] ?>">
                                <div class="deleted-file-info">
                                    <h3><i class="fas fa-file-excel"></i> <?= htmlspecialchars($file['filename']) ?></h3>
                                    <p><strong>Description:</strong> <?= htmlspecialchars($file['description'] ?: 'No description') ?></p>
                                    <p><strong>Size:</strong> <?= $file['rows_count'] ?> rows × <?= $file['columns_count'] ?> columns</p>
                                    <p><strong>Created:</strong> <?= date('M j, Y g:i A', strtotime($file['created_at'])) ?></p>
                                    <p><strong>Deleted:</strong> <?= date('M j, Y g:i A', strtotime($file['deleted_at'])) ?></p>
                                </div>
                                <div class="deleted-file-actions">
                                    <button class="btn-recover" onclick="recoverFile(<?= $file['id'] ?>)">
                                        <i class="fas fa-undo"></i> Recover File
                                    </button>
                                    <button class="btn-permanent-delete" onclick="permanentlyDeleteFile(<?= $file['id'] ?>)">
                                        <i class="fas fa-trash-alt"></i> Delete Permanently
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-deleted">
                            <i class="fas fa-trash-alt"></i>
                            <h3>No deleted files</h3>
                            <p>Your recycle bin is empty. Deleted files will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Recover a deleted file
        function recoverFile(fileId) {
            if (!confirm('Are you sure you want to recover this file?')) {
                return;
            }
            
            fetch('api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'restore_file',
                    file_id: fileId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File recovered successfully!');
                    // Remove the file card from the UI
                    const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
                    if (fileCard) {
                        fileCard.remove();
                    }
                    
                    // Check if no more deleted files
                    const remainingFiles = document.querySelectorAll('.deleted-file-card');
                    if (remainingFiles.length === 0) {
                        location.reload(); // Reload to show empty state
                    }
                } else {
                    alert('Error recovering file: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error recovering file. Please try again.');
            });
        }
        
        // Permanently delete a file
        function permanentlyDeleteFile(fileId) {
            if (!confirm('Are you sure you want to PERMANENTLY delete this file? This action cannot be undone!')) {
                return;
            }
            
            if (!confirm('This will permanently delete the file and all its data. Are you absolutely sure?')) {
                return;
            }
            
            fetch('api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'permanent_delete',
                    file_id: fileId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File permanently deleted.');
                    // Remove the file card from the UI
                    const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
                    if (fileCard) {
                        fileCard.remove();
                    }
                    
                    // Check if no more deleted files
                    const remainingFiles = document.querySelectorAll('.deleted-file-card');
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

        // Bulk Actions Functions
        function restoreAll() {
            if (!confirm('Are you sure you want to restore all deleted files?')) {
                return;
            }

            const fileCards = document.querySelectorAll('.deleted-file-card[data-file-id]');
            const fileIds = Array.from(fileCards).map(card => card.dataset.fileId).filter(id => id);

            if (fileIds.length === 0) {
                alert('No files to restore.');
                return;
            }

            Promise.all(fileIds.map(fileId => 
                fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'restore_file',
                        file_id: fileId
                    })
                }).then(response => response.json())
            ))
            .then(results => {
                const successful = results.filter(r => r.success).length;
                alert(`Successfully restored ${successful} out of ${fileIds.length} files.`);
                location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error restoring files. Please try again.');
            });
        }

        function deleteAllPermanent() {
            if (!confirm('Are you sure you want to permanently delete ALL files? This action cannot be undone!')) {
                return;
            }

            const fileCards = document.querySelectorAll('.deleted-file-card[data-file-id]');
            const fileIds = Array.from(fileCards).map(card => card.dataset.fileId).filter(id => id);

            if (fileIds.length === 0) {
                alert('No files to delete.');
                return;
            }

            Promise.all(fileIds.map(fileId => 
                fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'permanent_delete',
                        file_id: fileId
                    })
                }).then(response => response.json())
            ))
            .then(results => {
                const successful = results.filter(r => r.success).length;
                alert(`Successfully deleted ${successful} out of ${fileIds.length} files permanently.`);
                location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting files. Please try again.');
            });
        }
    </script>
</body>
</html>
