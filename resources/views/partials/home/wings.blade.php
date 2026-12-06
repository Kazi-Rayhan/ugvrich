@php
    $servicesVideo = $site->get('services_video');

    $wings = [
        [
            'key' => 'consultancy', 'url' => route('services.index'), 'icon' => 'briefcase',
            'image' => asset('media/pillars/consultancy.jpg'),
            'video' => $servicesVideo ? Storage::url($servicesVideo) : null,
            'accent' => 'border-t-gold-400 [--wing-edge:var(--color-gold-700)]',
            'icon_style' => 'bg-gold-100 text-gold-700',
            'button' => 'bg-gold-700 hover:bg-ink-950',
        ],
        [
            'key' => 'research', 'url' => route('research'), 'icon' => 'beaker',
            'image' => asset('media/pillars/research.jpg'), 'video' => null,
            'accent' => 'border-t-navy-500 [--wing-edge:var(--color-navy-600)]',
            'icon_style' => 'bg-navy-50 text-navy-700',
            'button' => 'bg-navy-600 hover:bg-navy-800',
        ],
        [
            'key' => 'innovation', 'url' => route('innovation.index'), 'icon' => 'lightbulb',
            'image' => asset('media/pillars/innovation.jpg'), 'video' => null,
            'accent' => 'border-t-brand-500 [--wing-edge:var(--color-brand-700)]',
            'icon_style' => 'bg-brand-50 text-brand-700',
            'button' => 'bg-brand-700 hover:bg-brand-900',
        ],
    ];
@endphp

<section id="wings" aria-labelledby="wings-title" class="bg-[#f7f4eb] py-16 sm:py-24">
    <div class="container-rich">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="reveal eyebrow">{{ __('site.home.wings_eyebrow') }}</p>
                <h2 id="wings-title" data-split class="reveal mt-5 font-display text-[32px] font-bold leading-tight tracking-[-0.02em] text-ink-950 sm:text-[46px]">
                    {!! __('site.home.wings_title') !!}
                </h2>
            </div>
            <p class="reveal max-w-md text-base leading-relaxed text-ink-700">{{ __('site.home.wings_lead') }}</p>
        </div>

        <div class="mt-9 grid gap-9 md:grid-cols-3 md:gap-6 lg:mt-12 lg:gap-8">
            @foreach ($wings as $i => $wing)
                <article data-tilt class="wing-tile group reveal flex min-w-0 flex-col rounded-3xl border border-t-4 border-ink-200 {{ $wing['accent'] }}"
                   style="transition-delay: {{ min($i * 70, 280) }}ms">

                    <div class="wing-tile-media relative mx-2.5 mt-2.5 aspect-[16/9] overflow-hidden rounded-2xl bg-navy-100">
                        @if ($wing['video'])
                            <video class="pointer-events-none absolute inset-0 h-full w-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105"
                                   muted loop playsinline preload="none" poster="{{ $wing['image'] }}"
                                   x-data
                                   x-intersect:enter="if (! matchMedia('(prefers-reduced-motion: reduce)').matches) $el.play().catch(() => {})"
                                   x-intersect:leave="$el.pause()"
                                   aria-hidden="true" tabindex="-1">
                                <source src="{{ $wing['video'] }}" type="{{ str_ends_with(strtolower($wing['video']), '.webm') ? 'video/webm' : 'video/mp4' }}">
                            </video>
                        @else
                            <img src="{{ $wing['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async"
                                 class="pointer-events-none absolute inset-0 h-full w-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105">
                        @endif
                    </div>
                    <div class="relative flex flex-1 flex-col px-5 pb-6 lg:px-7 lg:pb-7">
                        <span class="wing-tile-icon -mt-6 flex h-12 w-12 items-center justify-center rounded-xl {{ $wing['icon_style'] }}" aria-hidden="true">
                            <x-ui-icon :name="$wing['icon']" class="h-6 w-6" />
                        </span>
                        <h3 class="mt-4 font-display text-2xl font-bold leading-tight tracking-tight text-ink-950">
                            {{ __('site.home.wings.'.$wing['key'].'.title') }}
                        </h3>
                        <p class="mb-6 mt-2 text-sm leading-relaxed text-ink-700 lg:text-[15px]">
                            {{ __('site.home.wings.'.$wing['key'].'.body') }}
                        </p>
                        <a href="{{ $wing['url'] }}" class="wing-tile-button mt-auto inline-flex min-h-12 items-center justify-between gap-3 rounded-xl px-4 py-3 text-sm font-bold !text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink-950 {{ $wing['button'] }}">
                            {{ __('site.home.wings.'.$wing['key'].'.cta') }}
                            <x-ui-icon name="arrow-up-right" class="h-4 w-4 shrink-0" aria-hidden="true" />
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
