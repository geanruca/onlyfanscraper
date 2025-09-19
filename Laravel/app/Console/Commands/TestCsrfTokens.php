<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Session;

class TestCsrfTokens extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'csrf:test';

    /**
     * The console command description.
     */
    protected $description = 'Test CSRF token functionality';

    /**
     * Execute the console command.
     */
    public function handle() : int
    {
        $this->info('Testing CSRF token functionality...');

        try {
            // Start session
            Session::start();

            // Generate initial token
            $token1 = csrf_token();
            $this->line('Initial CSRF token: ' . substr($token1 ?? '', 0, 20) . '...');

            // Check if token is stored in session
            if (Session::has('_token')) {
                $this->info('✅ CSRF token stored in session');
                $this->line('Session token: ' . substr(Session::get('_token') ?? '', 0, 20) . '...');
            } else {
                $this->error('❌ CSRF token not found in session');

                return 1;
            }

            // Regenerate token
            Session::regenerateToken();
            $token2 = csrf_token();
            $this->line('Regenerated token: ' . substr($token2 ?? '', 0, 20) . '...');

            if ($token1 !== $token2) {
                $this->info('✅ Token regeneration working');
            } else {
                $this->error('❌ Token regeneration failed');

                return 1;
            }

            // Test session data
            $sessionData = Session::all();
            $this->line('Session data keys: ' . implode(', ', array_keys($sessionData)));

            // Test session lifetime
            $lifetime = config('session.lifetime');
            $this->line("Session lifetime: {$lifetime} minutes (" . ($lifetime / 60) . ' hours)');

            $this->info('🎉 CSRF token functionality is working correctly!');

            return 0;
        } catch (Exception $e) {
            $this->error('❌ CSRF test failed: ' . $e->getMessage());

            return 1;
        }
    }
}
