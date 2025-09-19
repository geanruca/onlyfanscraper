<?php

namespace App\Modules\Frontend\Filament\Resources\ProfileResource\Pages;

use App\Modules\Frontend\Filament\Resources\ProfileResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProfile extends CreateRecord
{
    protected static string $resource = ProfileResource::class;
}
