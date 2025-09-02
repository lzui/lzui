# Excel Type System

A web-based spreadsheet system with advanced features for data management and formatting.

## Features

### Core Functionality
- **Excel-like Interface**: Familiar spreadsheet layout with rows and columns
- **Real-time Editing**: Edit cells directly with instant updates
- **Auto-save**: Automatic saving of changes every 2 seconds
- **Undo/Redo**: Full undo/redo functionality for all changes

### Cell Management
- **Active Cell System**: Only one cell can be active at a time for focused editing
- **Cell Clearing**: Clear cell content with persistent empty state that survives system restarts
- **Text Formatting**: Bold, italic, and underline text formatting
- **Cell Colors**: Custom background colors with preset and custom color options
- **Cell Merging**: Merge multiple cells together or unmerge them

### Table Operations
- **Row/Column Management**: Add, delete, insert rows and columns
- **Smart Column Insertion**: Insert columns while preserving existing data
- **Context Menu**: Right-click context menu for quick operations
- **Search Functionality**: Search through table content with highlighting

### Data Types
- **Text Cells**: Standard text input with formatting
- **Number Cells**: Numeric input with automatic comma formatting
- **Gender Cells**: Dropdown selection (Male/Female)
- **Total Sales Cells**: Automatic calculation of row totals

### Advanced Features
- **Drag Selection**: Click and drag to select multiple cells
- **Multi-cell Operations**: Apply formatting to multiple selected cells
- **Export to CSV**: Download table data as CSV file
- **Responsive Design**: Works on desktop and mobile devices

## New Features (Latest Update)

### 1. Enhanced Active Cell Management
- **Single Active Cell**: Only one cell can be active at a time
- **Visual Feedback**: Active cell is clearly highlighted with blue outline
- **Focus Management**: Proper focus handling for keyboard shortcuts

### 2. Persistent Cell Clearing
- **Smart Clearing**: When you clear a cell, it stays empty even after system restart
- **Database Persistence**: Cleared state is saved to database
- **Edit Recovery**: Start typing in a cleared cell to restore normal editing

### 3. Improved Column Insertion
- **Data Preservation**: Insert columns without losing existing data
- **Right-side Insertion**: Insert column right now properly shifts existing data
- **Smart Positioning**: New columns are inserted at the correct position

### 4. Refined Table Styling
- **Thinner Borders**: Table outline is now less thick (0.5px instead of 1px)
- **Cleaner Appearance**: More professional and modern look
- **Better Visual Hierarchy**: Improved contrast and readability

### 5. Removed Split Cell Functionality
- **Simplified Interface**: Split cell feature has been removed for cleaner UX
- **Focus on Core Features**: Streamlined functionality for better performance

## Technical Details

### Database Schema
The system uses a MySQL database with the following key tables:
- `files`: File metadata and structure information
- `cells`: Individual cell data, formatting, and state
- `columns`: Column type definitions and settings

### Key Fields
- `is_cleared`: New field to track explicitly cleared cells
- `cell_bold`, `cell_italic`, `cell_underline`: Text formatting flags
- `is_merged`, `merge_info`: Cell merging information
- `cell_color`: Background color storage

### Auto-save System
- **Triggered by**: Cell content changes, formatting changes, structure changes
- **Delay**: 2 seconds after last change
- **Persistence**: All changes are immediately saved to database

## Usage

### Basic Operations
1. **Edit Cells**: Click on any cell to start editing
2. **Format Text**: Use toolbar buttons for bold, italic, underline
3. **Change Colors**: Right-click → Change Color
4. **Clear Content**: Right-click → Clear Content
5. **Add Rows/Columns**: Use toolbar buttons or context menu

### Advanced Operations
1. **Select Multiple Cells**: Ctrl+click or drag to select
2. **Merge Cells**: Select multiple cells → Merge
3. **Export Data**: Use Export button to download CSV
4. **Search**: Use search bar to find specific content

### Keyboard Shortcuts
- **Ctrl+B**: Bold text
- **Ctrl+I**: Italic text
- **Ctrl+U**: Underline text
- **Ctrl+Z**: Undo
- **Ctrl+Y**: Redo
- **Escape**: Clear selection

## Installation

1. **Database Setup**: Run the migration script to create required tables
2. **File Permissions**: Ensure web server can write to the directory
3. **Configuration**: Update `config.php` with database credentials
4. **Access**: Navigate to the system through your web browser

## Browser Support

- **Chrome**: Full support
- **Firefox**: Full support
- **Safari**: Full support
- **Edge**: Full support
- **Mobile Browsers**: Responsive design support

## Performance

- **Optimized Queries**: Efficient database operations
- **Lazy Loading**: Data loaded as needed
- **Smart Caching**: Reduces unnecessary database calls
- **Responsive UI**: Smooth interactions even with large datasets

## Future Enhancements

- **Formula Support**: Excel-like formulas and calculations
- **Charts and Graphs**: Data visualization capabilities
- **Collaborative Editing**: Real-time multi-user editing
- **Advanced Formatting**: More text and cell formatting options
- **Import Features**: Support for Excel file imports 