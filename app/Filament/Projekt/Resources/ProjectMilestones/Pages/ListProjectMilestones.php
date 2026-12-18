<?php

namespace App\Filament\Projekt\Resources\ProjectMilestones\Pages;

use App\Filament\Projekt\Resources\ProjectMilestones\ProjectMilestoneResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectMilestones extends ListRecords
{
    protected static string $resource = ProjectMilestoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Meilenstein erfassen'),
        ];
    }
}
