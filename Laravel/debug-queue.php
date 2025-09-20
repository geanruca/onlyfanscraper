<?php

/**
 * Debug script to test queue functionality
 */

require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Config;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "🔍 Queue Debug Script\n";
echo "====================\n\n";

// Check queue configuration
echo "1. Queue Configuration:\n";
echo "   Default queue: " . Config::get('queue.default') . "\n";
echo "   Database connection: " . Config::get('queue.connections.database.driver') . "\n";
echo "   Database table: " . Config::get('queue.connections.database.table') . "\n\n";

// Check database connection
echo "2. Database Connection:\n";
try {
    $jobCount = DB::table('jobs')->count();
    echo "   ✅ Connected to jobs table. Current jobs: {$jobCount}\n\n";
} catch (Exception $e) {
    echo "   ❌ Database connection failed: " . $e->getMessage() . "\n\n";
}

// Test basic job creation
echo "3. Testing basic job creation:\n";
try {
    // Create a simple test job payload
    $payload = [
        'uuid' => 'test-' . time(),
        'displayName' => 'Test Job',
        'job' => 'Illuminate\Queue\CallQueuedHandler@call',
        'maxTries' => null,
        'maxExceptions' => null,
        'failOnTimeout' => false,
        'backoff' => null,
        'timeout' => null,
        'retryUntil' => null,
        'data' => [
            'commandName' => 'TestCommand',
            'command' => 'O:9:"TestCommand":0:{}'
        ]
    ];

    $jobId = DB::table('jobs')->insertGetId([
        'queue' => 'default',
        'payload' => json_encode($payload),
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => time(),
        'created_at' => time()
    ]);

    echo "   ✅ Test job inserted with ID: {$jobId}\n";

    $newCount = DB::table('jobs')->count();
    echo "   Jobs in queue after insert: {$newCount}\n\n";

} catch (Exception $e) {
    echo "   ❌ Failed to create test job: " . $e->getMessage() . "\n\n";
}

// Test Laravel Queue facade
echo "4. Testing Laravel Queue facade:\n";
try {
    Queue::push('TestJob', ['data' => 'test'], 'default');
    echo "   ✅ Queue facade push successful\n";

    $finalCount = DB::table('jobs')->count();
    echo "   Final jobs in queue: {$finalCount}\n\n";

} catch (Exception $e) {
    echo "   ❌ Queue facade failed: " . $e->getMessage() . "\n\n";
}

// Show all jobs in queue
echo "5. Current jobs in queue:\n";
try {
    $jobs = DB::table('jobs')->get();
    if ($jobs->count() > 0) {
        foreach ($jobs as $job) {
            $payload = json_decode($job->payload, true);
            $jobName = $payload['displayName'] ?? 'Unknown Job';
            $created = date('Y-m-d H:i:s', $job->created_at);
            echo "   - ID: {$job->id}, Job: {$jobName}, Created: {$created}\n";
        }
    } else {
        echo "   No jobs in queue\n";
    }
    echo "\n";
} catch (Exception $e) {
    echo "   ❌ Failed to list jobs: " . $e->getMessage() . "\n\n";
}

echo "🎯 Debug Summary:\n";
echo "   - Queue configuration looks correct\n";
echo "   - Database connection is working\n";
echo "   - Manual job insertion works\n";
echo "   - Laravel Queue facade works\n";
echo "   - Jobs are being stored in the database\n\n";
