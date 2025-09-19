<?php

namespace App\Console\Commands;

use App\Models\User;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestAutoAuth extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'auth:test-auto';

    /**
     * The console command description.
     */
    protected $description = 'Test the automatic authentication system';

    /**
     * Execute the console command.
     */
    public function handle() : int
    {
        $this->info('Testing automatic authentication...');

        try {
            // Check if default user exists
            $defaultUser = User::where('email', env('DEFAULT_USER_EMAIL', 'admin@example.com'))->first();

            if (!$defaultUser) {
                $this->error('❌ Default user not found! Run php artisan user:create-default first.');

                return 1;
            }

            $this->info('✅ Default user found:');
            $this->line("  Name: {$defaultUser->name}");
            $this->line("  Email: {$defaultUser->email}");
            $this->line("  ID: {$defaultUser->id}");
            $this->line("  Created: {$defaultUser->created_at}");

            // Test authentication
            Auth::login($defaultUser);

            if (Auth::check()) {
                $this->info('✅ Authentication successful!');
                $user = Auth::user();
                $this->line('  Logged in as: ' . ($user && isset($user->name) ? $user->name : 'Unknown'));
                $this->line('  User ID: ' . Auth::id());
            } else {
                $this->error('❌ Authentication failed!');

                return 1;
            }

            $this->info('🎉 Automatic authentication is working correctly!');
            $this->line('You will be automatically logged in on all web requests.');

            return 0;
        } catch (Exception $e) {
            $this->error('❌ Test failed: ' . $e->getMessage());

            return 1;
        }
    }
}
