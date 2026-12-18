<?php

namespace App\Filament\Projekt\Resources\ProjectPhases;

use App\Filament\Backoffice\Forms\SwissDate;
use App\Filament\Projekt\Resources\ProjectPhases\Pages\CreateProjectPhase;
use App\Filament\Projekt\Resources\ProjectPhases\Pages\EditProjectPhase;
use App\Filament\Projekt\Resources\ProjectPhases\Pages\ListProjectPhases;
use App\Models\ProjectPhase;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Phasen des Aufbauprojekts – nur Projektleitung. */
class ProjectPhaseResource extends Resource
{
    protected static ?string $model = ProjectPhase::class;

    protected static ?string $slug = 'phasen';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $navigationLabel = 'Phasen';

    protected static ?string $modelLabel = 'Phase';

    protected static ?string $pluralModelLabel = 'Phasen';

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 2;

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
                TextInput::make('number')->label('Nr.')->numeric()->minValue(1)->required(),
                TextInput::make('name')->label('Bezeichnung')->required()->columnSpan(3),
                SwissDate::make('starts_on')->label('Beginn')->required()->columnSpan(2),
                SwissDate::make('ends_on')->label('Ende')->required()->columnSpan(2)
                    ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                        $start = SwissDate::parse($get('starts_on'));
                        $end = SwissDate::parse($value);
                        if ($start && $end && $end->lt($start)) {
                            $fail('Das Ende liegt vor dem Beginn.');
                        }
                    }),
                Textarea::make('description')
                    ->label('Inhalte der Phase')
                    ->rows(5)
                    ->helperText('Ein Stichwort pro Zeile.')
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('number')
            ->columns([
                TextColumn::make('number')->label('Nr.'),
                TextColumn::make('name')->label('Phase')->weight('bold'),
                TextColumn::make('starts_on')->label('Beginn')->date('d.m.Y'),
                TextColumn::make('ends_on')->label('Ende')->date('d.m.Y'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjectPhases::route('/'),
            'create' => CreateProjectPhase::route('/create'),
            'edit' => EditProjectPhase::route('/{record}/edit'),
        ];
    }
}
