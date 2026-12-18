<x-filament-panels::page>
    @php($tree = $this->tree())

    @if ($tree->isEmpty())
        <p class="text-gray-500">Noch keine Einheiten erfasst.</p>
    @else
        <div class="pb-4">
            <div class="mx-auto flex max-w-7xl flex-col items-center">
                @foreach ($tree->get(0, collect())->where('kind', '!=', 'partner') as $root)
                    @include('filament.projekt.partials.org-node', ['unit' => $root, 'tree' => $tree])
                @endforeach
            </div>
        </div>

        <p class="text-xs text-gray-500">Zahl im Kreis: offene Aufgaben des Arbeitspakets. Personen in Kursivschrift haben kein Konto.</p>
    @endif
</x-filament-panels::page>
