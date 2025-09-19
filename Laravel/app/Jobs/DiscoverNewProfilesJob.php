<?php

namespace App\Jobs;

use Exception;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DiscoverNewProfilesJob implements ShouldQueue
{
    use Queueable;
    use InteractsWithQueue;
    use SerializesModels;

    public int $timeout = 1800; // 30 minutes timeout
    public int $tries   = 1; // Only try once for discovery

    public function __construct(
        public int $targetCount = 10,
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
            Log::info("Starting discovery of {$this->targetCount} new profiles");

            // Run the CLI script
            $command = 'php ' . base_path('bin/scrape-to-get-profiles') . ' --count=' . $this->targetCount . ' --json';
            $output  = shell_exec($command . ' 2>&1');

            if ($output) {
                $result = json_decode($output, true);
                if ($result && $result['success']) {
                    Log::info("Successfully discovered {$result['discovered_count']} new profiles");

                    $notification = Notification::make()
                        ->title('Profile Discovery Completed')
                        ->body("Successfully discovered and stored {$result['discovered_count']} new profiles: " . implode(', ', $result['profiles']))
                        ->success();

                    if ($this->notificationId) {
                        $notification->id($this->notificationId);
                    }

                    $notification->send();
                } else {
                    Log::warning('Profile discovery failed or returned no results');

                    $notification = Notification::make()
                        ->title('Profile Discovery Failed')
                        ->body('Failed to discover new profiles. Check the logs for details.')
                        ->danger();

                    if ($this->notificationId) {
                        $notification->id($this->notificationId);
                    }

                    $notification->send();
                }
            } else {
                Log::error('Discovery script failed to execute');

                $notification = Notification::make()
                    ->title('Profile Discovery Failed')
                    ->body('The discovery script failed to execute.')
                    ->danger();

                if ($this->notificationId) {
                    $notification->id($this->notificationId);
                }

                $notification->send();
            }
        } catch (Exception $e) {
            Log::error('Failed to discover new profiles: ' . $e->getMessage());

            $notification = Notification::make()
                ->title('Profile Discovery Failed')
                ->body("Failed to discover new profiles: {$e->getMessage()}")
                ->danger();

            if ($this->notificationId) {
                $notification->id($this->notificationId);
            }

            $notification->send();

            throw $e;
        }
    }
}
