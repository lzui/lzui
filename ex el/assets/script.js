// Global variables
let currentFileId = null;
let undoStack = [];
let redoStack = [];
let autosaveTimer = null;
let deletedFiles = [];

// Deleted Files Management - Global Functions
function showDeletedFiles() {
    console.log('showDeletedFiles called');
    
    const modal = document.getElementById('deletedFilesModal');
    if (!modal) {
        console.error('deletedFilesModal element not found');
        return;
    }
    
    console.log('Modal found, setting display to block');
    modal.style.display = 'block';
    
    console.log('Calling loadDeletedFiles...');
    loadDeletedFiles();
}

function loadDeletedFiles() {
    console.log('loadDeletedFiles called');
    
    // Show loading state
    const deletedFilesList = document.getElementById('deletedFilesList');
    const noDeletedFiles = document.getElementById('noDeletedFiles');
    
    if (!deletedFilesList) {
        console.error('deletedFilesList element not found');
        return;
    }
    
    if (!noDeletedFiles) {
        console.error('noDeletedFiles element not found');
        return;
    }
    
    deletedFilesList.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;"><i class="fas fa-spinner fa-spin" style="font-size: 24px; margin-bottom: 10px;"></i><p>Loading deleted files...</p></div>';
    noDeletedFiles.style.display = 'none';
    
    console.log('Making API request to get deleted files...');
    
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
        console.log('API response received:', response);
        return response.json();
    })
    .then(data => {
        console.log('API data received:', data);
        
        deletedFilesList.innerHTML = '';
        
        if (data.success && data.files && data.files.length > 0) {
            console.log('Found deleted files:', data.files.length);
            deletedFiles = data.files;
            
            // Create table for deleted files
            const table = document.createElement('table');
            table.className = 'files-table';
            table.style.width = '100%';
            table.style.borderCollapse = 'collapse';
            table.style.marginTop = '10px';
            
            // Create table header
            const thead = document.createElement('thead');
            const headerRow = document.createElement('tr');
            headerRow.style.backgroundColor = '#f8f9fa';
            headerRow.style.borderBottom = '2px solid #dee2e6';
            
            ['File Name', 'Description', 'Deleted Date', 'Actions'].forEach(text => {
                const th = document.createElement('th');
                th.textContent = text;
                th.style.padding = '12px 16px';
                th.style.textAlign = 'left';
                th.style.fontWeight = 'bold';
                th.style.color = '#495057';
                th.style.borderBottom = '1px solid #dee2e6';
                headerRow.appendChild(th);
            });
            thead.appendChild(headerRow);
            table.appendChild(thead);
            
            // Create table body
            const tbody = document.createElement('tbody');
            data.files.forEach((file, index) => {
                const row = document.createElement('tr');
                row.style.backgroundColor = index % 2 === 0 ? '#ffffff' : '#f8f9fa';
                row.style.borderBottom = '1px solid #dee2e6';
                
                // File name cell
                const nameCell = document.createElement('td');
                nameCell.textContent = file.filename;
                nameCell.style.padding = '12px 16px';
                nameCell.style.fontWeight = '500';
                nameCell.style.color = '#2c3e50';
                row.appendChild(nameCell);
                
                // Description cell
                const descCell = document.createElement('td');
                descCell.textContent = file.description || '-';
                descCell.style.padding = '12px 16px';
                descCell.style.color = '#6c757d';
                row.appendChild(descCell);
                
                // Deleted date cell
                const dateCell = document.createElement('td');
                const deletedDate = file.deleted_at ? new Date(file.deleted_at).toLocaleDateString() : '-';
                dateCell.textContent = deletedDate;
                dateCell.style.padding = '12px 16px';
                dateCell.style.color = '#6c757d';
                dateCell.style.fontSize = '14px';
                row.appendChild(dateCell);
                
                // Actions cell
                const actionsCell = document.createElement('td');
                actionsCell.className = 'file-actions';
                actionsCell.style.padding = '12px 16px';
                actionsCell.style.textAlign = 'center';
                
                // Recover button
                const recoverBtn = document.createElement('button');
                recoverBtn.className = 'btn btn-success btn-sm';
                recoverBtn.innerHTML = '<i class="fas fa-trash-restore"></i> Recover';
                recoverBtn.style.marginRight = '8px';
                recoverBtn.onclick = function() { recoverFile(file.id); };
                actionsCell.appendChild(recoverBtn);
                
                // Permanent delete button
                const deleteBtn = document.createElement('button');
                deleteBtn.className = 'btn btn-danger btn-sm';
                deleteBtn.innerHTML = '<i class="fas fa-trash-alt"></i> Delete Permanently';
                deleteBtn.onclick = function() { permanentlyDeleteFile(file.id); };
                actionsCell.appendChild(deleteBtn);
                
                row.appendChild(actionsCell);
                tbody.appendChild(row);
            });
            
            table.appendChild(tbody);
            deletedFilesList.appendChild(table);
            
            // Add summary
            const summary = document.createElement('div');
            summary.style.marginTop = '20px';
            summary.style.padding = '15px';
            summary.style.backgroundColor = '#e3f2fd';
            summary.style.borderRadius = '8px';
            summary.style.border = '1px solid #bbdefb';
            summary.innerHTML = `<strong>Total deleted files: ${data.files.length}</strong>`;
            deletedFilesList.appendChild(summary);
        } else {
            console.log('No deleted files found or API returned error');
            noDeletedFiles.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error loading deleted files:', error);
        deletedFilesList.innerHTML = '<div style="text-align: center; padding: 20px; color: #dc3545;"><i class="fas fa-exclamation-triangle" style="font-size: 24px; margin-bottom: 10px;"></i><p>Error loading deleted files: ' + error.message + '</p></div>';
    });
}

