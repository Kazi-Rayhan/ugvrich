@php
    $heading = e((string) $site->get('hero_heading'));
    $highlight = trim((string) $site->get('hero_highlight', 'innovation'));
    $headingHtml = $highlight === ''
        ? $heading
        : preg_replace('/'.preg_quote(e($highlight), '/').'/i', '<span class="text-brand-300">$0</span>', $heading, 1);
@endphp

<section class="border-b-4 border-brand-400 bg-navy-900 text-white">
    <div class="container-rich grid items-center gap-10 py-12 sm:py-16 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16 lg:py-20">
        <div class="max-w-xl">
            <h1 class="font-display text-4xl font-bold leading-[1.12] tracking-tight !text-white sm:text-5xl">
                {!! $headingHtml !!}
            </h1>
            <p class="mt-5 max-w-lg text-base leading-relaxed text-white/80 sm:text-lg">
                {{ $site->get('hero_subheading') }}
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('consultancy.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-brand-300 px-4 py-2 text-sm font-bold text-navy-950 hover:bg-brand-200 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                    {{ __('site.actions.collaborate_with_us') }}
                    <x-ui-icon name="arrow-up-right" class="h-4 w-4" aria-hidden="true" />
                </a>
                @ideasopen
                    <x-idea-action class="btn border border-white/30 !bg-transparent !text-white" icon="lightbulb" icon-first inverse />
                @endideasopen
            </div>
        </div>

        <section aria-labelledby="home-expertise-title" class="min-w-0 overflow-hidden rounded-[1.75rem] border border-navy-100 bg-white text-navy-900 shadow-xl"
                 @if ($showcaseProfiles->count() > 1)
                     x-data="expertShowcase({{ $showcaseProfiles->count() }})"
                     x-intersect:enter="inView = true; restartTimer()" x-intersect:leave="inView = false"
                     @mouseenter="hovered = true" @mouseleave="hovered = false; restartTimer()"
                     @focusin="focused = true" @focusout="focused = $el.contains($event.relatedTarget); restartTimer()"
                 @endif>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-navy-900/15 px-4 py-3 sm:px-6 sm:py-4">
                <h2 id="home-expertise-title" class="font-display text-xl font-bold !text-navy-900 sm:text-2xl">{{ __('site.home.meet_experts') }}</h2>
                @if ($showcaseProfiles->count() > 1)
                    <div x-cloak class="flex items-center gap-2">
                        <span aria-hidden="true" class="mr-1 text-xs font-semibold tabular-nums text-ink-600" x-text="(current + 1) + ' / ' + total"></span>
                        <button type="button" aria-controls="home-expertise-profiles"
                                :aria-label="paused ? @js(__('site.home.play_profiles')) : @js(__('site.home.pause_profiles'))"
                                @click="togglePlayback()"
                                class="grid size-11 place-items-center rounded-full border border-navy-900/20 text-navy-900 transition-colors hover:bg-brand-100 focus-visible:outline-2 focus-visible:outline-brand-700">
                            <x-ui-icon name="pause" x-show="!paused" class="size-5" aria-hidden="true" />
                            <x-ui-icon name="play" x-show="paused" class="size-5" aria-hidden="true" />
                        </button>
                        <button type="button" aria-controls="home-expertise-profiles" aria-label="{{ __('site.home.previous_profile') }}"
                                @click="move(-1)"
                                class="grid size-11 place-items-center rounded-full border border-navy-900/20 text-navy-900 transition-colors hover:bg-brand-100 focus-visible:outline-2 focus-visible:outline-brand-700">
                            <x-ui-icon name="arrow-right" class="size-4 rotate-180" aria-hidden="true" />
                        </button>
                        <button type="button" aria-controls="home-expertise-profiles" aria-label="{{ __('site.home.next_profile') }}"
                                @click="move(1)"
                                class="grid size-11 place-items-center rounded-full bg-navy-900 text-white transition-colors hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                            <x-ui-icon name="arrow-right" class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                @endif
            </div>

            @if ($showcaseProfiles->isNotEmpty())
                <div id="home-expertise-profiles" class="grid isolate overflow-hidden bg-[#e8efe8]" @if ($showcaseProfiles->count() > 1) :aria-live="rotating ? 'off' : 'polite'" @endif>
                    @foreach ($showcaseProfiles as $profile)
                        <article class="expert-showcase-slide relative grid min-h-80 min-w-0 grid-cols-[1fr_4fr_1fr] grid-rows-[1fr_auto] items-end px-4 pt-5 pb-5 text-navy-900 [grid-area:1/1] sm:min-h-96 sm:px-7"
                                 @if ($showcaseProfiles->count() > 1)
                                     x-show="current === {{ $loop->index }}"
                                     :class="{ 'expert-showcase-active': current === {{ $loop->index }} }"
                                     :aria-hidden="current !== {{ $loop->index }}"
                                     :inert="current !== {{ $loop->index }}"
                                     x-transition:leave="motion-safe:transition-opacity motion-safe:duration-300 motion-safe:ease-in"
                                     x-transition:leave-start="opacity-100"
                                     x-transition:leave-end="motion-safe:opacity-0"
                                     @unless ($loop->first) x-cloak @endunless
                                 @endif>
                            <div class="expert-showcase-portrait relative col-start-2 row-span-2 row-start-1 grid h-full min-h-64 place-items-center overflow-hidden rounded-[1.75rem] bg-[#cbdacb] sm:min-h-80">
                                @if ($profile['photo'])
                                    <img src="{{ $profile['photo'] }}" alt="" class="absolute inset-0 size-full object-cover object-top" @unless ($loop->first) loading="lazy" @endunless>
                                @else
                                    <span class="grid aspect-square w-3/4 max-w-36 place-items-center rounded-full border border-navy-900/30 font-display text-3xl font-bold tracking-tight text-navy-900 sm:text-5xl" aria-hidden="true">{{ $profile['initials'] }}</span>
                                @endif
                            </div>
                            <p class="expert-showcase-category z-10 col-span-2 col-start-1 row-start-1 mb-4 w-fit max-w-full self-end rounded-full bg-navy-900 px-3 py-2 text-xs font-bold text-white shadow-md sm:px-4">{{ $profile['group'] }}</p>
                            <div class="expert-showcase-details z-10 col-span-3 col-start-1 row-start-2 mb-1 ml-auto w-[85%] min-w-0 rounded-2xl border border-navy-100 bg-white px-4 py-3 shadow-lg sm:w-[72%] sm:px-5 sm:py-4">
                                <h3 class="break-words font-display text-xl font-bold leading-tight !text-navy-900 sm:text-2xl">{{ $profile['name'] }}</h3>
                                @if ($profile['role'])
                                    <p class="mt-2 break-words text-sm leading-snug sm:text-base">{{ $profile['role'] }}</p>
                                @endif
                                @if ($profile['area'])
                                    <p class="mt-1 break-words text-xs leading-snug text-ink-600 sm:text-sm">{{ $profile['area'] }}</p>
                                @endif
                                @if ($profile['url'])
                                    <a href="{{ $profile['url'] }}" class="mt-3 inline-flex w-fit items-center gap-2 rounded-full bg-navy-900 px-3 py-2 text-xs font-bold text-white hover:bg-brand-700">
                                        {{ __('site.cards.view_profile') }}
                                        <x-ui-icon name="arrow-up-right" class="size-4 shrink-0" aria-hidden="true" />
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-navy-900/15 px-4 py-4 sm:px-6">
                <a href="{{ route('experts.index') }}" class="text-sm font-semibold text-brand-700 underline underline-offset-4 hover:text-navy-900">{{ __('site.home.consultancy_experts') }}</a>
                <a href="{{ route('innovation.index') }}" class="text-sm font-semibold text-brand-700 underline underline-offset-4 hover:text-navy-900">{{ __('site.home.explore_innovation') }}</a>
            </div>
        </section>
    </div>
</section>
