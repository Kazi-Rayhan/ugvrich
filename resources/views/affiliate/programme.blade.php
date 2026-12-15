@php
    use App\Models\Affiliate;
    $key = $programme->slug;
    $name = $programme->title;
    $reward = $programme->rewardText();
    $digits = app()->getLocale() === 'bn' ? ['১', '২', '৩', '৪', '৫', '৬'] : ['1', '2', '3', '4', '5', '6'];
@endphp

<x-layouts.app :title="$name" :description="$programme->summary">
    {{-- The banner runs edge to edge; the title sits below it on the page, never on the picture. --}}
    @if ($thumb = $programme->thumbnailUrl())
        <div class="bg-navy-900">
            <img src="{{ $thumb }}" alt="" width="1600" height="800" fetchpriority="high"
                 class="mx-auto block h-[clamp(13rem,34vw,26rem)] w-full max-w-[120rem] object-cover">
        </div>
    @endif

    <div class="mx-auto max-w-7xl px-5 pt-8 pb-20 sm:px-8 lg:pt-12">
        <a href="{{ $programme->parent ? route('affiliate.programme', $programme->parent->slug) : route('affiliate.landing').'#programmes' }}" class="inline-flex items-center gap-1.5 text-[15px] font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
            <x-ui-icon name="arrow-left" class="size-4" /> {{ $programme->parent?->title ?? __('affiliate.programmes.all') }}
        </a>

        <div class="mt-6 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-14">
            <div class="min-w-0">
                <p class="text-[15px] font-semibold text-gold-700">{{ __('affiliate.categories.'.$programme->category) }}</p>
                <h1 class="mt-1 max-w-[22ch] font-display text-[clamp(2rem,3.4vw,3.25rem)] leading-[1.1] font-bold break-words text-ink-950">{{ $name }}</h1>
                <p class="mt-4 max-w-[52ch] text-[clamp(1.0625rem,1.2vw,1.25rem)] leading-relaxed text-ink-600">{{ $programme->summary }}</p>

                @if ($programme->is_sample)
                    <p class="mt-6 max-w-[60ch] rounded-xl border border-dashed border-ink-300 bg-ink-50 p-4 text-[15px] text-ink-600">{{ __('affiliate.programmes.placeholder') }}</p>
                @endif

                @include('affiliate.partials.programme-about', ['programme' => $programme])

                @if ($programme->liveChildren->isNotEmpty())
                <section class="mt-12" aria-labelledby="choice-title">
                    <h2 id="choice-title" class="font-display text-[clamp(1.5rem,2vw,2rem)] font-bold text-ink-950">{{ __('affiliate.programmes.choose') }}</h2>
                    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                        @foreach ($programme->liveChildren as $child)
                            <li>
                                <a href="{{ route('affiliate.programme', $child->slug) }}" class="group block h-full rounded-2xl border border-ink-200 bg-white p-5 hover:border-brand-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                    <span class="block font-display text-[19px] font-bold text-ink-950 group-hover:underline group-hover:underline-offset-4">{{ $child->title }}</span>
                                    <span class="mt-2 block text-[15px] text-ink-600">{{ $child->summary }}</span>
                                    <span class="mt-3 block text-[15px] font-semibold text-brand-700">{{ __('affiliate.programmes.details') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
                @endif

                @if (filled($programme->instructions))
                <section class="mt-12" aria-labelledby="how-title">
                    <h2 id="how-title" class="font-display text-[clamp(1.5rem,2vw,2rem)] font-bold text-ink-950">{{ __('affiliate.programmes.how') }}</h2>
                    <ol class="mt-6 grid gap-x-8 gap-y-6 sm:grid-cols-2">
                        @foreach ($programme->instructions as $i => $line)
                            <li class="grid grid-cols-[2.75rem_minmax(0,1fr)] items-start gap-3 border-t border-ink-200 pt-4">
                                <span class="grid size-11 place-items-center rounded-full bg-brand-50 font-display text-[17px] font-bold text-brand-700" aria-hidden="true">{{ $digits[$i] ?? $i + 1 }}</span>
                                <span class="pt-2 text-[16px] text-ink-800">{{ $line }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
                @endif

                @if (filled($programme->incentive) || filled($programme->eligibility))
                <div class="mt-12 grid gap-10 border-t border-ink-200 pt-10 sm:grid-cols-2">
                    @if (filled($programme->incentive))
                    <section aria-labelledby="incentive-title">
                        <h2 id="incentive-title" class="font-display text-[20px] font-bold text-ink-950">{{ __('affiliate.programmes.incentive') }}</h2>
                        <ul class="mt-3 list-disc space-y-2 pl-5 text-[16px] text-ink-700 marker:text-brand-600">
                            @foreach ($programme->incentive ?? [] as $line)<li>{{ $line }}</li>@endforeach
                        </ul>
                    </section>
                    @endif
                    @if (filled($programme->eligibility))
                    <section aria-labelledby="who-title">
                        <h2 id="who-title" class="font-display text-[20px] font-bold text-ink-950">{{ __('affiliate.programmes.who') }}</h2>
                        <p class="mt-3 max-w-[48ch] text-[16px] text-ink-700">{{ $programme->eligibility }}</p>
                    </section>
                    @endif
                </div>
                @endif

                @if (filled($programme->conduct))
                <section class="mt-10 border-t border-ink-200 pt-10" aria-labelledby="conduct-title">
                    <h2 id="conduct-title" class="font-display text-[20px] font-bold text-ink-950">{{ __('affiliate.programmes.conduct') }}</h2>
                    <p class="mt-3 max-w-[65ch] text-[16px] text-ink-700">{{ $programme->conduct }}</p>
                </section>
                @endif
            </div>

            <aside class="h-fit rounded-2xl border border-ink-200 bg-white p-6 lg:sticky lg:top-32">
                <p class="text-[14px] text-ink-600">{{ __('affiliate.dashboard.reward_label') }}</p>
                <p class="mt-1 font-display text-[22px] font-bold text-ink-950">{{ $reward }}</p>
                <p class="mt-4 text-[14px] text-ink-600">{{ __('affiliate.dashboard.payout_label') }}</p>
                <p class="mt-1 font-display text-[18px] font-bold text-ink-950">{{ __('affiliate.dashboard.payout') }}</p>

                <div class="mt-6 border-t border-ink-200 pt-6">
                    <h2 class="font-display text-[18px] font-bold text-ink-950">{{ __('affiliate.programmes.join_heading') }}</h2>
                    @if ($programme->liveChildren->isNotEmpty())
                        <p class="mt-2 text-[15px] text-ink-600">{{ __('affiliate.programmes.choose_lede') }}</p>
                        <div class="mt-5 grid gap-2">
                            @foreach ($programme->liveChildren as $child)
                                <a href="{{ route('affiliate.programme', $child->slug) }}"
                                   class="login-pressable flex min-h-12 items-center justify-center rounded-xl bg-brand-600 px-5 text-center text-[15px] font-semibold text-white hover:bg-brand-700 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-navy-600">
                                    {{ $child->shortName() }}
                                </a>
                            @endforeach
                        </div>
                    @elseif ($affiliate)
                        <p class="mt-2 text-[15px] text-ink-600">{{ __('affiliate.programmes.join_member') }}</p>
                        <a href="{{ route('affiliate.programmes.show', $key) }}"
                           class="login-pressable mt-5 flex min-h-12 items-center justify-center rounded-xl bg-brand-600 px-5 text-[16px] font-semibold text-white hover:bg-brand-700 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-navy-600">
                            {{ $enrolment ? __('affiliate.dashboard.create_lead') : __('affiliate.dashboard.join') }}
                        </a>
                    @else
                        <p class="mt-2 text-[15px] text-ink-600">{{ __('affiliate.programmes.join_guest') }}</p>
                        <a href="{{ route('affiliate.join', ['programme' => $key]) }}"
                           class="login-pressable mt-5 flex min-h-12 items-center justify-center rounded-xl bg-brand-600 px-5 text-[16px] font-semibold text-white hover:bg-brand-700 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-navy-600">
                            {{ __('affiliate.steps.signup.action') }}
                        </a>
                    @endif
                </div>
            </aside>
        </div>

        @if ($others->isNotEmpty())
            <section class="mt-20 border-t border-ink-200 pt-12" aria-labelledby="others-title">
                <h2 id="others-title" class="font-display text-[clamp(1.5rem,2vw,2rem)] font-bold text-ink-950">{{ __('affiliate.programmes.others') }}</h2>
                <ul class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $other)
                        <li>
                            <a href="{{ route('affiliate.programme', $other->slug) }}" class="group block rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                                @if ($otherThumb = $other->thumbnailUrl())
                                    <img src="{{ $otherThumb }}" alt="" width="1600" height="800" loading="lazy" class="aspect-[16/10] w-full rounded-2xl object-cover">
                                @endif
                                <span class="mt-3 block font-display text-[18px] font-bold text-ink-950 group-hover:underline group-hover:underline-offset-4">{{ $other->title }}</span>
                                <span class="mt-1 block text-[15px] font-semibold text-brand-700">{{ __('affiliate.programmes.details') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
