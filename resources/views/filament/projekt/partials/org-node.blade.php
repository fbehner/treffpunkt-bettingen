{{-- Eine Einheit des Organigramms mit Partnern (seitlich) und Untereinheiten (darunter, umbrechend). --}}
@php
    $children = $tree->get($unit->id, collect());
    $partners = $children->where('kind', 'partner');
    $below = $children->where('kind', '!=', 'partner')->values();
    $style = match ($unit->kind) {
        'gremium' => 'bg-gray-900 text-white ring-gray-900 dark:bg-white dark:text-gray-900',
        'leitung' => 'bg-primary-600 text-white ring-primary-600',
        default => 'bg-white text-gray-900 ring-gray-950/10 dark:bg-gray-900 dark:text-white dark:ring-white/10',
    };
    $muted = in_array($unit->kind, ['gremium', 'leitung'], true) ? 'opacity-80' : 'text-gray-500 dark:text-gray-400';
@endphp

<div class="flex w-full flex-col items-center">
    <div class="flex flex-col items-center gap-3 2xl:flex-row 2xl:items-center 2xl:gap-0">
        {{-- Platzhalter links, damit die Einheit bei Partnern mittig bleibt --}}
        @if ($partners->isNotEmpty())
            <div class="hidden w-72 shrink-0 2xl:block"></div>
        @endif

        @include('filament.projekt.partials.org-box', ['unit' => $unit, 'style' => $style, 'muted' => $muted])

        @if ($partners->isNotEmpty())
            <div class="hidden h-px w-8 shrink-0 border-t-2 border-dashed border-gray-300 2xl:block dark:border-white/20"></div>
            <div class="flex w-64 shrink-0 flex-col gap-3">
                @foreach ($partners as $partner)
                    @include('filament.projekt.partials.org-box', [
                        'unit' => $partner,
                        'style' => 'bg-white/60 text-gray-900 ring-0 border-2 border-dashed border-gray-300 dark:bg-gray-900 dark:text-white dark:border-white/20',
                        'muted' => 'text-gray-500 dark:text-gray-400',
                    ])
                @endforeach
            </div>
        @endif
    </div>

    @if ($below->count() === 1)
        <div class="h-8 w-0.5 bg-gray-300 dark:bg-white/20"></div>
        @include('filament.projekt.partials.org-node', ['unit' => $below->first(), 'tree' => $tree])
    @elseif ($below->isNotEmpty())
        <div class="h-8 w-0.5 bg-gray-300 dark:bg-white/20"></div>
        <div class="grid w-full justify-items-center gap-4 rounded-2xl bg-gray-100 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10" style="grid-template-columns: repeat(auto-fit, minmax(16.5rem, 1fr))">
            @foreach ($below as $child)
                @include('filament.projekt.partials.org-node', ['unit' => $child, 'tree' => $tree])
            @endforeach
        </div>
    @endif
</div>
