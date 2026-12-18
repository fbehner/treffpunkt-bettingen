<x-filament-panels::page>
    @php
        $c = $this->chart();
        $barColor = [
            'offen' => 'bg-gray-400',
            'in_arbeit' => 'bg-sky-500',
            'blockiert' => 'bg-red-500',
            'erledigt' => 'bg-emerald-500',
        ];
        $phaseColor = ['bg-primary-200 dark:bg-primary-900', 'bg-amber-200 dark:bg-amber-900', 'bg-emerald-200 dark:bg-emerald-900', 'bg-sky-200 dark:bg-sky-900'];
    @endphp

    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-gray-600 dark:text-gray-400">
        @foreach (\App\Models\ProjectTask::STATUSES as $status => $label)
            <span class="inline-flex items-center gap-1.5"><span class="inline-block h-2.5 w-5 rounded {{ $barColor[$status] }}"></span>{{ $label }}</span>
        @endforeach
        <span class="inline-flex items-center gap-1.5"><span class="inline-block size-2.5 rotate-45 bg-gray-900 dark:bg-white"></span>Meilenstein</span>
        <span class="inline-flex items-center gap-1.5"><span class="inline-block h-3 w-0.5 bg-red-500"></span>Heute</span>
        <label class="ml-auto inline-flex items-center gap-2">
            <input type="checkbox" wire:model.live="showDone" class="rounded border-gray-300 text-primary-600 dark:border-white/20 dark:bg-white/5">
            Erledigte zeigen
        </label>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="grid" style="grid-template-columns: 16rem 1fr; min-width: max(100%, {{ 16 + count($c['weeks']) * 3 }}rem)">
            {{-- Kopfzeile: Monate und Kalenderwochen --}}
            <div class="sticky left-0 z-20 border-b border-r border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-500 dark:border-white/10 dark:bg-gray-900">&nbsp;</div>
            <div class="relative h-12 border-b border-gray-200 dark:border-white/10">
                @foreach ($c['weeks'] as $week)
                    <div class="absolute inset-y-0 border-l border-gray-100 dark:border-white/5" style="left: {{ $week['left'] }}%; width: {{ $week['width'] }}%">
                        @if ($week['month'])
                            <span class="absolute left-1 top-1 whitespace-nowrap text-xs font-semibold text-gray-700 dark:text-gray-200">{{ $week['month'] }}</span>
                        @endif
                        <span class="absolute bottom-1 left-1 whitespace-nowrap text-[10px] text-gray-400" title="Kalenderwoche ab {{ $week['date']->format('d.m.Y') }}">KW {{ $week['date']->isoWeek() }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Abschnitt: Phasen und Meilensteine --}}
            <div class="sticky left-0 z-20 col-span-2 border-b border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-white/10 dark:bg-white/5">Phasen und Meilensteine</div>

            @foreach ($c['phases'] as $i => $row)
                <div class="sticky left-0 z-10 border-b border-r border-gray-100 bg-white px-3 py-2 text-sm dark:border-white/5 dark:bg-gray-900">
                    <span class="font-semibold">{{ $row['phase']->label() }}</span>
                    <span class="block text-xs text-gray-500">{{ $row['phase']->starts_on->format('d.m.') }}–{{ $row['phase']->ends_on->format('d.m.Y') }}</span>
                </div>
                <div class="relative border-b border-gray-100 dark:border-white/5">
                    @include('filament.projekt.partials.timeline-grid', ['c' => $c])
                    <div
                        class="absolute top-2 bottom-2 flex items-center overflow-hidden rounded-md px-2 text-xs font-medium text-gray-800 dark:text-gray-100 {{ $phaseColor[$i % count($phaseColor)] }}"
                        style="left: {{ $row['left'] }}%; width: {{ $row['width'] }}%"
                        title="{{ $row['phase']->label() }}: {{ implode(' · ', $row['phase']->points()) }}"
                    ><span class="truncate">{{ $row['phase']->name }}</span></div>
                </div>
            @endforeach

            <div class="sticky left-0 z-10 border-b border-r border-gray-100 bg-white px-3 py-2 text-sm font-semibold dark:border-white/5 dark:bg-gray-900">Meilensteine</div>
            <div class="relative min-h-12 border-b border-gray-100 dark:border-white/5">
                @include('filament.projekt.partials.timeline-grid', ['c' => $c])
                @foreach ($c['milestones'] as $row)
                    <div class="absolute top-1/2 flex -translate-x-1/2 -translate-y-1/2 flex-col items-center" style="left: {{ $row['left'] }}%" title="{{ $row['milestone']->label() }} – {{ $row['milestone']->due_on->format('d.m.Y') }}">
                        <span @class(['size-3.5 rotate-45 ring-2 ring-white dark:ring-gray-900', 'bg-emerald-600' => $row['milestone']->is_done, 'bg-gray-900 dark:bg-white' => ! $row['milestone']->is_done])></span>
                        <span class="mt-1 whitespace-nowrap text-[11px] font-semibold">{{ $row['milestone']->code ?: \Illuminate\Support\Str::limit($row['milestone']->name, 14) }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Abschnitt: Aufgaben je Arbeitspaket --}}
            @forelse ($c['groups'] as $group)
                <div class="sticky left-0 z-20 col-span-2 border-b border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-white/10 dark:bg-white/5">{{ $group['label'] }}</div>
                @foreach ($group['tasks'] as $row)
                    @php($task = $row['task'])
                    <div class="sticky left-0 z-10 border-b border-r border-gray-100 bg-white px-3 py-1.5 text-sm dark:border-white/5 dark:bg-gray-900">
                        <span @class(['line-clamp-2 leading-snug', 'text-gray-400 line-through' => $task->status === 'erledigt'])>{{ $task->title }}</span>
                        <span class="block text-xs text-gray-500">{{ $task->assignee?->name ?? 'noch offen' }}@if ($task->due_on) · {{ $task->due_on->format('d.m.Y') }}@endif</span>
                    </div>
                    <div class="relative border-b border-gray-100 dark:border-white/5">
                        @include('filament.projekt.partials.timeline-grid', ['c' => $c])
                        @if ($row['bar'])
                            <div class="absolute top-1/2 h-3 -translate-y-1/2 rounded-full {{ $barColor[$task->status] ?? 'bg-gray-400' }}" style="left: {{ $row['bar']['left'] }}%; width: {{ $row['bar']['width'] }}%" title="{{ $task->title }}: {{ $task->starts_on->format('d.m.') }}–{{ $task->due_on->format('d.m.Y') }}"></div>
                        @else
                            <div class="absolute top-1/2 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white dark:ring-gray-900 {{ $barColor[$task->status] ?? 'bg-gray-400' }}" style="left: {{ $row['point'] }}%" title="{{ $task->title }}: Termin {{ ($task->due_on ?? $task->starts_on)->format('d.m.Y') }}"></div>
                        @endif
                    </div>
                @endforeach
            @empty
                <div class="col-span-2 px-3 py-6 text-center text-sm text-gray-500">Noch keine Aufgaben mit Termin.</div>
            @endforelse
        </div>
    </div>

    <div class="grid gap-4 text-sm md:grid-cols-2">
        @if ($c['openMilestones']->isNotEmpty())
            <div class="rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:ring-amber-500/20">
                <p class="font-semibold">Meilensteine ohne Datum</p>
                <ul class="mt-1 list-inside list-disc text-gray-700 dark:text-gray-300">
                    @foreach ($c['openMilestones'] as $m)
                        <li>{{ $m->label() }}@if ($m->description) – {{ $m->description }}@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($c['undated'] > 0)
            <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200 dark:bg-white/5 dark:ring-white/10">
                <p>{{ $c['undated'] }} offene {{ $c['undated'] === 1 ? 'Aufgabe hat' : 'Aufgaben haben' }} noch keinen Termin und {{ $c['undated'] === 1 ? 'erscheint' : 'erscheinen' }} deshalb nicht im Zeitplan.</p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
