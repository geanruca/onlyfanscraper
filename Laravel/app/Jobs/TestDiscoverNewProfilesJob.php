<?php

namespace App\Jobs;

use App\Models\Profile;
use Exception;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TestDiscoverNewProfilesJob implements ShouldQueue
{
    use Queueable;
    use InteractsWithQueue;
    use SerializesModels;

    public int $timeout = 60; // 1 minute timeout for testing
    public int $tries   = 1; // Only try once for testing

    public function __construct(
        public int $targetCount = 5,
        public ?string $notificationId = null,
    ) {
        $this->onQueue('profile_scraper');
    }

    /**
     * Execute the job.
     */
    public function handle() : void
    {
        try {
            Log::info("Starting TEST discovery of {$this->targetCount} new profiles");

            $createdProfiles = [];

            // Create test profiles directly in database
            for ($i = 0; $i < $this->targetCount; $i++) {
                $username = 'test-profile-' . time() . '-' . $i;

                // Check if profile already exists
                $existing = Profile::where('username', $username)->first();
                if ($existing) {
                    $username = 'test-profile-' . time() . '-' . $i . '-alt';
                }

                $profile = Profile::create([
                    'username' => $username,
                    'name' => 'Test Profile ' . ($i + 1),
                    'bio' => 'This is a test profile created by the discovery job for demonstration purposes.',
                    'likes' => rand(100, 10000),
                    'followers' => rand(50, 5000),
                    'posts' => rand(10, 200),
                    'verified' => (bool) rand(0, 1),
                    'is_public' => true,
                    'is_private' => false,
                    'scraped_at' => now(),
                    'method' => 'test_discovery_job',
                ]);

                $createdProfiles[] = $username;
                Log::info("Created test profile: {$username}");
            }

            Log::info("Successfully created {$this->targetCount} test profiles: " . implode(', ', $createdProfiles));

            $notification = Notification::make()
                ->title('Profile Discovery Completed (TEST)')
                ->body("Successfully discovered and created {$this->targetCount} test profiles: " . implode(', ', $createdProfiles))
                ->success();

            if ($this->notificationId) {
                $notification->id($this->notificationId);
            }

            $notification->send();

        } catch (Exception $e) {
            Log::error('Failed to test discover new profiles: ' . $e->getMessage());

            $notification = Notification::make()
                ->title('Profile Discovery Failed (TEST)')
                ->body("Failed to discover profiles: {$e->getMessage()}")
                ->danger();

            if ($this->notificationId) {
                $notification->id($this->notificationId);
            }

            $notification->send();

            throw $e;
        }
    }
}