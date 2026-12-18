<?php

namespace App\Filament\Projekt\Resources\ProjectPhases\Pages;

use App\Filament\Projekt\Resources\ProjectPhases\ProjectPhaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectPhases extends ListRecords
{
    protected static string $resource = ProjectPhaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Phase erfassen'),
        ];
    }
}
