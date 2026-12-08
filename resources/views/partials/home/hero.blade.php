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

        <section aria-labelledby="home-expertise-title" class="min-w-0 border border-white/20 bg-navy-950 p-4 sm:p-6"
                 @if ($showcaseProfiles->count() > 1) x-data="{ current: 0, total: {{ $showcaseProfiles->count() }} }" @endif>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 id="home-expertise-title" class="font-display text-xl font-semibold !text-white sm:text-2xl">{{ __('site.home.meet_experts') }}</h2>
                @if ($showcaseProfiles->count() > 1)
                    <div x-cloak class="flex gap-2">
                        <button type="button" aria-controls="home-expertise-profiles" aria-label="{{ __('site.home.previous_profile') }}"
                                @click="current = (current + total - 1) % total"
                                class="grid size-11 place-items-center border border-white/30 text-white hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white">
                            <x-ui-icon name="arrow-right" class="size-4 rotate-180" aria-hidden="true" />
                        </button>
                        <button type="button" aria-controls="home-expertise-profiles" aria-label="{{ __('site.home.next_profile') }}"
                                @click="current = (current + 1) % total"
                                class="grid size-11 place-items-center border border-white/30 text-white hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white">
                            <x-ui-icon name="arrow-right" class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                @endif
            </div>

            @if ($showcaseProfiles->isNotEmpty())
                <div id="home-expertise-profiles" class="grid" @if ($showcaseProfiles->count() > 1) aria-live="polite" @endif>
                    @foreach ($showcaseProfiles as $profile)
                        <article class="grid min-w-0 grid-cols-[minmax(5rem,0.68fr)_minmax(0,1fr)] bg-[#f5f3eb] text-navy-900 [grid-area:1/1]"
                                 @if ($showcaseProfiles->count() > 1) x-show="current === {{ $loop->index }}" @unless ($loop->first) x-cloak @endunless @endif>
                            <div class="relative grid min-h-48 place-items-center overflow-hidden bg-[#cbdacb] sm:min-h-64">
                                @if ($profile['photo'])
                                    <img src="{{ $profile['photo'] }}" alt="" class="absolute inset-0 size-full object-cover object-top" @unless ($loop->first) loading="lazy" @endunless>
                                @else
                                    <span class="font-display text-4xl font-bold tracking-tight text-navy-900 sm:text-6xl" aria-hidden="true">{{ $profile['initials'] }}</span>
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-col justify-center border-l-4 border-brand-500 p-3.5 sm:p-6">
                                <p class="mb-2 text-xs font-bold text-brand-700 sm:text-sm">{{ $profile['group'] }}</p>
                                <h3 class="break-words font-display text-xl font-bold leading-tight !text-navy-900 sm:text-3xl">{{ $profile['name'] }}</h3>
                                @if ($profile['role'])
                                    <p class="mt-2 break-words text-sm leading-snug sm:text-base">{{ $profile['role'] }}</p>
                                @endif
                                @if ($profile['area'])
                                    <p class="mt-1 break-words text-xs leading-snug text-ink-600 sm:text-sm">{{ $profile['area'] }}</p>
                                @endif
                                @if ($profile['url'])
                                    <a href="{{ $profile['url'] }}" class="mt-3 inline-flex w-fit items-center gap-1 text-sm font-bold text-brand-700 underline underline-offset-4">
                                        {{ __('site.cards.view_profile') }}
                                        <x-ui-icon name="arrow-up-right" class="size-4 shrink-0" aria-hidden="true" />
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-white/20 pt-3">
                <a href="{{ route('experts.index') }}" class="text-sm font-semibold text-brand-200 underline underline-offset-4 hover:text-white">{{ __('site.home.consultancy_experts') }}</a>
                <a href="{{ route('innovation.index') }}" class="text-sm font-semibold text-brand-200 underline underline-offset-4 hover:text-white">{{ __('site.home.explore_innovation') }}</a>
            </div>
        </section>
    </div>
</section>
