{{-- Kasten einer Einheit im Organigramm. --}}
<article class="relative w-64 shrink-0 rounded-xl p-4 shadow-sm ring-1 {{ $style }}">
    @if (($unit->open_tasks_count ?? 0) > 0)
        <span class="absolute -right-2 -top-2 flex size-6 items-center justify-center rounded-full bg-amber-400 text-xs font-bold text-gray-900 shadow" title="Offene Aufgaben">{{ $unit->open_tasks_count }}</span>
    @endif
    <p class="text-[11px] font-semibold uppercase tracking-wider {{ $muted }}">
        {{ $unit->code ?: \App\Models\ProjectUnit::KINDS[$unit->kind] ?? '' }}@if ($unit->planned_size) · {{ $unit->planned_size }} {{ $unit->planned_size === 1 ? 'Person' : 'Personen' }}@endif
    </p>
    <h3 class="mt-0.5 text-base font-bold leading-tight">{{ $unit->name }}</h3>
    @if (filled($unit->description))
        <p class="mt-1.5 text-xs leading-snug {{ $muted }}">{{ $unit->description }}</p>
    @endif
    @if ($unit->members->isNotEmpty() || filled($unit->external_people))
        <ul class="mt-3 space-y-1 border-t border-current/10 pt-2 text-sm">
            @foreach ($unit->members as $member)
                <li class="flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-m-user" class="size-3.5 shrink-0 opacity-60" />
                    {{ $member->name }}
                </li>
            @endforeach
            @foreach ($unit->externalPeople() as $person)
                <li class="flex items-center gap-1.5 italic">
                    <x-filament::icon icon="heroicon-m-building-office" class="size-3.5 shrink-0 opacity-60" />
                    {{ $person }}
                </li>
            @endforeach
        </ul>
    @elseif ($unit->planned_size)
        <p class="mt-3 border-t border-current/10 pt-2 text-xs italic {{ $muted }}">noch nicht besetzt</p>
    @endif
</article>
