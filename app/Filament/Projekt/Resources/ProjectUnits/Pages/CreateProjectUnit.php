<?php

namespace App\Filament\Projekt\Resources\ProjectUnits\Pages;

use App\Filament\Projekt\Resources\ProjectUnits\ProjectUnitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProjectUnit extends CreateRecord
{
    protected static string $resource = ProjectUnitResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
