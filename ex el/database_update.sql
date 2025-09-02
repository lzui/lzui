-- Add deleted and deleted_at columns to files table if they don't exist
ALTER TABLE files ADD COLUMN IF NOT EXISTS deleted TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE files ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL DEFAULT NULL;

-- Create index for faster queries on deleted files
CREATE INDEX IF NOT EXISTS idx_files_deleted ON files(deleted);