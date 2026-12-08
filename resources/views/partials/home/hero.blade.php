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
                <div id="home-expertise-profiles" class="grid overflow-hidden" @if ($showcaseProfiles->count() > 1) :aria-live="rotating ? 'off' : 'polite'" @endif>
                    @foreach ($showcaseProfiles as $profile)
                        <article class="min-w-0 bg-white text-navy-900 [grid-area:1/1]"
                                 @if ($showcaseProfiles->count() > 1)
                                     x-show="current === {{ $loop->index }}"
                                     x-transition:enter="motion-safe:transition motion-safe:duration-300 motion-safe:ease-out"
                                     x-transition:enter-start="motion-safe:translate-x-3 motion-safe:opacity-0"
                                     x-transition:enter-end="motion-safe:translate-x-0 motion-safe:opacity-100"
                                     @unless ($loop->first) x-cloak @endunless
                                 @endif>
                            <div class="relative grid h-56 place-items-center overflow-hidden bg-[#cbdacb] sm:h-64">
                                @if ($profile['photo'])
                                    <img src="{{ $profile['photo'] }}" alt="" class="h-full w-full max-w-sm object-cover object-top" @unless ($loop->first) loading="lazy" @endunless>
                                @else
                                    <span class="grid aspect-square w-3/4 max-w-36 place-items-center rounded-full border border-navy-900/30 font-display text-3xl font-bold tracking-tight text-navy-900 sm:text-5xl" aria-hidden="true">{{ $profile['initials'] }}</span>
                                @endif
                            </div>
                            <div class="relative -mt-4 flex min-h-40 min-w-0 flex-col rounded-t-3xl bg-white px-5 py-5 sm:px-7">
                                <p class="mb-2 flex items-center gap-2 text-xs font-bold text-brand-700"><span class="size-1.5 shrink-0 rounded-full bg-brand-500" aria-hidden="true"></span>{{ $profile['group'] }}</p>
                                <h3 class="break-words font-display text-2xl font-bold leading-tight !text-navy-900 sm:text-3xl">{{ $profile['name'] }}</h3>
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
