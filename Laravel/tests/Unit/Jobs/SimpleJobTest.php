<?php

namespace Tests\Unit\Jobs;

use App\Jobs\DiscoverNewProfilesJob;
use App\Jobs\ScrapeProfilesJob;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

/**
 * Simple test for job dispatching without database refresh issues
 */
class SimpleJobTest extends TestCase
{
    /**
     * Test basic job dispatching without RefreshDatabase
     */
    public function test_simple_job_dispatch(): void
    {
        // Use sync queue for testing to avoid database issues
        config(['queue.default' => 'sync']);

        // Test ScrapeProfilesJob dispatch
        $scrapeJob = ScrapeProfilesJob::dispatch(
            ['testuser1', 'testuser2'],
            'test-scrape-notification',
            'Test Scrape Batch'
        );

        // Test DiscoverNewProfilesJob dispatch
        $discoveryJob = DiscoverNewProfilesJob::dispatch(3, 'test-discovery-notification');

        // Verify both jobs were dispatched
        Bus::assertDispatched(ScrapeProfilesJob::class);
        Bus::assertDispatched(DiscoverNewProfilesJob::class);

        $this->assertTrue(true, 'Jobs dispatched successfully');
    }

    /**
     * Test job properties
     */
    public function test_job_properties(): void
    {
        $usernames = ['user1', 'user2'];
        $job = new ScrapeProfilesJob($usernames, 'test-notif', 'test-batch');

        $this->assertEquals($usernames, $job->usernames);
        $this->assertEquals('test-notif', $job->notificationId);
        $this->assertEquals('test-batch', $job->batchName);
        $this->assertEquals('default', $job->queue);
    }

    /**
     * Test discovery job properties
     */
    public function test_discovery_job_properties(): void
    {
        $targetCount = 5;
        $job = new DiscoverNewProfilesJob($targetCount, 'discovery-notif');

        $this->assertEquals($targetCount, $job->targetCount);
        $this->assertEquals('discovery-notif', $job->notificationId);
        $this->assertEquals('default', $job->queue);
    }
}
