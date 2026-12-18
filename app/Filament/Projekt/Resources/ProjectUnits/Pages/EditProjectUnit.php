<?php

namespace App\Filament\Projekt\Resources\ProjectUnits\Pages;

use App\Filament\Projekt\Resources\ProjectUnits\ProjectUnitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectUnit extends EditRecord
{
    protected static string $resource = ProjectUnitResource::class;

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
