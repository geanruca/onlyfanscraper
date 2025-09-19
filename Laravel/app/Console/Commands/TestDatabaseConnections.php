<?php

namespace App\Console\Commands;

use App\Helpers\DatabaseHelper;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestDatabaseConnections extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'db:test-connections';

    /**
     * The console command description.
     */
    protected $description = 'Test the read and write database connections';

    /**
     * Execute the console command.
     */
    public function handle() : int
    {
        $this->info('Testing database connections...');

        try {
            // Test default connection
            $this->info('Testing default connection...');
            $defaultCount = DB::table('profiles')->count();
            $this->info("Default connection: Found {$defaultCount} profiles");

            // Test read connection
            $this->info('Testing read connection...');
            $readCount = DatabaseHelper::read(function () {
                return DB::table('profiles')->count();
            });
            $this->info("Read connection: Found {$readCount} profiles");

            // Test write connection
            $this->info('Testing write connection...');
            $writeCount = DatabaseHelper::write(function () {
                return DB::table('profiles')->count();
            });
            $this->info("Write connection: Found {$writeCount} profiles");

            // Test direct connections
            $this->info('Testing direct connections...');
            $directReadCount  = DB::connection('sqlite_read')->table('profiles')->count();
            $directWriteCount = DB::connection('sqlite_write')->table('profiles')->count();

            $this->info("Direct read connection: Found {$directReadCount} profiles");
            $this->info("Direct write connection: Found {$directWriteCount} profiles");

            $this->info('✅ All database connections are working!');

            return 0;
        } catch (Exception $e) {
            $this->error('❌ Database connection test failed: ' . $e->getMessage());

            return 1;
        }
    }
}
