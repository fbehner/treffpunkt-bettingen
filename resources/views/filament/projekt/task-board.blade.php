<x-filament-panels::page>
    @php
        $columns = $this->columns();
        $accent = [
            'offen' => 'border-t-gray-400',
            'in_arbeit' => 'border-t-sky-500',
            'blockiert' => 'border-t-red-500',
            'erledigt' => 'border-t-emerald-500',
        ];
    @endphp

    {{-- Filter --}}
    <div class="flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-300">Arbeitspaket</span>
            <select wire:model.live="unit" class="rounded-lg border-gray-300 bg-white py-1.5 text-sm shadow-sm dark:border-white/10 dark:bg-white/5">
                <option value="">Alle</option>
                @foreach ($this->unitOptions() as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium text-gray-700 dark:text-gray-300">Verantwortlich</span>
            <select wire:model.live="person" class="rounded-lg border-gray-300 bg-white py-1.5 text-sm shadow-sm dark:border-white/10 dark:bg-white/5">
                <option value="">Alle</option>
                <option value="mine">Meine Aufgaben</option>
                <option value="none">Noch niemand</option>
                @foreach ($this->personOptions() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <p class="ml-auto hidden text-sm text-gray-500 md:block">Karten in eine andere Spalte ziehen, um den Status zu ändern. Anklicken zum Bearbeiten.</p>
    </div>

    {{-- Spalten --}}
    <div
        x-data="{ dragging: null, over: null }"
        class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
    >
        @foreach ($columns as $status => $column)
            <section
                wire:key="col-{{ $status }}"
                x-on:dragover.prevent="over = '{{ $status }}'"
                x-on:dragleave.self="over = null"
                x-on:drop.prevent="if (dragging) { $wire.moveTask(dragging, '{{ $status }}') } dragging = null; over = null"
                x-bind:class="over === '{{ $status }}' ? 'ring-2 ring-primary-500' : ''"
                class="flex min-h-48 flex-col gap-3 rounded-xl border-t-4 {{ $accent[$status] ?? 'border-t-gray-400' }} bg-gray-100 p-3 dark:bg-white/5"
                aria-label="Spalte {{ $column['label'] }}"
            >
                <header class="flex items-center justify-between px-1">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-200">{{ $column['label'] }}</h2>
                    <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $column['tasks']->count() }}</span>
                </header>

                @forelse ($column['tasks'] as $task)
                    <article
                        wire:key="task-{{ $task->id }}"
                        draggable="true"
                        x-on:dragstart="dragging = {{ $task->id }}; $event.dataTransfer.effectAllowed = 'move'"
                        x-on:dragend="dragging = null"
                        x-bind:class="dragging === {{ $task->id }} ? 'opacity-50' : ''"
                        class="cursor-grab rounded-lg bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:shadow-md active:cursor-grabbing dark:bg-gray-900 dark:ring-white/10"
                    >
                        <button
                            type="button"
                            wire:click="mountAction('editTask', { task: {{ $task->id }} })"
                            class="flex w-full flex-col gap-2 p-3 text-left"
                        >
                            @if ($task->unit)
                                <span class="self-start rounded bg-primary-50 px-1.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">{{ $task->unit->code ?: $task->unit->name }}</span>
                            @endif
                            <span class="font-medium leading-snug text-gray-950 dark:text-white">{{ $task->title }}</span>
                            <span class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                <span class="inline-flex items-center gap-1">
                                    <x-filament::icon icon="heroicon-m-user" class="size-3.5" />
                                    {{ $task->assignee?->name ?? 'noch offen' }}
                                </span>
                                @if ($task->due_on)
                                    <span @class(['inline-flex items-center gap-1', 'font-semibold text-red-600 dark:text-red-400' => $task->isOverdue()])>
                                        <x-filament::icon icon="heroicon-m-calendar" class="size-3.5" />
                                        {{ $task->due_on->format('d.m.Y') }}{{ $task->isOverdue() ? ' · überfällig' : '' }}
                                    </span>
                                @endif
                            </span>
                        </button>
                    </article>
                @empty
                    <p class="px-1 py-6 text-center text-sm text-gray-400">Keine Aufgaben</p>
                @endforelse
            </section>
        @endforeach
    </div>

    <p class="text-xs text-gray-500">In der Spalte „Erledigt“ stehen die Aufgaben der letzten 30 Tage. Alle Aufgaben findet ihr in der <a href="{{ \App\Filament\Projekt\Resources\ProjectTasks\ProjectTaskResource::getUrl('index') }}" class="font-medium text-primary-600 underline">Aufgabenliste</a>.</p>
</x-filament-panels::page>
