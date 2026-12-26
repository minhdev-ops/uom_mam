<?php

namespace App\Filament\Resources\IdeaRevisions\Pages;

use App\Filament\Resources\IdeaRevisions\IdeaRevisionResource;
use Filament\Resources\Pages\ListRecords;

class ListIdeaRevisions extends ListRecords
{
    protected static string $resource = IdeaRevisionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
