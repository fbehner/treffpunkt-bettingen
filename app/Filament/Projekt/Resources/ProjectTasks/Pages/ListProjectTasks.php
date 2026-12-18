<?php

namespace App\Filament\Projekt\Resources\ProjectTasks\Pages;

use App\Filament\Projekt\Resources\ProjectTasks\ProjectTaskResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectTasks extends ListRecords
{
    protected static string $resource = ProjectTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Aufgabe erfassen'),
        ];
    }
}
