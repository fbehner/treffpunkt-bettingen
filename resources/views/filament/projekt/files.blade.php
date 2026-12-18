<x-filament-panels::page>
    @php($current = $this->currentFolder())

    {{-- Pfad --}}
    <nav class="flex flex-wrap items-center gap-1 text-sm" aria-label="Ordnerpfad">
        <button type="button" wire:click="openFolder(null)" class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 font-medium text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-white/5">
            <x-filament::icon icon="heroicon-m-home" class="size-4" /> Ablage
        </button>
        @if ($current)
            @foreach ($current->trail() as $crumb)
                <x-filament::icon icon="heroicon-m-chevron-right" class="size-4 text-gray-400" />
                @if ($loop->last)
                    <span class="px-1.5 py-0.5 font-semibold">{{ $crumb->name }}</span>
                @else
                    <button type="button" wire:click="openFolder({{ $crumb->id }})" class="rounded px-1.5 py-0.5 font-medium text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-white/5">{{ $crumb->name }}</button>
                @endif
            @endforeach
        @endif
    </nav>

    {{-- Unterordner --}}
    @php($folders = $this->subfolders())
    @if ($folders->isNotEmpty())
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($folders as $f)
                <button type="button" wire:key="folder-{{ $f->id }}" wire:click="openFolder({{ $f->id }})" class="flex items-center gap-3 rounded-xl bg-white p-3 text-left shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-400 dark:bg-gray-900 dark:ring-white/10">
                    <x-filament::icon icon="heroicon-s-folder" class="size-8 shrink-0 text-amber-400" />
                    <span class="min-w-0">
                        <span class="block truncate font-semibold">{{ $f->name }}</span>
                        <span class="block text-xs text-gray-500">{{ $f->files_count }} {{ $f->files_count === 1 ? 'Datei' : 'Dateien' }}@if ($f->children_count) · {{ $f->children_count }} {{ $f->children_count === 1 ? 'Ordner' : 'Ordner' }}@endif</span>
                    </span>
                </button>
            @endforeach
        </div>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