function recoverFile(fileId) {
    if (confirm('Are you sure you want to recover this file?')) {
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'recover_file',
                file_id: String(fileId)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('File recovered successfully', 'success');
                // Close the modal first
                closeModal('deletedFilesModal');
                // Refresh the page to show the recovered file in the main list
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                alert('Error recovering file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error recovering file');
        });
    }
}

function permanentlyDeleteFile(fileId) {
    if (confirm('Are you sure you want to permanently delete this file? This action CANNOT be undone.')) {
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete_file',
                file_id: String(fileId),
                permanent: true
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('File permanently deleted', 'success');
                // Close the modal and refresh the page
                closeModal('deletedFilesModal');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                alert('Error deleting file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting file');
        });
    }
}

// Global modal functions
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        // Reset form if it exists within the modal
        const form = modal.querySelector('form');
        if (form) form.reset();
    } else {
        console.error(`Modal with ID ${modalId} not found`);
    }
}

// Notification function
function showNotification(message, type = 'info') {
    // Create notification container if it doesn't exist
    let container = document.getElementById('notification-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'notification-container';
        container.style.position = 'fixed';
        container.style.top = '20px';
        container.style.right = '20px';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = 'notification ' + type;
    notification.innerHTML = message;
    
    // Style the notification based on type
    notification.style.padding = '12px 20px';
    notification.style.marginBottom = '10px';
    notification.style.borderRadius = '4px';
    notification.style.boxShadow = '0 4px 8px rgba(0,0,0,0.1)';
    notification.style.fontSize = '14px';
    notification.style.fontWeight = 'bold';
    notification.style.transition = 'all 0.3s ease';
    
    // Set colors based on notification type
    switch(type) {
        case 'success':
            notification.style.backgroundColor = '#4CAF50';
            notification.style.color = 'white';
            break;
        case 'error':
            notification.style.backgroundColor = '#F44336';
            notification.style.color = 'white';
            break;
        case 'warning':
            notification.style.backgroundColor = '#FF9800';
            notification.style.color = 'white';
            break;
        case 'info':
        default:
            notification.style.backgroundColor = '#2196F3';
            notification.style.color = 'white';
            break;
    }
    
    // Add to container
    container.appendChild(notification);
    
    // Remove after 5 seconds
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => {
            container.removeChild(notification);
            // Remove container if empty
            if (container.children.length === 0) {
                document.body.removeChild(container);
            }
        }, 300);
    }, 5000);
}

// File Management Functions
function createNewFile() {
    const modal = document.getElementById('createFileModal');
    if (modal) {
        modal.style.display = 'block';
        // Reset form if it exists
        const form = document.getElementById('createFileForm');
        if (form) form.reset();
    } else {
        console.error('Create file modal not found');
        alert('Error: Could not open the create file form');
    }
}

function showImportModal() {
    document.getElementById('importModal').style.display = 'block';
}

function openFile(fileId) {
    window.location.href = `editor.php?file_id=${fileId}`;
}

function duplicateFile(fileId, event) {
    if (confirm('Are you sure you want to duplicate this file?')) {
        // Disable the button to prevent multiple clicks
        let button;
        if (event && event.target) {
            button = event.target.closest('button');
        } else {
            button = document.querySelector(`button[onclick*="duplicateFile(${fileId})"]`);
        }
        if (button) button.disabled = true;
        
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'duplicate_file',
                file_id: String(fileId)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('File duplicated successfully', 'success');
                location.reload();
            } else {
                alert('Error duplicating file: ' + data.message);
                if (button) button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error duplicating file');
            if (button) button.disabled = false;
        });
    }
}

