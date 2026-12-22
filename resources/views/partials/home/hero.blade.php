@php
    $isBangla = app()->getLocale() === 'bn';
    // Wrap the configured highlight word so the accent survives edits to the heading from the admin panel.
    $heading = e($isBangla ? 'UGV RICH-এর PR হয়ে প্রচারের মাধ্যমে আয় করুন।' : (string) $site->get('hero_heading'));
    $highlight = trim($isBangla ? 'PR' : (string) $site->get('hero_highlight', 'innovation'));

    $headingHtml = $highlight === ''
        ? $heading
        : preg_replace('/'.preg_quote(e($highlight), '/').'/i', '<span class="text-brand-300">$0</span>', $heading, 1);

    // The rotating kicker above the headline.
    $rotatingWords = __('site.home.rotate_words');

@endphp

<section class="hero-scene relative isolate overflow-hidden bg-ink-950" x-data="heroScene">

    {{-- Backdrop: brand glow, a faint grid, the drifting research network and
         a soft light that follows the pointer. All decorative. --}}
    <div class="absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute -right-40 top-10 h-[640px] w-[640px] rounded-full bg-brand-500/30 blur-[140px]"></div>
        <div class="absolute -left-40 bottom-0 h-[420px] w-[420px] rounded-full bg-navy-500/35 blur-[120px]"></div>
        <div class="grid-overlay absolute inset-0 text-white [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]"></div>
        <canvas x-ref="network" class="absolute inset-0 h-full w-full opacity-80 [mask-image:radial-gradient(ellipse_at_45%_50%,black_30%,transparent_80%)]"></canvas>
        <div class="hero-cursor-glow"></div>
    </div>

    <div class="container-rich grid items-center gap-12 pb-20 pt-16 lg:grid-cols-[1.05fr_1fr] lg:gap-16 lg:pb-24 lg:pt-24">
        <div class="max-w-xl">
            {{-- Kicker: "From idea to …" cycling through what RICH does. Screen
                 readers get the whole list once instead of the motion. --}}
            <p class="reveal mb-5 font-display text-[18px] font-semibold tracking-tight text-white/75 sm:text-[21px]"
               x-data="rotatingWord({{ count($rotatingWords) }})" x-intersect:enter="play()" x-intersect:leave="pause()">
                <span aria-hidden="true">
                    {{ __('site.home.rotate_lead') }}
                    <span class="rotator">
                        @foreach ($rotatingWords as $i => $word)
                            <span class="rotator-word text-highlight" :class="{ 'is-active': current === {{ $i }}, 'is-leaving': previous === {{ $i }} }"
                                  @if ($i === 0) data-first @endif>{{ $word }}</span>
                        @endforeach
                    </span>
                </span>
                <span class="sr-only">{{ __('site.home.rotate_lead') }} {{ implode(', ', $rotatingWords) }}</span>
            </p>

            <h1 data-split
                class="reveal font-display text-[28px] font-bold leading-[1.15] tracking-tight text-white sm:text-[36px] lg:text-[44px]">
                {!! $headingHtml !!}
            </h1>

            <p class="reveal mt-6 text-[16px] leading-[1.75] text-white/70 sm:text-[17px]" style="transition-delay: 120ms">
                {{ $site->get('hero_subheading') }}
            </p>

            <div class="hero-actions reveal mt-9 flex flex-wrap items-start gap-4">
                @if ($isBangla)
                    <a href="{{ route('affiliate.join') }}" class="btn hero-action hero-action-primary">
                        এখনই যোগ দিন
                        <x-ui-icon name="arrow-up-right" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    </a>
                @else
                <a href="{{ route('innovation.index') }}" class="btn hero-action hero-action-primary">
                    {{ __('site.home.explore_innovation') }}
                    <x-ui-icon name="arrow-up-right" class="h-4 w-4 shrink-0" aria-hidden="true" />
                </a>
                @ideasopen
                <x-idea-action class="btn hero-action hero-action-idea" icon="lightbulb" icon-first inverse />
                @endideasopen
                <a href="{{ route('consultancy.create') }}"
                   class="btn hero-action hero-action-consultancy">
                    {{ __('site.actions.collaborate_with_us') }}
                    <x-ui-icon name="arrow-up-right" class="h-4 w-4 shrink-0" aria-hidden="true" />
                </a>
                @endif
            </div>
        </div>

        @php($bangla = $isBangla)
        <div class="reveal relative mx-auto w-full max-w-[560px]">
            <div class="flex items-center justify-between text-xs font-semibold tracking-wide text-white/80">
                <span class="flex items-center gap-2"><span class="size-2 rounded-full bg-lime-300"></span>UGV SUN CAR</span>
                <span>{{ $bangla ? 'সৌরচালিত প্রোটোটাইপ' : 'Solar prototype' }}</span>
            </div>
            <div x-ref="suncar" class="relative aspect-square">
                <div data-solar-light aria-hidden="true"></div>
                <img hidden src="{{ asset('media/ugv-suncar.jpg') }}" alt="UGV Sun Car"
                     fetchpriority="high" class="absolute inset-0 my-auto w-full rounded-3xl">
            </div>
            <div hidden class="text-center">
                <div class="sun-views" role="group" aria-label="{{ $bangla ? 'গাড়ির দৃশ্য' : 'Car views' }}">
                    @foreach (($bangla ? ['মূল', 'সামনে', 'পাশে', 'পেছনে', 'উপরে'] : ['Home', 'Front', 'Side', 'Rear', 'Top']) as $index => $view)
                        <button type="button" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">{{ $view }}</button>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-white/70">↔ &nbsp; {{ $bangla ? 'ঘুরিয়ে দেখতে টানুন' : 'Drag to rotate' }} · 360°</p>
            </div>
        </div>
    </div>
</section>
