<?php

namespace App\Filament\Projekt\Resources\ProjectPhases\Pages;

use App\Filament\Projekt\Resources\ProjectPhases\ProjectPhaseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectPhase extends EditRecord
{
    protected static string $resource = ProjectPhaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => static::getResource()::canDelete($this->getRecord())),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
