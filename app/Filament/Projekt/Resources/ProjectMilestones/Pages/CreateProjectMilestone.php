<?php

namespace App\Filament\Projekt\Resources\ProjectMilestones\Pages;

use App\Filament\Projekt\Resources\ProjectMilestones\ProjectMilestoneResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProjectMilestone extends CreateRecord
{
    protected static string $resource = ProjectMilestoneResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
