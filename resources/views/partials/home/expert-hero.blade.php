@php
    $showcaseProfiles = $loadShowcaseProfiles();
    $heading = e((string) $site->get('hero_heading'));
    $highlight = trim((string) $site->get('hero_highlight', 'innovation'));
    $headingHtml = $highlight === ''
        ? $heading
        : preg_replace('/'.preg_quote(e($highlight), '/').'/i', '<span class="text-brand-300">$0</span>', $heading, 1);
    $carouselButton = 'grid size-11 shrink-0 place-items-center rounded-full border border-white/25 text-white motion-safe:transition-colors hover:border-brand-300 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300';
    $showcasePages = $showcaseProfiles->chunk(3);
    $hasMultiplePages = $showcasePages->count() > 1;
@endphp

<section class="border-b border-brand-300/40 bg-[#102724] text-white">
    <div class="container-rich grid items-center gap-10 py-12 sm:py-16 lg:grid-cols-[0.75fr_1.25fr] lg:gap-12 lg:py-20">
        <div class="max-w-xl">
            <h1 class="font-display text-[1.75rem] font-bold leading-[1.16] tracking-[-0.025em] !text-white sm:text-4xl xl:text-[clamp(2.25rem,3vw,3rem)]">
                {!! $headingHtml !!}
            </h1>
            <p class="mt-5 max-w-lg text-base leading-relaxed text-white/80 sm:text-lg">
                {{ $site->get('hero_subheading') }}
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('consultancy.create') }}" class="group inline-flex min-h-12 items-center gap-4 rounded-full bg-[#dce8b8] py-1 pl-5 pr-1 text-sm font-bold text-[#102724] transition-colors hover:bg-[#edf4d6] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                    {{ __('site.actions.collaborate_with_us') }}
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#102724] text-white" aria-hidden="true">
                        <x-ui-icon name="arrow-up-right" class="size-4 motion-safe:transition-transform motion-safe:group-hover:translate-x-0.5" />
                    </span>
                </a>
                @ideasopen
                    <x-idea-action class="btn min-h-12 !rounded-full border border-white/40 !bg-transparent !text-white hover:!bg-white/10" icon="lightbulb" icon-first inverse />
                @endideasopen
            </div>
        </div>

        <section aria-label="{{ __('site.home.meet_experts') }}" class="min-w-0"
                 @if ($hasMultiplePages)
                     x-data="expertShowcase({{ $showcasePages->count() }})"
                     x-intersect:enter="inView = true; restartTimer()" x-intersect:leave="inView = false"
                     @mouseenter="hovered = true" @mouseleave="hovered = false; restartTimer()"
                     @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget); restartTimer()"
                 @endif>
            @if ($showcaseProfiles->isNotEmpty())
                <div id="home-expertise-profiles" class="grid isolate overflow-hidden" @if ($hasMultiplePages) :aria-live="rotating ? 'off' : 'polite'" @endif>
                    @foreach ($showcasePages as $profiles)
                        <div @class([
                            'grid w-full items-start gap-2 [grid-area:1/1] sm:gap-4 lg:gap-5',
                            'grid-cols-3' => $showcaseProfiles->count() >= 3,
                            'mx-auto max-w-xl grid-cols-2' => $showcaseProfiles->count() === 2,
                            'mx-auto max-w-xs grid-cols-1' => $showcaseProfiles->count() === 1,
                        ])
                             @if ($hasMultiplePages)
                                 x-show="current === {{ $loop->index }}"
                                 :class="{ 'expert-showcase-active': current === {{ $loop->index }} }"
                                 :aria-hidden="current !== {{ $loop->index }}"
                                 :inert="current !== {{ $loop->index }}"
                                 x-transition:leave="motion-safe:transition-opacity motion-safe:duration-200 motion-safe:ease-in"
                                 x-transition:leave-start="opacity-100"
                                 x-transition:leave-end="motion-safe:opacity-0"
                                 @unless ($loop->first) x-cloak @endunless
                             @endif>
                            @foreach ($profiles as $profile)
                                <article @class([
                                    'flex min-w-0 flex-col',
                                    'sm:mt-8' => $showcaseProfiles->count() >= 3 && $loop->index === 1,
                                    'sm:mt-4' => $showcaseProfiles->count() >= 3 && $loop->index === 2,
                                ])>
                                    <div @class([
                                        'expert-showcase-portrait relative grid aspect-[3/4] place-items-center overflow-hidden rounded-t-[2.75rem] rounded-b-xl sm:rounded-t-[4.5rem] sm:rounded-b-2xl',
                                        'bg-[#dbe5b9]' => $loop->index === 0,
                                        'bg-[#bad4cd]' => $loop->index === 1,
                                        'bg-[#eee0c2]' => $loop->index === 2,
                                    ])>
                                        @if ($profile['photo'])
                                            <img src="{{ $profile['photo'] }}" alt="" class="absolute inset-0 size-full object-cover object-top" @unless ($loop->parent->first) loading="lazy" @endunless>
                                        @else
                                            <span class="grid aspect-square w-2/3 max-w-28 place-items-center rounded-full border border-[#102724]/25 font-display text-2xl font-semibold leading-none tracking-[-0.06em] text-[#102724] sm:text-5xl" aria-hidden="true">{{ $profile['initials'] }}</span>
                                        @endif
                                    </div>
                                    <div class="expert-showcase-details mt-3 border-t border-white/25 pt-2.5 sm:mt-4 sm:pt-3">
                                        <p class="expert-showcase-category mb-1.5 text-[10px] leading-tight font-semibold text-[#dce8b8] [overflow-wrap:anywhere] sm:text-xs">{{ $profile['group'] }}</p>
                                        <h3 class="font-display text-xs font-bold leading-tight !text-white [overflow-wrap:anywhere] sm:text-lg">{{ $profile['name'] }}</h3>
                                        @if ($profile['role'])
                                            <p class="mt-1.5 text-[11px] leading-tight text-white/80 [overflow-wrap:anywhere] sm:text-sm">{{ $profile['role'] }}</p>
                                        @endif
                                        @if ($profile['area'])
                                            <p class="mt-1 text-xs leading-snug text-white/70 [overflow-wrap:anywhere]">{{ $profile['area'] }}</p>
                                        @endif
                                        @if ($profile['url'])
                                            <a href="{{ $profile['url'] }}" class="mt-1 inline-flex min-h-9 w-fit max-w-full items-center gap-1 py-1 text-[10px] leading-tight font-bold text-[#dce8b8] underline decoration-[#dce8b8]/50 underline-offset-4 hover:text-white focus-visible:outline-2 focus-visible:outline-brand-300 sm:text-xs">
                                                {{ __('site.cards.view_profile') }}
                                                <x-ui-icon name="arrow-up-right" class="size-3 shrink-0" aria-hidden="true" />
                                            </a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-5 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t border-white/20 pt-3 sm:mt-6">
                <div class="flex flex-wrap gap-x-4 gap-y-2">
                    <a href="{{ route('experts.index') }}" class="inline-flex min-h-10 items-center gap-1.5 text-xs font-semibold text-white hover:text-brand-300 hover:underline focus-visible:outline-2 focus-visible:outline-brand-300 sm:text-sm">{{ __('site.home.consultancy_experts') }} <x-ui-icon name="arrow-up-right" class="size-3.5" aria-hidden="true" /></a>
                    <a href="{{ route('innovation.index') }}" class="inline-flex min-h-10 items-center gap-1.5 text-xs font-semibold text-white hover:text-brand-300 hover:underline focus-visible:outline-2 focus-visible:outline-brand-300 sm:text-sm">{{ __('site.home.explore_innovation') }} <x-ui-icon name="arrow-up-right" class="size-3.5" aria-hidden="true" /></a>
                </div>
                @if ($hasMultiplePages)
                    <div x-cloak class="ml-auto flex items-center gap-2">
                        <span aria-hidden="true" class="mr-1 text-xs font-semibold tabular-nums text-white/70" x-text="(current + 1) + ' / ' + total"></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" aria-controls="home-expertise-profiles" @click="togglePlayback()"
                                    :aria-label="paused ? @js(__('site.home.play_profiles')) : @js(__('site.home.pause_profiles'))" class="{{ $carouselButton }}">
                                <x-ui-icon name="pause" x-show="!paused" class="size-5" aria-hidden="true" />
                                <x-ui-icon name="play" x-show="paused" class="size-5" aria-hidden="true" />
                            </button>
                            <button type="button" aria-controls="home-expertise-profiles" aria-label="{{ __('site.home.previous_profile') }}" @click="move(-1)" class="{{ $carouselButton }}">
                                <x-ui-icon name="arrow-right" class="size-4 rotate-180" aria-hidden="true" />
                            </button>
                            <button type="button" aria-controls="home-expertise-profiles" aria-label="{{ __('site.home.next_profile') }}" @click="move(1)"
                                    class="grid size-11 shrink-0 place-items-center rounded-full bg-[#dce8b8] text-[#102724] transition-colors hover:bg-[#edf4d6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300">
                                <x-ui-icon name="arrow-right" class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>
</section>
