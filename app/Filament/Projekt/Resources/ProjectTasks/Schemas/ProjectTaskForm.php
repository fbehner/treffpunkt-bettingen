<?php

namespace App\Filament\Projekt\Resources\ProjectTasks\Schemas;

use App\Filament\Backoffice\Forms\SwissDate;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\ProjectUnit;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Formular einer Aufgabe – in der Aufgabenliste und im Kanban-Board.
 */
class ProjectTaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(self::components());
    }

    public static function components(): array
    {
        return [
            TextInput::make('title')
                ->label('Aufgabe')
                ->required()
                ->maxLength(200),
            Textarea::make('description')
                ->label('Beschreibung')
                ->rows(3),
            Grid::make(2)->schema([
                Select::make('assignee_id')
                    ->label('Verantwortlich')
                    ->options(fn () => User::projectMembers()->pluck('name', 'id'))
                    ->searchable()
                    ->placeholder('noch offen')
                    ->helperText('Die Person erhält eine E-Mail.'),
                Select::make('project_unit_id')
                    ->label('Arbeitspaket')
                    ->options(fn () => ProjectUnit::options())
                    ->placeholder('–'),
                Select::make('status')
                    ->label('Status')
                    ->options(ProjectTask::STATUSES)
                    ->default('offen')
                    ->required()
                    ->selectablePlaceholder(false)
                    ->native(false),
                Select::make('project_phase_id')
                    ->label('Phase')
                    ->options(fn () => ProjectPhase::query()->orderBy('number')->get()->mapWithKeys(fn ($p) => [$p->id => $p->label()]))
                    ->placeholder('–'),
                SwissDate::make('starts_on')
                    ->label('Beginn')
                    ->helperText('Optional – für den Balken im Zeitplan.'),
                SwissDate::make('due_on')
                    ->label('Termin')
                    ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                        $start = SwissDate::parse($get('starts_on'));
                        $due = SwissDate::parse($value);
                        if ($start && $due && $due->lt($start)) {
                            $fail('Der Termin liegt vor dem Beginn.');
                        }
                    }),
            ]),
        ];
    }
}
