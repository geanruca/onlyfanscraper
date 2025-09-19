<?php

namespace App\Console\Commands;

use App\Jobs\DiscoverNewProfilesJob;
use App\Jobs\TestDiscoverNewProfilesJob;
use Illuminate\Console\Command;

class TestQueueCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:queue {count=1} {--real : Use real DiscoverNewProfilesJob instead of test version}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test queue by dispatching a job (use --real for actual scraping)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->argument('count');
        $useReal = $this->option('real');

        if ($useReal) {
            $this->info("Dispatching REAL DiscoverNewProfilesJob with count: {$count}");
            DiscoverNewProfilesJob::dispatch($count, 'test-' . now()->timestamp);
        } else {
            $this->info("Dispatching TEST DiscoverNewProfilesJob with count: {$count} (use --real for actual scraping)");
            TestDiscoverNewProfilesJob::dispatch($count, 'test-' . now()->timestamp);
        }

        $this->info('Job dispatched successfully!');

        return Command::SUCCESS;
    }
}
