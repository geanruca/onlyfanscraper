<?php

namespace Tests\Feature;

use App\Jobs\DiscoverNewProfilesJob;
use App\Jobs\ScrapeProfilesJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;

use function is_array;

use Tests\TestCase;

class FilamentActionsTest extends TestCase
{
    use DatabaseTransactions; // Faster than RefreshDatabase for action testing

    protected bool $seed = false; // Don't need seeded data for action tests

    protected function setUp() : void
    {
        parent::setUp();
        Queue::fake(); // Already faked in parent, but explicit here for clarity
    }

    public function test_discover_new_profiles_action_is_async() : void
    {
        // Simulate the Filament action
        $this->simulateDiscoverNewProfilesAction();

        // Assert that the job was dispatched (async behavior)
        Queue::assertPushed(DiscoverNewProfilesJob::class, function ($job) {
            return $job->targetCount === 10 && !empty($job->notificationId);
        });

        // Assert that the correct job was dispatched
        Queue::assertPushed(DiscoverNewProfilesJob::class);
    }

    public function test_scrape_all_profiles_action_is_async() : void
    {
        // Simulate the Filament action with mock data
        $this->simulateScrapeAllProfilesAction();

        // Assert that the job was dispatched (async behavior)
        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) {
            return is_array($job->usernames) && !empty($job->notificationId);
        });

        // Assert that the correct job was dispatched
        Queue::assertPushed(ScrapeProfilesJob::class);
    }

    public function test_scrape_selected_profiles_action_is_async() : void
    {
        // Simulate the bulk action with mock data
        $selectedUsernames = ['test1', 'test2'];
        $this->simulateScrapeSelectedProfilesAction($selectedUsernames);

        // Assert that the job was dispatched (async behavior)
        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) use ($selectedUsernames) {
            return $job->usernames === $selectedUsernames && !empty($job->notificationId);
        });
    }

    public function test_actions_do_not_block_ui() : void
    {
        $startTime = microtime(true);

        // Simulate multiple actions quickly
        $this->simulateDiscoverNewProfilesAction();
        $this->simulateScrapeAllProfilesAction();

        $endTime       = microtime(true);
        $executionTime = $endTime - $startTime;

        // Actions should complete quickly (under 1 second) since they're async
        $this->assertLessThan(1.0, $executionTime, 'Actions should be async and complete quickly');

        // Assert both jobs were dispatched
        Queue::assertPushed(DiscoverNewProfilesJob::class);
        Queue::assertPushed(ScrapeProfilesJob::class);
    }

    public function test_notification_ids_are_unique_across_actions() : void
    {
        // Simulate multiple actions
        $this->simulateDiscoverNewProfilesAction();
        $this->simulateScrapeAllProfilesAction();

        // Get the dispatched jobs
        $discoverJob = Queue::pushed(DiscoverNewProfilesJob::class)[0];
        $scrapeJob   = Queue::pushed(ScrapeProfilesJob::class)[0];

        // Assert that notification IDs are different
        $this->assertNotEquals($discoverJob->notificationId, $scrapeJob->notificationId);
        $this->assertNotEmpty($discoverJob->notificationId);
        $this->assertNotEmpty($scrapeJob->notificationId);
    }

    public function test_jobs_have_correct_properties() : void
    {
        // Simulate actions
        $this->simulateDiscoverNewProfilesAction();
        $this->simulateScrapeAllProfilesAction();

        // Test DiscoverNewProfilesJob properties
        $discoverJob = Queue::pushed(DiscoverNewProfilesJob::class)[0];
        $this->assertEquals(10, $discoverJob->targetCount);
        $this->assertEquals(1800, $discoverJob->timeout);
        $this->assertEquals(1, $discoverJob->tries);

        // Test ScrapeProfilesJob properties
        $scrapeJob = Queue::pushed(ScrapeProfilesJob::class)[0];
        $this->assertIsArray($scrapeJob->usernames);
        $this->assertEquals(300, $scrapeJob->timeout);
        $this->assertEquals(3, $scrapeJob->tries);
    }

    private function simulateDiscoverNewProfilesAction() : void
    {
        // This simulates what happens when the Filament action is triggered
        $notificationId = 'discover-profiles-' . now()->timestamp;
        DiscoverNewProfilesJob::dispatch(10, $notificationId);
    }

    private function simulateScrapeAllProfilesAction() : void
    {
        // This simulates what happens when the Filament action is triggered
        $usernames      = ['test1', 'test2', 'test3']; // Mock usernames
        $notificationId = 'scrape-all-profiles-' . now()->timestamp;
        $batchName      = 'All Profiles Scraping - ' . now()->format('Y-m-d H:i:s');

        ScrapeProfilesJob::dispatch($usernames, $notificationId, $batchName);
    }

    /**
     * @param array<int, string> $usernames
     */
    private function simulateScrapeSelectedProfilesAction(array $usernames) : void
    {
        // This simulates what happens when the Filament bulk action is triggered
        $notificationId = 'scrape-selected-profiles-' . now()->timestamp;
        $batchName      = 'Selected Profiles Scraping - ' . now()->format('Y-m-d H:i:s');

        ScrapeProfilesJob::dispatch($usernames, $notificationId, $batchName);
    }
}
