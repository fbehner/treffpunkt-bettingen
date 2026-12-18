<?php

namespace App\Filament\Projekt\Pages;

use App\Models\ProjectMilestone;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\ProjectUnit;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Zeitplan als Gantt-Chart: Phasen, Meilensteine und Aufgaben je Arbeitspaket.
 * Wird serverseitig als Raster nach Wochen gezeichnet (ohne Zusatzbibliothek).
 */
class Timeline extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Zeitplan';

    protected static ?string $title = 'Zeitplan';

    protected static ?string $slug = 'zeitplan';

    protected static string|UnitEnum|null $navigationGroup = 'Planung';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.projekt.timeline';

    protected Width|string|null $maxContentWidth = Width::Full;

    public bool $showDone = true;

    public static function canAccess(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    /** Alles, was die Ansicht braucht: Zeitraum, Wochen, Zeilen. */
    public function chart(): array
    {
        $phases = ProjectPhase::query()->orderBy('number')->get();
        $milestones = ProjectMilestone::query()->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->get();
        $tasks = ProjectTask::query()
            ->with(['unit', 'assignee'])
            ->where(fn ($q) => $q->whereNotNull('due_on')->orWhereNotNull('starts_on'))
            ->when(! $this->showDone, fn ($q) => $q->where('status', '!=', 'erledigt'))
            ->orderBy('starts_on')->orderBy('due_on')
            ->get();

        // Zeitraum: alles Datierte plus heute, auf ganze Wochen (Mo–So) gerundet
        $dates = collect([today()])
            ->merge($phases->pluck('starts_on'))->merge($phases->pluck('ends_on'))
            ->merge($milestones->pluck('due_on'))
            ->merge($tasks->pluck('starts_on'))->merge($tasks->pluck('due_on'))
            ->filter();

        $start = CarbonImmutable::parse($dates->min())->startOfWeek();
        $end = CarbonImmutable::parse($dates->max())->endOfWeek()->startOfDay();
        $days = $start->diffInDays($end) + 1;

        $weeks = [];
        for ($d = $start; $d->lte($end); $d = $d->addWeek()) {
            $weeks[] = $d;
        }

        // Position in Prozent der Gesamtbreite
        $pos = fn ($date) => round($start->diffInDays(CarbonImmutable::parse($date)->startOfDay()) / $days * 100, 3);
        $span = fn ($from, $to) => ['left' => $pos($from), 'width' => max(round((CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to)) + 1) / $days * 100, 3), 0.6)];

        // Aufgaben nach Arbeitspaket, Pakete in Organigramm-Reihenfolge
        $units = ProjectUnit::query()->orderBy('sort')->orderBy('id')->get()->keyBy('id');
        $groups = $tasks
            ->groupBy(fn (ProjectTask $t) => $t->project_unit_id ?? 0)
            ->sortBy(fn ($group, $unitId) => $unitId ? ($units[$unitId]->sort ?? 999) * 1000 + $unitId : PHP_INT_MAX)
            ->map(fn ($group, $unitId) => [
                'label' => $unitId && isset($units[$unitId]) ? $units[$unitId]->label() : 'Ohne Arbeitspaket',
                'tasks' => $group->map(fn (ProjectTask $t) => [
                    'task' => $t,
                    // Balken bei Beginn und Termin, sonst Punkt am Termin (bzw. Beginn)
                    'bar' => $t->starts_on && $t->due_on ? $span($t->starts_on, $t->due_on) : null,
                    'point' => $t->starts_on && $t->due_on ? null : $pos($t->due_on ?? $t->starts_on),
                ]),
            ]);

        return [
            'start' => $start,
            'end' => $end,
            'weeks' => collect($weeks)->map(fn ($w, $i) => [
                'date' => $w,
                'left' => $pos($w),
                'width' => round(7 / $days * 100, 3),
                'month' => $i === 0 || $w->day <= 7 ? $w->locale('de_CH')->isoFormat('MMMM YYYY') : null,
            ]),
            'today' => $pos(today()),
            'phases' => $phases->map(fn ($p) => ['phase' => $p, ...$span($p->starts_on, $p->ends_on)]),
            'milestones' => $milestones->whereNotNull('due_on')->map(fn ($m) => ['milestone' => $m, 'left' => $pos($m->due_on)]),
            'openMilestones' => $milestones->whereNull('due_on'),
            'groups' => $groups,
            'undated' => ProjectTask::query()->whereNull('due_on')->whereNull('starts_on')->where('status', '!=', 'erledigt')->count(),
        ];
    }
}
