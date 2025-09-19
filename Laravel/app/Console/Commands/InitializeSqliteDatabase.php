<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitializeSqliteDatabase extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'db:init-sqlite';

    /**
     * The console command description.
     */
    protected $description = 'Initialize SQLite database with optimal settings for concurrency';

    /**
     * Execute the console command.
     */
    public function handle() : int
    {
        $this->info('Initializing SQLite database with optimal settings...');

        try {
            // Get the database path
            $databasePath = database_path('database.sqlite');

            if (!file_exists($databasePath)) {
                $this->error('Database file does not exist: ' . $databasePath);

                return 1;
            }

            // Apply optimal settings to the database
            $this->applyOptimalSettings();

            $this->info('✅ SQLite database initialized successfully!');
            $this->info('Applied settings:');
            $this->line('  - WAL mode enabled');
            $this->line('  - Increased cache size');
            $this->line('  - Memory-mapped I/O enabled');
            $this->line('  - Optimized synchronous mode');

            return 0;
        } catch (Exception $e) {
            $this->error('❌ Failed to initialize database: ' . $e->getMessage());

            return 1;
        }
    }

    /**
     * Apply optimal settings to the SQLite database.
     */
    protected function applyOptimalSettings() : void
    {
        $settings = [
            'PRAGMA journal_mode = WAL',
            'PRAGMA synchronous = NORMAL',
            'PRAGMA cache_size = -64000', // 64MB cache
            'PRAGMA temp_store = MEMORY',
            'PRAGMA mmap_size = 268435456', // 256MB memory-mapped I/O
            'PRAGMA busy_timeout = 30000', // 30 seconds timeout
            'PRAGMA foreign_keys = ON',
            'PRAGMA optimize',
        ];

        foreach ($settings as $setting) {
            DB::statement($setting);
            $this->line("  Applied: {$setting}");
        }
    }
}
