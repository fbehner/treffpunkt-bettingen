<?php

namespace App\Filament\Projekt\Resources\ProjectMilestones;

use App\Filament\Backoffice\Forms\SwissDate;
use App\Filament\Projekt\Resources\ProjectMilestones\Pages\CreateProjectMilestone;
use App\Filament\Projekt\Resources\ProjectMilestones\Pages\EditProjectMilestone;
use App\Filament\Projekt\Resources\ProjectMilestones\Pages\ListProjectMilestones;
use App\Models\ProjectMilestone;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Entscheidpunkte und wichtige Termine – nur Projektleitung. */
class ProjectMilestoneResource extends Resource
{
    protected static ?string $model = ProjectMilestone::class;

    protected static ?string $slug = 'meilensteine';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?string $navigationLabel = 'Meilensteine';

    protected static ?string $modelLabel = 'Meilenstein';

    protected static ?string $pluralModelLabel = 'Meilensteine';

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isProjectLead() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(4)->schema([
                TextInput::make('code')->label('Kürzel')->placeholder('z. B. E1')->maxLength(20),
                TextInput::make('name')->label('Bezeichnung')->required()->columnSpan(3),
                SwissDate::make('due_on')
                    ->label('Datum')
                    ->helperText('Leer lassen, wenn der Termin noch offen ist.')
                    ->columnSpan(2),
                Toggle::make('is_done')->label('Erreicht')->inline(false)->columnSpan(2),
                Textarea::make('description')->label('Beschreibung')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_on')
            ->columns([
                TextColumn::make('code')->label('Kürzel')->placeholder('–'),
                TextColumn::make('name')->label('Meilenstein')->weight('bold')->wrap(),
                TextColumn::make('due_on')->label('Datum')->date('d.m.Y')->placeholder('Termin offen'),
                IconColumn::make('is_done')->label('Erreicht')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjectMilestones::route('/'),
            'create' => CreateProjectMilestone::route('/create'),
            'edit' => EditProjectMilestone::route('/{record}/edit'),
        ];
    }
}
