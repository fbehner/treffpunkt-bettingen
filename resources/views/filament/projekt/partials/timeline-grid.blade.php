{{-- Hintergrund einer Zeile im Zeitplan: Wochenlinien und Heute-Linie. --}}
<div class="pointer-events-none absolute inset-0" aria-hidden="true">
    @foreach ($c['weeks'] as $week)
        <div class="absolute inset-y-0 border-l border-gray-100 dark:border-white/5" style="left: {{ $week['left'] }}%"></div>
    @endforeach
    <div class="absolute inset-y-0 z-[1] w-0.5 bg-red-500/70" style="left: {{ $c['today'] }}%"></div>
</div>
