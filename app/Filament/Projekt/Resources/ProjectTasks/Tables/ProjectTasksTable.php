<?php

namespace App\Filament\Projekt\Resources\ProjectTasks\Tables;

use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\ProjectUnit;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProjectTasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('due_on')
            ->columns([
                TextColumn::make('title')
                    ->label('Aufgabe')
                    ->searchable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (ProjectTask $record) => $record->unit?->label()),
                TextColumn::make('assignee.name')
                    ->label('Verantwortlich')
                    ->placeholder('noch offen')
                    ->sortable(),
                TextColumn::make('due_on')
                    ->label('Termin')
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('–')
                    ->color(fn (ProjectTask $record) => $record->isOverdue() ? 'danger' : null)
                    ->description(fn (ProjectTask $record) => $record->isOverdue() ? 'überfällig' : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ProjectTask::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ProjectTask::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('phase.name')
                    ->label('Phase')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('done')
                    ->label('Erledigte')
                    ->placeholder('Alle')
                    ->trueLabel('Nur erledigte')
                    ->falseLabel('Ohne erledigte')
                    ->default(false)
                    ->queries(
                        true: fn (Builder $q) => $q->where('status', 'erledigt'),
                        false: fn (Builder $q) => $q->where('status', '!=', 'erledigt'),
                        blank: fn (Builder $q) => $q,
                    ),
                SelectFilter::make('project_unit_id')
                    ->label('Arbeitspaket')
                    ->options(fn () => ProjectUnit::options()),
                SelectFilter::make('assignee_id')
                    ->label('Verantwortlich')
                    ->options(fn () => User::projectMembers()->pluck('name', 'id')),
                SelectFilter::make('project_phase_id')
                    ->label('Phase')
                    ->options(fn () => ProjectPhase::query()->orderBy('number')->get()->mapWithKeys(fn ($p) => [$p->id => $p->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (ProjectTask $record) => self::canDelete($record)),
            ]);
    }

    /** Löschen: Projektleitung oder wer die Aufgabe erfasst hat. */
    public static function canDelete(ProjectTask $task): bool
    {
        $user = auth()->user();

        return $user?->isProjectLead() || ($task->created_by && $task->created_by === $user?->id);
    }
}
