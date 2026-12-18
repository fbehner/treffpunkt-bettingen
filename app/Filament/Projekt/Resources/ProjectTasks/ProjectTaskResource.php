<?php

namespace App\Filament\Projekt\Resources\ProjectTasks;

use App\Filament\Projekt\Resources\ProjectTasks\Pages\CreateProjectTask;
use App\Filament\Projekt\Resources\ProjectTasks\Pages\EditProjectTask;
use App\Filament\Projekt\Resources\ProjectTasks\Pages\ListProjectTasks;
use App\Filament\Projekt\Resources\ProjectTasks\Schemas\ProjectTaskForm;
use App\Filament\Projekt\Resources\ProjectTasks\Tables\ProjectTasksTable;
use App\Models\ProjectTask;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProjectTaskResource extends Resource
{
    protected static ?string $model = ProjectTask::class;

    protected static ?string $slug = 'aufgaben';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $navigationLabel = 'Aufgabenliste';

    protected static ?string $modelLabel = 'Aufgabe';

    protected static ?string $pluralModelLabel = 'Aufgaben';

    protected static string|UnitEnum|null $navigationGroup = 'Planung';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return ProjectTasksTable::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return ProjectTaskForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectTasksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjectTasks::route('/'),
            'create' => CreateProjectTask::route('/create'),
            'edit' => EditProjectTask::route('/{record}/edit'),
        ];
    }
}
