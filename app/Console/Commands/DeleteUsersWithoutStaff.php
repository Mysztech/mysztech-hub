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
    protected $signature = 'users:delete-without-staff {--force : Force the operation without confirmation}';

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
        $this->info('Searching for users without staff...');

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
        $this->warn("Found {$count} user(s) to delete:");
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

        // Confirm deletion unless --force option is used
        if (!$this->option('force')) {
            if (!$this->confirm('Do you want to proceed with deleting these users?', false)) {
                $this->info('Operation cancelled.');
                return Command::SUCCESS;
            }
        }

        // Delete users
        $deleted = 0;
        foreach ($usersToDelete as $user) {
            try {
                $user->delete();
                $deleted++;
            } catch (\Exception $e) {
                $this->error("Failed to delete user {$user->id} ({$user->email}): {$e->getMessage()}");
            }
        }

        $this->info("Successfully deleted {$deleted} user(s).");

        return Command::SUCCESS;
    }
}
