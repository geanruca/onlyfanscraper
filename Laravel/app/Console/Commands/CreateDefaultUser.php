<?php

namespace App\Console\Commands;

use App\Models\User;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateDefaultUser extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'user:create-default';

    /**
     * The console command description.
     */
    protected $description = 'Create a default admin user for automatic authentication';

    /**
     * Execute the console command.
     */
    public function handle() : int
    {
        $this->info('Creating default admin user...');

        try {
            // Get default user credentials from environment or use defaults
            $email    = env('DEFAULT_USER_EMAIL', 'admin@example.com');
            $name     = env('DEFAULT_USER_NAME', 'Default Admin');
            $password = env('DEFAULT_USER_PASSWORD', 'password');

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'              => $name,
                    'email'             => $email,
                    'password'          => Hash::make($password),
                    'email_verified_at' => now(),
                ],
            );

            if ($user->wasRecentlyCreated) {
                $this->info('✅ Default admin user created successfully!');
                $this->line("Email: {$email}");
                $this->line("Password: {$password}");
            } else {
                $this->info('✅ Default admin user already exists!');
                $this->line("Email: {$email}");
                $this->line("Password: {$password}");
            }

            $this->info('You will be automatically logged in as this user on all requests.');

            return 0;
        } catch (Exception $e) {
            $this->error('❌ Failed to create default user: ' . $e->getMessage());

            return 1;
        }
    }
}
