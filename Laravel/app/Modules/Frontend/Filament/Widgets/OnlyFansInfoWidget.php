<?php

namespace App\Modules\Frontend\Filament\Widgets;

use Filament\Widgets\Widget;

class OnlyFansInfoWidget extends Widget
{
    protected static string $view = 'filament.widgets.onlyfans-info-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;
}
