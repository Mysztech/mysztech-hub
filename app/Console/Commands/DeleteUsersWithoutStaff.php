<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class DeleteUsersWithoutStaff extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:delete-without-staff {--dry-run : Preview deletions without removing records}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete users who do not have any staff attached, excluding super_admin users';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no users will be deleted');
        }

        $this->info('Searching for users without staff...');
        $this->newLine();

        // Get users without staff, excluding super_admins
        $usersToDelete = User::whereDoesntHave('staff')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'super_admin');
            })
            ->get();

        $count = $usersToDelete->count();

        if ($count === 0) {
            $this->info('No users found to delete.');
            return Command::SUCCESS;
        }

        // Display users to be deleted
        $this->info("Found {$count} user(s) to delete:");
        $this->newLine();

        $headers = ['ID', 'Name', 'Email', 'Created At'];
        $rows = $usersToDelete->map(function ($user) {
            return [
                $user->id,
                $user->name,
                $user->email,
                $user->created_at->format('Y-m-d H:i:s'),
            ];
        })->toArray();

        $this->table($headers, $rows);
        $this->newLine();

        // Confirm deletion unless in dry-run mode
        if (!$dryRun && !$this->confirm('Do you want to proceed with deleting these users?', true)) {
            $this->warn('Operation cancelled.');
            return Command::SUCCESS;
        }

        // Delete users
        $deleted = 0;
        foreach ($usersToDelete as $user) {
            if (!$dryRun) {
                try {
                    $user->delete();
                    $deleted++;
                } catch (\Exception $e) {
                    $this->error("Failed to delete user {$user->id} ({$user->email}): {$e->getMessage()}");
                }
            } else {
                $deleted++;
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->info("Would delete {$deleted} user(s) (DRY-RUN).");
        } else {
            $this->info("Successfully deleted {$deleted} user(s).");
        }

        return Command::SUCCESS;
    }
}
