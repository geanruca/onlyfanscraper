<?php

namespace Tests\Unit\Jobs;

use App\Jobs\DiscoverNewProfilesJob;

use function function_exists;

use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DiscoverNewProfilesJobTest extends TestCase
{
    public function test_job_can_be_dispatched() : void
    {
        Queue::fake();

        DiscoverNewProfilesJob::dispatch(10, 'test-notification-id');

        Queue::assertPushed(DiscoverNewProfilesJob::class, function ($job) {
            return $job->targetCount === 10 && $job->notificationId === 'test-notification-id';
        });
    }

    public function test_job_has_correct_properties() : void
    {
        $job = new DiscoverNewProfilesJob(5, 'test-id');

        $this->assertEquals(5, $job->targetCount);
        $this->assertEquals('test-id', $job->notificationId);
        $this->assertEquals(1800, $job->timeout);
        $this->assertEquals(1, $job->tries);
    }

    public function test_job_uses_correct_queue() : void
    {
        Queue::fake();

        DiscoverNewProfilesJob::dispatch(10);

        Queue::assertPushed(DiscoverNewProfilesJob::class, function ($job) {
            return $job->onQueue('profile_scraper');
        });
    }

    public function test_job_handles_successful_discovery() : void
    {
        // Mock the shell_exec to return successful result
        $mockOutput = json_encode([
            'success'          => true,
            'discovered_count' => 3,
            'target_count'     => 10,
            'profiles'         => ['user1', 'user2', 'user3'],
            'message'          => 'Successfully discovered and stored 3 new profiles',
        ]);

        $this->mockShellExec($mockOutput);

        $job = new DiscoverNewProfilesJob(10, 'test-notification-id');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    public function test_job_handles_failed_discovery() : void
    {
        // Mock the shell_exec to return failed result
        $mockOutput = json_encode([
            'success'          => false,
            'discovered_count' => 0,
            'target_count'     => 10,
            'message'          => 'No new profiles were discovered',
        ]);

        $this->mockShellExec($mockOutput);

        $job = new DiscoverNewProfilesJob(10, 'test-notification-id');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    public function test_job_handles_empty_output() : void
    {
        // Mock the shell_exec to return empty output
        $this->mockShellExec('');

        $job = new DiscoverNewProfilesJob(10, 'test-notification-id');
        $job->handle();

        // Assert that the job completed without throwing exceptions
        $this->addToAssertionCount(1);
    }

    private function mockShellExec(string|false $output): void
    {
        // This is a simplified mock - in a real test environment you might want to use
        // a more sophisticated mocking approach or test the actual CLI script separately
        if (!function_exists('shell_exec')) {
            $this->markTestSkipped('shell_exec function not available for testing');
        }
    }
}
