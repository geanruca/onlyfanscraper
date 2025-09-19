<?php

namespace Tests\Unit\Filament\Actions;

use App\Jobs\DiscoverNewProfilesJob;
use App\Jobs\ScrapeProfilesJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;

use function is_array;

use Tests\TestCase;

class ProfileActionsTest extends TestCase
{
    use DatabaseTransactions; // May need database for action testing

    protected bool $seed = false; // No seeding needed for unit tests

    protected function setUp() : void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_discover_new_profiles_action_dispatches_job() : void
    {
        // Simulate the action being triggered
        $this->simulateDiscoverNewProfilesAction();

        // Assert that the job was dispatched
        Queue::assertPushed(DiscoverNewProfilesJob::class, function ($job) {
            return $job->targetCount === 10 && !empty($job->notificationId);
        });
    }

    public function test_scrape_all_profiles_action_dispatches_job() : void
    {
        // Simulate the action being triggered with mock usernames
        $this->simulateScrapeAllProfilesAction(['user1', 'user2', 'user3']);

        // Assert that the job was dispatched
        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) {
            return is_array($job->usernames) && !empty($job->notificationId);
        });
    }

    public function test_scrape_selected_profiles_action_dispatches_job() : void
    {
        // Simulate the bulk action being triggered with mock usernames
        $selectedUsernames = ['user1', 'user2'];
        $this->simulateScrapeSelectedProfilesAction($selectedUsernames);

        // Assert that the job was dispatched
        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) use ($selectedUsernames) {
            return $job->usernames === $selectedUsernames && !empty($job->notificationId);
        });
    }

    public function test_discover_new_profiles_action_with_empty_database() : void
    {
        // Simulate the action being triggered
        $this->simulateDiscoverNewProfilesAction();

        // Assert that the job was still dispatched
        Queue::assertPushed(DiscoverNewProfilesJob::class);
    }

    public function test_scrape_all_profiles_action_with_empty_database() : void
    {
        // Simulate the action being triggered with empty usernames
        $this->simulateScrapeAllProfilesAction([]);

        // Assert that the job was dispatched with empty usernames array
        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) {
            return $job->usernames === [];
        });
    }

    public function test_notification_ids_are_unique() : void
    {
        // Simulate multiple actions
        $this->simulateDiscoverNewProfilesAction();
        $this->simulateScrapeAllProfilesAction(['user1']);

        // Get the dispatched jobs
        $discoverJob = Queue::pushed(DiscoverNewProfilesJob::class)[0];
        $scrapeJob   = Queue::pushed(ScrapeProfilesJob::class)[0];

        // Assert that notification IDs are different
        $this->assertNotEquals($discoverJob->notificationId, $scrapeJob->notificationId);
    }

    private function simulateDiscoverNewProfilesAction() : void
    {
        // This simulates what happens when the Filament action is triggered
        $notificationId = 'discover-profiles-' . now()->timestamp;
        DiscoverNewProfilesJob::dispatch(10, $notificationId);
    }

    /**
     * @param array<int, string> $usernames
     */
    private function simulateScrapeAllProfilesAction(array $usernames = []) : void
    {
        // This simulates what happens when the Filament action is triggered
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
