<?php

namespace App\Filament\Projekt\Resources\ProjectUnits\Pages;

use App\Filament\Projekt\Resources\ProjectUnits\ProjectUnitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjectUnits extends ListRecords
{
    protected static string $resource = ProjectUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Einheit erfassen'),
        ];
    }
}
