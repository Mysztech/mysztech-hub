<?php

namespace App\Console\Commands;

use Throwable;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\Hash;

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

            // Create the user
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);

            // Assign super_admin role
            $user->assignRole('super_admin');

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
