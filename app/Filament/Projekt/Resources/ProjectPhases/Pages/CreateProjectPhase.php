<?php

namespace App\Filament\Projekt\Resources\ProjectPhases\Pages;

use App\Filament\Projekt\Resources\ProjectPhases\ProjectPhaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProjectPhase extends CreateRecord
{
    protected static string $resource = ProjectPhaseResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
