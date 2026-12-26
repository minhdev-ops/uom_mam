<?php

namespace App\Filament\Resources\Showcases\Pages;

use App\Filament\Resources\Showcases\ShowcaseResource;
use Filament\Resources\Pages\ViewRecord;

class ViewShowcase extends ViewRecord
{
    protected static string $resource = ShowcaseResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
