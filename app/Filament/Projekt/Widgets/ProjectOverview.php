<?php

namespace App\Filament\Projekt\Widgets;

use App\Filament\Projekt\Pages\TaskBoard;
use App\Filament\Projekt\Pages\Timeline;
use App\Models\ProjectMilestone;
use App\Models\ProjectTask;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Kennzahlen auf der Startseite des Projektbereichs. */
class ProjectOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    protected function getStats(): array
    {
        $open = ProjectTask::query()->open();
        $overdue = (clone $open)->whereNotNull('due_on')->where('due_on', '<', today())->count();
        $mine = (clone $open)->where('assignee_id', auth()->id())->count();
        $next = ProjectMilestone::query()->where('is_done', false)->whereNotNull('due_on')->where('due_on', '>=', today())->orderBy('due_on')->first();

        return [
            Stat::make('Offene Aufgaben', (clone $open)->count())
                ->description((clone $open)->where('status', 'in_arbeit')->count().' in Arbeit · '.(clone $open)->where('status', 'blockiert')->count().' blockiert')
                ->url(TaskBoard::getUrl()),
            Stat::make('Meine offenen Aufgaben', $mine)
                ->description($overdue > 0 ? $overdue.' Aufgabe(n) im Team überfällig' : 'nichts überfällig')
                ->color($overdue > 0 ? 'danger' : 'success')
                ->url(TaskBoard::getUrl(['person' => 'mine'])),
            Stat::make('Nächster Meilenstein', $next ? $next->due_on->format('d.m.Y') : '–')
                ->description($next ? $next->label() : 'kein Termin offen')
                ->url(Timeline::getUrl()),
        ];
    }
}
