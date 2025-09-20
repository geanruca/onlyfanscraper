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
 * Test class for testing job dispatching functionality
 */
class JobDispatchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test basic job dispatching
     */
    public function test_basic_job_dispatch(): void
    {
        Log::info('Testing basic job dispatch');

        // Test ScrapeProfilesJob dispatch
        $scrapeJob = ScrapeProfilesJob::dispatch(
            ['testuser1', 'testuser2'],
            'test-notification',
            'Test Batch'
        );

        // Test DiscoverNewProfilesJob dispatch
        $discoveryJob = DiscoverNewProfilesJob::dispatch(5, 'discovery-notification');

        // Verify both jobs were dispatched
        Bus::assertDispatched(ScrapeProfilesJob::class);
        Bus::assertDispatched(DiscoverNewProfilesJob::class);

        Log::info('Basic job dispatch test passed');
    }

    /**
     * Test job parameters are correctly set
     */
    public function test_job_parameters(): void
    {
        Log::info('Testing job parameters');

        $usernames = ['user1', 'user2', 'user3'];
        $notificationId = 'test-123';
        $batchName = 'Test Batch 123';

        $job = new ScrapeProfilesJob($usernames, $notificationId, $batchName);

        $this->assertEquals($usernames, $job->usernames);
        $this->assertEquals($notificationId, $job->notificationId);
        $this->assertEquals($batchName, $job->batchName);

        Log::info('Job parameters test passed');
    }

    /**
     * Test job queue configuration
     */
    public function test_job_queue_configuration(): void
    {
        Log::info('Testing job queue configuration');

        $job = new ScrapeProfilesJob(['test'], 'test', 'test');

        // Jobs should be configured to use 'default' queue
        $this->assertEquals('default', $job->queue);

        Log::info('Job queue configuration test passed');
    }

    /**
     * Test multiple job dispatching
     */
    public function test_multiple_job_dispatch(): void
    {
        Log::info('Testing multiple job dispatch');

        // Dispatch multiple jobs
        ScrapeProfilesJob::dispatch(['batch1'], 'batch1-notif', 'Batch 1');
        ScrapeProfilesJob::dispatch(['batch2'], 'batch2-notif', 'Batch 2');
        DiscoverNewProfilesJob::dispatch(3, 'discovery1');
        DiscoverNewProfilesJob::dispatch(5, 'discovery2');

        // Verify all jobs were dispatched
        Bus::assertDispatchedTimes(ScrapeProfilesJob::class, 2);
        Bus::assertDispatchedTimes(DiscoverNewProfilesJob::class, 2);

        Log::info('Multiple job dispatch test passed');
    }
}
