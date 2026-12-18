<?php

namespace App\Filament\Projekt\Resources\ProjectUnits;

use App\Filament\Projekt\Resources\ProjectUnits\Pages\CreateProjectUnit;
use App\Filament\Projekt\Resources\ProjectUnits\Pages\EditProjectUnit;
use App\Filament\Projekt\Resources\ProjectUnits\Pages\ListProjectUnits;
use App\Models\ProjectUnit;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Einheiten des Organigramms (Gremien, Leitung, Arbeitspakete, Partner) – nur Projektleitung.
 */
class ProjectUnitResource extends Resource
{
    protected static ?string $model = ProjectUnit::class;

    protected static ?string $slug = 'organigramm-einheiten';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Organigramm bearbeiten';

    protected static ?string $modelLabel = 'Einheit';

    protected static ?string $pluralModelLabel = 'Einheiten im Organigramm';

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 1;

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
            Section::make()->columns(3)->schema([
                TextInput::make('code')
                    ->label('Kürzel')
                    ->placeholder('z. B. AP1')
                    ->maxLength(20),
                TextInput::make('name')
                    ->label('Bezeichnung')
                    ->required()
                    ->columnSpan(2),
                Select::make('kind')
                    ->label('Art')
                    ->options(ProjectUnit::KINDS)
                    ->default('arbeitspaket')
                    ->required()
                    ->native(false)
                    ->helperText('Partner erscheinen seitlich neben der übergeordneten Einheit.'),
                Select::make('parent_id')
                    ->label('Untergeordnet unter')
                    ->options(fn (?ProjectUnit $record) => ProjectUnit::query()
                        ->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey()))
                        ->orderBy('sort')->get()->mapWithKeys(fn ($u) => [$u->id => $u->label()]))
                    ->placeholder('– oberste Ebene –'),
                TextInput::make('sort')
                    ->label('Reihenfolge')
                    ->numeric()
                    ->default(0),
                Textarea::make('description')
                    ->label('Aufgaben / Zuständigkeit')
                    ->rows(3)
                    ->columnSpanFull(),
            ]),
            Section::make('Personen')->columns(2)->schema([
                Select::make('members')
                    ->label('Mitglieder mit Konto')
                    ->relationship('members', 'name', fn (Builder $query) => $query->whereIn('users.id', User::projectMembers()->pluck('id')))
                    ->multiple()
                    ->preload()
                    ->helperText('Personen mit der Rolle Projektteam oder Projektleitung.'),
                Grid::make(1)->schema([
                    TextInput::make('planned_size')
                        ->label('Geplante Anzahl Personen')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(50),
                    Textarea::make('external_people')
                        ->label('Weitere Personen oder Stellen ohne Konto')
                        ->rows(3)
                        ->helperText('Eine pro Zeile, z. B. „Gemeinde Bettingen“.'),
                ])->columnSpan(1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')
                    ->label('Einheit')
                    ->state(fn (ProjectUnit $record) => $record->label())
                    ->weight('bold')
                    ->description(fn (ProjectUnit $record) => $record->description)
                    ->wrap(),
                TextColumn::make('kind')
                    ->label('Art')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ProjectUnit::KINDS[$state] ?? $state)
                    ->color('gray'),
                TextColumn::make('parent.name')
                    ->label('Unter')
                    ->placeholder('–'),
                TextColumn::make('members.name')
                    ->label('Personen')
                    ->listWithLineBreaks()
                    ->placeholder('–'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjectUnits::route('/'),
            'create' => CreateProjectUnit::route('/create'),
            'edit' => EditProjectUnit::route('/{record}/edit'),
        ];
    }
}