function deleteFile(fileId, event) {
    if (confirm('Are you sure you want to delete this file? It will be moved to trash and can be recovered later.')) {
        // Disable the button to prevent multiple clicks
        let button;
        if (event && event.target) {
            button = event.target.closest('button');
        } else {
            button = document.querySelector(`button[onclick*="deleteFile(${fileId})"]`);
        }
        if (button) button.disabled = true;
        
        fetch('api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete_file',
                file_id: String(fileId)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('File moved to trash successfully', 'success');
                location.reload();
            } else {
                // Check for specific error messages
                if (data.message.includes('already in trash')) {
                    showNotification(data.message, 'info');
                    // Show the deleted files modal
                    showDeletedFiles();
                } else {
                    showNotification('Error: ' + data.message, 'error');
                }
                if (button) button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error deleting file', 'error');
            if (button) button.disabled = false;
        });
    }
}

// Form handling
document.addEventListener('DOMContentLoaded', function() {
    // Create file form
    const createFileForm = document.getElementById('createFileForm');
    if (createFileForm) {
        createFileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Disable submit button to prevent multiple submissions
            const submitButton = createFileForm.querySelector('button[type="submit"]');
            if (submitButton) submitButton.disabled = true;
            
            const formData = new FormData(createFileForm);
            const filename = formData.get('filename');
            const description = formData.get('description') || '';
            const rows = parseInt(formData.get('rows')) || 10;
            const columns = parseInt(formData.get('columns')) || 10;
            
            // Validate inputs
            if (!filename || filename.trim() === '') {
                alert('Please enter a valid filename');
                if (submitButton) submitButton.disabled = false;
                return;
            }
            
            const data = {
                action: 'create_file',
                filename: filename.trim(),
                description: description.trim(),
                rows: Math.max(1, Math.min(1000, rows)),
                columns: Math.max(1, Math.min(100, columns))
            };

            fetch('api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeModal('createFileModal');
                    location.reload();
                } else {
                    showNotification('Error creating file: ' + data.message, 'error');
                    // Re-enable submit button on error
                    if (submitButton) submitButton.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error creating file', 'error');
                // Re-enable submit button on error
                if (submitButton) submitButton.disabled = false;
            });
        });
    }

    // Import form
    const importForm = document.getElementById('importForm');
    if (importForm) {
        importForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(importForm);
            formData.append('action', 'import_csv');
            
            // Always set preserveWidths to false
                formData.append('preserveColumnWidths', false);

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeModal('importModal');
                    location.reload();
                } else {
                    showNotification('Error importing file: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error importing file', 'error');
            });
        });
    }

    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
    });

    // Close modals with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (modal.style.display === 'block') {
                    modal.style.display = 'none';
                }
            });
        }
    });
});

// Utility functions
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
}

// Search functionality
function searchFiles(query) {
    const fileCards = document.querySelectorAll('.file-card');
    const searchTerm = query.toLowerCase();
    
    fileCards.forEach(card => {
        const filename = card.querySelector('h3').textContent.toLowerCase();
        const description = card.querySelector('p').textContent.toLowerCase();
        
        if (filename.includes(searchTerm) || description.includes(searchTerm)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Keyboard shortcuts
document.addEventListener('keydown', function(event) {
    // Ctrl/Cmd + N for new file
    if ((event.ctrlKey || event.metaKey) && event.key === 'n') {
        event.preventDefault();
        createNewFile();
    }
    
    // Ctrl/Cmd + F for search
    if ((event.ctrlKey || event.metaKey) && event.key === 'f') {
        event.preventDefault();
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.focus();
        }
    }
});

// Search input functionality
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        searchFiles(this.value);
    });
}

// Drag and drop functionality for file import
function setupDragAndDrop() {
    const dropZone = document.body;
    
    dropZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        dropZone.classList.add('drag-over');
    });
    
    dropZone.addEventListener('dragleave', function(e) {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
    });
    
    dropZone.addEventListener('drop', function(e) {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            const file = files[0];
            if (file.type === 'text/csv' || file.name.endsWith('.csv')) {
                // Auto-fill the import form
                const csvFileInput = document.getElementById('csvFile');
                const filenameInput = document.getElementById('importFilename');
                
                if (csvFileInput && filenameInput) {
                    csvFileInput.files = files;
                    filenameInput.value = file.name.replace('.csv', '');
                    showImportModal();
                }
            }
        }
    });
}

// Initialize drag and drop
setupDragAndDrop();

// Add CSS for notifications
const notificationStyles = `
<style>
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 6px;
    color: white;
    font-weight: 500;
    z-index: 10000;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    max-width: 300px;
}

.notification.show {
    transform: translateX(0);
}

.notification-info {
    background: #3498db;
}

.notification-success {
    background: #27ae60;
}

.notification-warning {
    background: #f39c12;
}

.notification-error {
    background: #e74c3c;
}

.drag-over {
    background: rgba(52, 152, 219, 0.1);
}
</style>
`;

document.head.insertAdjacentHTML('beforeend', notificationStyles);