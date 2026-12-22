@php
    $serviceName = trans()->has('affiliate.service_cards.'.$service->slug.'.name')
        ? __('affiliate.service_cards.'.$service->slug.'.name')
        : $service->name;
    $serviceSummary = trans()->has('affiliate.service_cards.'.$service->slug.'.description')
        ? __('affiliate.service_cards.'.$service->slug.'.description')
        : $service->description;
    $serviceCategory = trans()->has('affiliate.service_categories.'.$service->category->slug)
        ? __('affiliate.service_categories.'.$service->category->slug)
        : $service->category->name;
@endphp

<x-layouts.app :title="$serviceName" :description="$serviceSummary">
    <main class="earn" data-theme="earn">
        <section class="bg-navy-900 text-white">
            <div class="earn-wrap py-12 sm:py-16">
                <a href="{{ route('affiliate.landing') }}#programmes" class="inline-flex items-center gap-2 text-sm font-semibold text-white/75 transition hover:text-white">
                    <x-ui-icon name="arrow-left" class="size-4" />
                    {{ __('affiliate.service_detail.back') }}
                </a>
                <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-end">
                    <div>
                        <p class="text-sm font-bold text-gold-300">{{ $serviceCategory }}</p>
                        <h1 class="mt-3 max-w-4xl font-display text-[clamp(2rem,4vw,3.5rem)] font-extrabold leading-tight text-white">{{ $serviceName }}</h1>
                        <p class="mt-5 max-w-3xl text-base leading-relaxed text-white/75">{{ $serviceSummary }}</p>
                    </div>
                    <a href="{{ route('affiliate.join', ['programme' => $programme->slug]) }}"
                       class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-gold-400 px-5 font-bold text-ink-950 shadow-lg transition hover:bg-gold-300 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold-300">
                        {{ __('affiliate.service_detail.join') }}
                        <x-ui-icon name="arrow-up-right" class="size-4" />
                    </a>
                </div>
            </div>
        </section>

        <section class="earn-section">
            <div class="earn-wrap grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div>
                    @if (app()->getLocale() === 'en' && ($service->body || $service->highlights))
                        <section aria-labelledby="service-overview-title">
                            <h2 id="service-overview-title" class="earn-h2">{{ __('affiliate.service_detail.overview') }}</h2>
                            @if ($service->body)
                                <div class="mt-5 space-y-4 text-base leading-relaxed text-ink-700">
                                    @foreach (preg_split('/\R{2,}/u', trim($service->body)) as $paragraph)
                                        <p>{{ $paragraph }}</p>
                                    @endforeach
                                </div>
                            @endif
                            @if ($service->highlights)
                                <ul class="mt-6 grid gap-3 sm:grid-cols-2" role="list">
                                    @foreach ($service->highlights as $highlight)
                                        <li class="flex items-start gap-3 rounded-xl border border-ink-200 bg-white p-4 text-sm leading-relaxed text-ink-700">
                                            <x-ui-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-700" />
                                            {{ $highlight }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @else
                        <section aria-labelledby="service-overview-title">
                            <h2 id="service-overview-title" class="earn-h2">{{ __('affiliate.service_detail.overview') }}</h2>
                            <p class="mt-4 max-w-3xl text-base leading-relaxed text-ink-700">{{ $serviceSummary }}</p>
                        </section>
                    @endif

                    <section class="mt-12" aria-labelledby="service-pr-how-title">
                        <h2 id="service-pr-how-title" class="earn-h2">{{ __('affiliate.service_detail.how_heading') }}</h2>
                        <ol class="mt-6 grid gap-4 sm:grid-cols-2" role="list">
                            @foreach (__('affiliate.service_detail.steps') as $index => $step)
                                <li class="rounded-2xl border border-ink-200 bg-white p-5 shadow-sm">
                                    <span class="grid size-9 place-items-center rounded-full bg-brand-50 font-bold text-brand-700">{{ \App\Support\Numerals::localize($index + 1) }}</span>
                                    <p class="mt-4 text-sm leading-relaxed text-ink-700">{{ $step }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                </div>

                <aside class="h-fit rounded-2xl border border-gold-300 bg-white p-6 shadow-lg shadow-navy-900/5 lg:sticky lg:top-32" aria-labelledby="service-pr-earn-title">
                    <span class="inline-flex rounded-full bg-gold-100 px-3 py-1 text-xs font-bold text-gold-900">{{ __('affiliate.service_detail.pr_label') }}</span>
                    <h2 id="service-pr-earn-title" class="mt-4 font-display text-xl font-extrabold text-ink-950">{{ __('affiliate.service_detail.earn_heading') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-ink-600">{{ __('affiliate.service_detail.earn_lede') }}</p>
                    <ul class="mt-5 space-y-3 text-sm leading-relaxed text-ink-700" role="list">
                        @foreach ($programme->incentive ?? [] as $term)
                            <li class="flex gap-2"><x-ui-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-700" />{{ $term }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('affiliate.join', ['programme' => $programme->slug]) }}"
                       class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 text-center font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-brand-700">
                        {{ __('affiliate.service_detail.join') }}
                        <x-ui-icon name="arrow-up-right" class="size-4" />
                    </a>
                </aside>
            </div>
        </section>
    </main>
</x-layouts.app>
