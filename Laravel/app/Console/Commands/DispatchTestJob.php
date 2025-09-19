<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DispatchTestJob extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:dispatch-test-job';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch a test job to verify queue system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        \App\Jobs\TestQueueJob::dispatch()->onQueue('scout');
        $this->info('Test job dispatched to scout queue successfully!');
    }
}
