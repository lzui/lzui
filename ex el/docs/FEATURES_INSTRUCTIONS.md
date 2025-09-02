# New Features Instructions

## 🎨 **Permanent Color Saving**
Your cell colors are now automatically saved and will persist after restarting the system.

**How to use:**
1. Right-click any cell
2. Select "Change Color"
3. Choose from preset colors or use custom color picker
4. Click "Apply Color"
5. Colors are automatically saved every 2 seconds

## ✨ **Text Formatting (Bold, Italic, Underline)**
Text formatting is now permanently saved and will persist after restart.

**How to use:**
1. **Select a cell** by clicking on it
2. **Use toolbar buttons:**
   - **Bold** button (or press Ctrl+B)
   - **Italic** button (or press Ctrl+I)
   - **Underline** button (or press Ctrl+U)
3. **Formatting is automatically saved** every 2 seconds

**Keyboard Shortcuts:**
- `Ctrl + B` = Bold
- `Ctrl + I` = Italic  
- `Ctrl + U` = Underline

## 🔗 **Cell Merging**
You can now merge multiple cells into one large cell.

**How to merge cells:**
1. **Select multiple cells:**
   - Click first cell
   - Hold `Ctrl` (or `Cmd` on Mac) and click additional cells
   - Selected cells will show with yellow dashed border
2. **Click the "Merge" button** (object-group icon) in toolbar
3. **Cells will merge** into one large cell

**How to unmerge cells:**
1. **Select any merged cell** (it will have blue border)
2. **Click the "Unmerge" button** (object-ungroup icon) in toolbar
3. **Cells will separate** back to individual cells

## 📱 **How Everything Works Together**

### **Color + Formatting:**
- You can have colored cells with bold, italic, or underlined text
- All formatting is saved automatically
- Colors and text styles persist after restart

### **Merged Cells:**
- Merged cells can have colors and text formatting
- Merged state is saved permanently
- You can still edit content in merged cells

### **Selection:**
- **Single click** = Select cell for editing/formatting
- **Ctrl + Click** = Multi-select for merging
- **Escape key** = Clear all selections and highlights

## 🔧 **Database Requirements**
Before using these features, run the migration script:
1. Go to: `http://your-domain/migrate_database.php`
2. Follow the instructions to add required database columns
3. Return to your Excel system

## ✅ **What's Now Permanent:**
- ✅ Cell background colors
- ✅ Text formatting (Bold, Italic, Underline)
- ✅ Cell merging and unmerging
- ✅ All changes auto-save every 2 seconds
- ✅ Data persists after system restart

## 🎯 **Pro Tips:**
- Use **Ctrl + Click** to select multiple cells for merging
- **Escape key** clears all selections quickly
- **Formatting buttons** show active state when selected
- **Merged cells** have a distinctive blue border
- **Selected cells for merging** show yellow dashed border

---

**Note**: After running the migration, refresh your browser page for all features to work correctly.
