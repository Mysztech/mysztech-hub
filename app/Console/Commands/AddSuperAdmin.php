<?php

namespace App\Console\Commands;

use Throwable;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AddSuperAdmin extends Command implements PromptsForMissingInput
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:add-superadmin {name : The name of the superadmin} {email : The email of the superadmin} {password : The password for the superadmin}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new superadmin user account';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = $this->argument('name');
        $email = $this->argument('email');
        $password = $this->argument('password');

        try {
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error("The email address '{$email}' is invalid.");
                return 1;
            }

            // Check if user already exists
            if (User::where('email', $email)->exists()) {
                $this->error("A user with email '{$email}' already exists.");
                return 1;
            }

            $user = DB::transaction(function () use ($name, $email, $password) {
                // The admin panel explicitly checks for an `admin`-guard role.
                // A fresh database has no roles until this command initializes it.
                $role = Role::firstOrCreate([
                    'name' => 'super_admin',
                    'guard_name' => 'admin',
                ]);

                $globalAccess = Permission::firstOrCreate([
                    'name' => 'global_access',
                    'guard_name' => 'admin',
                ]);

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                ]);

                $user->assignRole($role);
                $user->givePermissionTo($globalAccess);

                return $user;
            });

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->info("✓ Superadmin account created successfully!");
            $this->newLine();
            $this->table(
                ['Field', 'Value'],
                [
                    ['Name', $user->name],
                    ['Email', $user->email],
                    ['Role', 'super_admin'],
                ]
            );

            return 0;
        } catch (Throwable $th) {
            $this->error('Error: ' . $th->getMessage());
            return 1;
        }
    }

    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'name' => 'What is the name of the superadmin?',
            'email' => 'What is the email address?',
            'password' => fn() => $this->secret('What is the password? (will be hashed)'),
        ];
    }
}
