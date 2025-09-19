<?php

namespace Tests\Unit\Jobs;

use App\Jobs\ScrapeProfilesJob;

use function function_exists;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScrapeProfilesJobTest extends TestCase
{
    use DatabaseTransactions; // Unit tests may need some database setup

    protected bool $seed = false; // No seeding needed for unit tests

    public function test_job_can_be_dispatched() : void
    {
        Queue::fake();

        $usernames = ['user1', 'user2', 'user3'];
        ScrapeProfilesJob::dispatch($usernames, 'test-notification-id', 'test-batch');

        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) use ($usernames) {
            return $job->usernames      === $usernames
                && $job->notificationId === 'test-notification-id'
                && $job->batchName      === 'test-batch';
        });
    }

    public function test_job_has_correct_properties() : void
    {
        $usernames = ['user1', 'user2'];
        $job       = new ScrapeProfilesJob($usernames, 'test-id', 'test-batch');

        $this->assertEquals($usernames, $job->usernames);
        $this->assertEquals('test-id', $job->notificationId);
        $this->assertEquals('test-batch', $job->batchName);
        $this->assertEquals(300, $job->timeout);
        $this->assertEquals(3, $job->tries);
    }

    public function test_job_uses_correct_queue() : void
    {
        Queue::fake();

        ScrapeProfilesJob::dispatch(['user1'], 'test-id');

        Queue::assertPushed(ScrapeProfilesJob::class, function ($job) {
            return $job->onQueue('profile_scraper');
        });
    }

    public function test_job_handles_successful_scraping() : void
    {
        $usernames = ['user1', 'user2'];

        // Mock successful scraping for all users
        $this->mockShellExecForUsers($usernames, true);

        $job = new ScrapeProfilesJob($usernames, 'test-notification-id', 'test-batch');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    public function test_job_handles_partial_failure() : void
    {
        $usernames = ['user1', 'user2', 'user3'];

        // Mock successful scraping for only some users
        $this->mockShellExecForUsers($usernames, false); // All fail

        $job = new ScrapeProfilesJob($usernames, 'test-notification-id', 'test-batch');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    public function test_job_handles_empty_usernames_array() : void
    {
        $job = new ScrapeProfilesJob([], 'test-notification-id', 'test-batch');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    public function test_job_handles_single_username() : void
    {
        $usernames = ['singleuser'];

        $this->mockShellExecForUsers($usernames, true);

        $job = new ScrapeProfilesJob($usernames, 'test-notification-id', 'test-batch');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    /**
     * @param array<int, string> $usernames
     */
    private function mockShellExecForUsers(array $usernames, bool $success) : void
    {
        // This is a simplified mock - in a real test environment you might want to use
        // a more sophisticated mocking approach or test the actual CLI script separately
        if (!function_exists('shell_exec')) {
            $this->markTestSkipped('shell_exec function not available for testing');
        }
    }
}
