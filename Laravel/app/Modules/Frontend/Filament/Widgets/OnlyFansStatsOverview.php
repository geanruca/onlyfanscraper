<?php

namespace App\Modules\Frontend\Filament\Widgets;

use App\Models\Profile;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OnlyFansStatsOverview extends BaseWidget
{
    protected function getStats() : array
    {
        return [
            Stat::make('Total Profiles', Profile::count())
                ->description('All scraped profiles')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make('Verified Profiles', Profile::where('verified', true)->count())
                ->description('Verified OnlyFans creators')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('Public Profiles', Profile::where('is_public', true)->count())
                ->description('Publicly accessible profiles')
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color('info'),

            Stat::make('Total Likes', number_format(Profile::sum('likes')))
                ->description('Combined likes across all profiles')
                ->descriptionIcon('heroicon-m-heart')
                ->color('danger'),
        ];
    }
}
