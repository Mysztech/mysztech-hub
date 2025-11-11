# Cleanup Orphaned ItemRepresentations

## Overview
This command deletes `ItemRepresentation` records that are not linked to any `Item`. These orphaned records can accumulate when items are deleted but their representations remain in the database.

## Command

```bash
php artisan item-representations:clean-orphaned [options]
```

## Options

- `--dry-run`: Preview what will be deleted without actually removing anything
- `--with-files`: Also delete associated image files from storage

## Usage Examples

### 1. Preview Orphaned Records (Recommended First Step)

```bash
php artisan item-representations:clean-orphaned --dry-run
```

**Output:**
```
Running in DRY-RUN mode - no records or files will be deleted
Finding orphaned ItemRepresentations...

Found 91 orphaned ItemRepresentation(s)
  - 2 with image files

=== Summary ===
Would delete 91 orphaned ItemRepresentation(s)
```

### 2. Preview with File Deletion

```bash
php artisan item-representations:clean-orphaned --dry-run --with-files
```

This shows how many image files would also be deleted.

### 3. Delete Orphaned Records Only

```bash
php artisan item-representations:clean-orphaned
```

**Interactive Confirmation:**
```
Found 91 orphaned ItemRepresentation(s)
  - 2 with image files

Do you want to proceed with deletion? (yes/no) [yes]:
```

### 4. Delete Orphaned Records AND Their Files

```bash
php artisan item-representations:clean-orphaned --with-files
```

This will:
- Delete orphaned `ItemRepresentation` database records
- Delete associated image files from `storage/app/` (item disk)

## What Gets Deleted

### Database Records
- All `ItemRepresentation` records where `item_representation_id` is not referenced in the `items` table

### Image Files (with `--with-files` flag)
- Only deletes files if they exist in storage
- Uses the `item` disk configuration (defined in `config/filesystems.php`)
- Skips files that don't exist (no error thrown)

## Safety Features

1. **Dry-run mode**: Always test first with `--dry-run`
2. **Interactive confirmation**: Asks for confirmation before deleting (unless `--no-interaction` flag is used)
3. **Progress bar**: Shows real-time progress during deletion
4. **Detailed summary**: Reports exactly what was deleted
5. **Graceful handling**: Continues even if some files fail to delete

## When to Use

Run this command when:
- You've deleted many items and want to clean up orphaned representations
- Database is growing with unused records
- You want to free up storage space from unused images
- Performing database maintenance

## Example Workflow

```bash
# Step 1: Check what would be deleted
php artisan item-representations:clean-orphaned --dry-run --with-files

# Step 2: Backup database (recommended)
php artisan db:backup

# Step 3: Delete orphaned records and files
php artisan item-representations:clean-orphaned --with-files

# Output:
# Deleted 91 orphaned ItemRepresentation(s)
# Deleted 0 image file(s)
```

## Output Summary

The command provides a detailed summary:

```
=== Summary ===

Deleted 91 orphaned ItemRepresentation(s)
Deleted 0 image file(s)
```

If file deletion fails:
```
Deleted 91 orphaned ItemRepresentation(s)
Deleted 2 image file(s)
Failed to delete 1 image file(s)
```

## Notes

- The command only affects `ItemRepresentation` records without linked items
- Records with valid item links are never touched
- File deletion is optional and controlled by `--with-files` flag
- Safe to run multiple times (idempotent)
- Can be scheduled in Laravel's task scheduler for automatic cleanup

## Automation

To run this automatically, add to `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Clean orphaned item representations weekly
    $schedule->command('item-representations:clean-orphaned --with-files')
             ->weekly()
             ->sundays()
             ->at('02:00');
}
```
