<?php

namespace App\Filament\Projekt\Resources\ProjectTasks\Pages;

use App\Filament\Projekt\Resources\ProjectTasks\ProjectTaskResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProjectTask extends CreateRecord
{
    protected static string $resource = ProjectTaskResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
