{{--
    YouTube-Video. Mit „embed“: Player wird erst nach einem Klick geladen (vorher keine
    Verbindung zu YouTube). Ohne: Klick öffnet das Video auf YouTube.
--}}
@php
    $id = \App\Support\Ui::youtubeId($data['url'] ?? null);
    $img = \App\Support\Ui::file($data['image'] ?? null);
    $title = filled($data['title'] ?? null) ? $data['title'] : 'Video';
    $embed = (bool) ($data['embed'] ?? false);
    $dark = ($data['background'] ?? null) === 'dunkel';
@endphp
@if ($id)
<section class="{{ \App\Support\Ui::section($data['background'] ?? null) }} py-12 sm:py-16" @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif>
    <div class="container-site grid items-center gap-8 lg:grid-cols-[1fr_1.55fr] lg:gap-12">
        <div>
            @include('blocks._heading', ['kickerClass' => $dark ? 'text-senf' : 'text-rost'])
            @if (filled($data['text'] ?? null))
                <p class="mt-5 max-w-md text-xl leading-relaxed {{ $dark ? 'text-creme/90' : '' }}">{{ $data['text'] }}</p>
            @endif
            @if (filled($data['note'] ?? null))
                <p class="mt-6 flex max-w-md gap-3 rounded-xl bg-senf px-4 py-3 text-[15px] leading-snug text-dunkel">
                    <span class="font-bold uppercase tracking-wider text-xs pt-0.5">Hinweis</span>
                    <span>{{ $data['note'] }}</span>
                </p>
            @endif
        </div>

        <figure>
            <div class="relative aspect-video overflow-hidden rounded-2xl bg-rost" @if ($embed) data-video="{{ $id }}" data-video-title="{{ $title }}" @endif>
                @php($coverClass = 'group absolute inset-0 flex h-full w-full cursor-pointer flex-col items-center justify-center gap-4 text-white no-underline hover:text-white')
                @if ($embed)
                    <button type="button" data-video-play class="{{ $coverClass }}" aria-label="{{ $title }} – Video abspielen (lädt YouTube)">
                @else
                    <a href="https://youtu.be/{{ $id }}" target="_blank" rel="noopener" class="{{ $coverClass }}" aria-label="{{ $title }} – Video auf YouTube öffnen (neues Fenster)">
                @endif
                    @if ($img)
                        <img src="{{ $img }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                        <span class="absolute inset-0 bg-dunkel/45 transition group-hover:bg-dunkel/30"></span>
                    @else
                        <span class="absolute inset-0 bg-[radial-gradient(circle_at_30%_20%,var(--color-senf)_0,transparent_45%),radial-gradient(circle_at_80%_90%,var(--color-rost-dunkel)_0,transparent_55%)] opacity-70"></span>
                    @endif
                    <span class="relative flex size-20 items-center justify-center rounded-full bg-white text-rost shadow-lg transition group-hover:scale-105 group-focus-visible:scale-105 sm:size-24">
                        <svg viewBox="0 0 24 24" class="ml-1 size-9 sm:size-11" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11.07-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z"/></svg>
                    </span>
                    <span class="display relative px-6 text-center text-2xl drop-shadow sm:text-3xl">{{ $title }}</span>
                @if ($embed)
                    </button>
                @else
                    </a>
                @endif
            </div>
            <figcaption class="mt-3 text-sm {{ $dark ? 'text-creme/75' : 'text-dunkel-weich' }}">
                @if ($embed)
                    Beim Abspielen wird das Video von YouTube geladen; dabei werden Daten an YouTube übertragen.
                    <a href="https://youtu.be/{{ $id }}" target="_blank" rel="noopener" class="{{ $dark ? 'text-creme hover:text-white' : '' }}">Direkt auf YouTube ansehen</a>
                @else
                    Der Film läuft auf YouTube und öffnet sich in einem neuen Fenster.
                @endif
            </figcaption>
        </figure>
    </div>
</section>
@endif
