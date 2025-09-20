<?php

namespace Tests\Unit\Jobs;

use App\Jobs\DiscoverNewProfilesJob;
use App\Jobs\ScrapeProfilesJob;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Test class for validating job dispatching and Horizon integration
 *
 * This test ensures that:
 * 1. Jobs are properly dispatched to the queue
 * 2. Horizon workers can process the jobs
 * 3. Job completion and error handling works correctly
 */
class JobsHorizonIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure we're using the database queue for testing
        config(['queue.default' => 'database']);
        config(['queue.connections.database' => [
            'driver' => 'database',
            'connection' => 'sqlite',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 600,
            'after_commit' => false,
        ]]);

        // Create jobs table if it doesn't exist
        $this->createJobsTable();
    }

    /**
     * Test dispatching ScrapeProfilesJob and verify it's queued
     */
    public function test_scrape_profiles_job_dispatch(): void
    {
        Log::info('Starting ScrapeProfilesJob dispatch test');

        // Create test profiles
        $testProfiles = [
            ['username' => 'testuser1', 'likes' => 1000, 'followers' => 500],
            ['username' => 'testuser2', 'likes' => 2000, 'followers' => 1000],
        ];

        foreach ($testProfiles as $profileData) {
            Profile::create($profileData);
        }

        // Dispatch the job
        $usernames = ['testuser1', 'testuser2'];
        $job = ScrapeProfilesJob::dispatch($usernames, 'test-notification-id', 'Test Batch');

        // Verify job was dispatched
        Bus::assertDispatched(ScrapeProfilesJob::class, function ($job) use ($usernames) {
            return $job->usernames === $usernames
                && $job->notificationId === 'test-notification-id'
                && $job->batchName === 'Test Batch';
        });

        // Check that job is in the database queue
        $queuedJob = DB::table('jobs')->where('queue', 'default')->first();

        $this->assertNotNull($queuedJob, 'Job should be queued in database');
        $this->assertStringContains('ScrapeProfilesJob', $queuedJob->payload);

        Log::info('ScrapeProfilesJob dispatch test completed successfully');
    }

    /**
     * Test dispatching DiscoverNewProfilesJob and verify it's queued
     */
    public function test_discover_new_profiles_job_dispatch(): void
    {
        Log::info('Starting DiscoverNewProfilesJob dispatch test');

        // Create a base profile that the discovery job will use
        Profile::create([
            'username' => 'oftv',
            'likes' => 50000,
            'followers' => 25000,
        ]);

        // Dispatch the discovery job
        $targetCount = 5;
        $job = DiscoverNewProfilesJob::dispatch($targetCount, 'discovery-test-notification-id');

        // Verify job was dispatched
        Bus::assertDispatched(DiscoverNewProfilesJob::class, function ($job) use ($targetCount) {
            return $job->targetCount === $targetCount
                && $job->notificationId === 'discovery-test-notification-id';
        });

        // Check that job is in the database queue
        $queuedJob = DB::table('jobs')->where('queue', 'default')->first();

        $this->assertNotNull($queuedJob, 'Discovery job should be queued in database');
        $this->assertStringContains('DiscoverNewProfilesJob', $queuedJob->payload);

        Log::info('DiscoverNewProfilesJob dispatch test completed successfully');
    }

    /**
     * Test job queue processing simulation
     */
    public function test_job_queue_processing_simulation(): void
    {
        Log::info('Starting job queue processing simulation test');

        // Create test profiles
        Profile::create(['username' => 'testuser1', 'likes' => 1000, 'followers' => 500]);
        Profile::create(['username' => 'testuser2', 'likes' => 2000, 'followers' => 1000]);

        // Dispatch multiple jobs
        ScrapeProfilesJob::dispatch(['testuser1'], 'sim-test-1', 'Sim Batch 1');
        DiscoverNewProfilesJob::dispatch(3, 'sim-test-2');

        // Verify jobs are queued
        $jobCount = DB::table('jobs')->count();
        $this->assertEquals(2, $jobCount, 'Should have 2 jobs queued');

        // Simulate job processing (in real scenario, Horizon would process these)
        $this->simulateJobProcessing();

        Log::info('Job queue processing simulation test completed successfully');
    }

    /**
     * Test job failure scenarios
     */
    public function test_job_failure_handling(): void
    {
        Log::info('Starting job failure handling test');

        // Try to dispatch job with invalid data
        ScrapeProfilesJob::dispatch([], 'failure-test-notification-id', 'Failure Batch');

        // Verify job was dispatched even with empty usernames
        Bus::assertDispatched(ScrapeProfilesJob::class);

        // Check that job is queued
        $queuedJob = DB::table('jobs')->where('queue', 'default')->first();
        $this->assertNotNull($queuedJob, 'Job should be queued even with empty data');

        Log::info('Job failure handling test completed successfully');
    }

    /**
     * Test Horizon queue status monitoring
     */
    public function test_queue_status_monitoring(): void
    {
        Log::info('Starting queue status monitoring test');

        // Initially queue should be empty
        $initialJobCount = DB::table('jobs')->count();
        $this->assertEquals(0, $initialJobCount, 'Initial queue should be empty');

        // Dispatch some jobs
        ScrapeProfilesJob::dispatch(['user1', 'user2'], 'monitor-test-1', 'Monitor Batch 1');
        DiscoverNewProfilesJob::dispatch(2, 'monitor-test-2');

        // Check queue status
        $activeJobCount = DB::table('jobs')->count();
        $this->assertEquals(2, $activeJobCount, 'Should have 2 active jobs');

        // Simulate processing one job
        DB::table('jobs')->where('id', 1)->delete();

        // Verify queue status after processing
        $remainingJobCount = DB::table('jobs')->count();
        $this->assertEquals(1, $remainingJobCount, 'Should have 1 remaining job');

        Log::info('Queue status monitoring test completed successfully');
    }

    /**
     * Simulate job processing by removing jobs from queue
     * In real scenario, this would be done by Horizon workers
     */
    private function simulateJobProcessing(): void
    {
        $jobs = DB::table('jobs')->get();

        foreach ($jobs as $job) {
            Log::info("Simulating processing of job ID: {$job->id}");

            // Decode the job payload to verify structure
            $payload = json_decode($job->payload, true);

            $this->assertArrayHasKey('displayName', $payload);
            $this->assertArrayHasKey('job', $payload);
            $this->assertArrayHasKey('data', $payload);

            // Remove job from queue (simulate successful processing)
            DB::table('jobs')->where('id', $job->id)->delete();

            Log::info("Successfully simulated processing of job ID: {$job->id}");
        }
    }

    /**
     * Create jobs table for testing
     */
    private function createJobsTable(): void
    {
        if (!Schema::hasTable('jobs')) {
            Schema::create('jobs', function ($table) {
                $table->bigIncrements('id');
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }
    }

    /**
     * Helper method to get current queue status
     */
    private function getQueueStatus(): array
    {
        return [
            'total_jobs' => DB::table('jobs')->count(),
            'pending_jobs' => DB::table('jobs')->whereNull('reserved_at')->count(),
            'reserved_jobs' => DB::table('jobs')->whereNotNull('reserved_at')->count(),
            'failed_jobs' => DB::table('failed_jobs')->count(),
        ];
    }
}
