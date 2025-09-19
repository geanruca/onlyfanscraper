<?php

namespace App\Modules\Frontend\Filament\Pages;

use App\Modules\Frontend\Filament\Widgets\BatchProgressWidget;
use App\Modules\Frontend\Filament\Widgets\OnlyFansInfoWidget;
use App\Modules\Frontend\Filament\Widgets\OnlyFansStatsOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'OnlyFans API Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getColumns() : int | string | array
    {
        return [
            'md' => 2,
            'xl' => 3,
        ];
    }

    public function getHeaderWidgets() : array
    {
        return [
            OnlyFansInfoWidget::class,
        ];
    }

    public function getWidgets() : array
    {
        return [
            OnlyFansStatsOverview::class,
            BatchProgressWidget::class,
        ];
    }
}
