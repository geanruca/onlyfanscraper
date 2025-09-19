<?php

namespace App\Modules\Frontend\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class BatchProgressWidget extends BaseWidget
{
    protected function getStats() : array
    {
        $totalBatches     = DB::table('job_batches')->count();
        $pendingBatches   = DB::table('job_batches')->where('pending_jobs', '>', 0)->count();
        $completedBatches = DB::table('job_batches')->where('pending_jobs', 0)->where('failed_jobs', 0)->count();
        $failedBatches    = DB::table('job_batches')->where('failed_jobs', '>', 0)->count();

        return [
            Stat::make('Total Batches', $totalBatches)
                ->description('All scraping batches')
                ->color('primary'),
            Stat::make('Pending Batches', $pendingBatches)
                ->description('Currently processing')
                ->color('warning'),
            Stat::make('Completed Batches', $completedBatches)
                ->description('Successfully finished')
                ->color('success'),
            Stat::make('Failed Batches', $failedBatches)
                ->description('Had failures')
                ->color('danger'),
        ];
    }
}
