<?php

namespace App\Filament\Projekt\Widgets;

use App\Models\ProjectTask;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Eigene offene Aufgaben auf der Startseite des Projektbereichs. */
class MyTasks extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Meine offenen Aufgaben';

    public static function canView(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ProjectTask::query()->open()->with('unit')->where('assignee_id', auth()->id()))
            ->defaultSort('due_on')
            ->paginated(false)
            ->emptyStateHeading('Keine offenen Aufgaben')
            ->emptyStateDescription('Im Aufgaben-Board seht ihr, was im Team ansteht.')
            ->columns([
                TextColumn::make('title')->label('Aufgabe')->weight('bold')->wrap()
                    ->description(fn (ProjectTask $record) => $record->unit?->label()),
                TextColumn::make('due_on')->label('Termin')->date('d.m.Y')->placeholder('–')
                    ->color(fn (ProjectTask $record) => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => ProjectTask::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ProjectTask::STATUS_COLORS[$state] ?? 'gray'),
            ]);
    }
}
