# File Reorganization Guide

## Overview
This guide explains how to reorganize files from the old flat directory structure to the new company-based folder structure.

## Old Structure
Previously, files were stored directly in these directories:
- `storage/app/images/item_representation/`
- `storage/app/images/receipt/`
- `storage/app/images/slideshow/`

## New Structure
Files are now organized by company ID:
- `storage/app/{company_id}/item-representation/`
- `storage/app/{company_id}/receipt-setting/`
- `storage/app/{company_id}/slideshow/`

## Migration Command

### Command Syntax
```bash
php artisan files:reorganize-by-company [--dry-run]
```

### Options
- `--dry-run`: Preview changes without actually moving files or updating database records

## Usage Instructions

### Step 1: Dry Run (Recommended)
First, run the command in dry-run mode to preview what will happen:

```bash
php artisan files:reorganize-by-company --dry-run
```

This will:
- Show you which files will be moved
- Display any errors (e.g., missing company_id)
- Provide a summary of changes
- **NOT** make any actual changes

### Step 2: Backup Database
Before running the actual migration, backup your database:

```bash
php artisan db:backup
# OR manually backup your database
```

### Step 3: Run the Migration
Once you're satisfied with the dry-run results, execute the actual migration:

```bash
php artisan files:reorganize-by-company
```

## What the Script Does

### 1. Item Representations
- Queries database directly: `item_representations → items → item_outlet → outlets`
- Determines `company_id` from outlet
- Only processes ItemRepresentations that are linked to items with outlets
- Moves files from `{filename}` to `{company_id}/item-representation/{filename}`
- Updates `image_path` in database
- **Note**: Orphaned ItemRepresentations (not linked to any item) are skipped

### 2. Receipt Settings
- Queries database directly: `receipt_settings → outlets`
- Determines `company_id` from outlet
- Moves files from `{filename}` to `{company_id}/receipt-setting/{filename}`
- Updates `emailed_logo` and `printed_logo` paths in database

### 3. Slideshows
- Queries database directly: `slideshows → outlets`
- Determines `company_id` from outlet
- Moves files from `{filename}` to `{company_id}/slideshow/{filename}`
- Updates `images` array and `qr_payment_path` in database

## Output Example

```
Starting file reorganization...

Processing Item Representations...
 10/10 [============================] 100%

Processing Receipt Settings...
 5/5 [============================] 100%

Processing Slideshows...
 3/3 [============================] 100%

=== Summary ===
+----------------------+-------+--------+---------+
| Type                 | Moved | Failed | Skipped |
+----------------------+-------+--------+---------+
| Item Representations | 10    | 0      | 0       |
| Receipt Settings     | 5     | 0      | 0       |
| Slideshows          | 3     | 0      | 0       |
+----------------------+-------+--------+---------+

Successfully processed 18 files
```

## Troubleshooting

### Missing company_id
If you see errors like "No company_id found for...", it means:
- The record's relationship chain is broken
- You need to manually fix the data before running the migration

### File Not Found
If files are reported as not found:
- The database path doesn't match the actual file location
- Files may have been manually deleted
- The script will skip these and continue

### Permission Issues
Ensure the web server has write permissions:
```bash
chmod -R 775 storage/app
chown -R www-data:www-data storage/app
```

## Rollback
If you need to rollback:
1. Restore your database backup
2. Manually move files back to original locations
3. Or create a reverse migration script

## Notes
- The script creates directories automatically if they don't exist
- Existing files at the destination are not overwritten
- Progress bars show real-time status
- All database updates happen after successful file moves
- The script is idempotent - safe to run multiple times
