<x-layouts.app :title="__('affiliate.meta.title')" :description="__('affiliate.meta.description')">
    <div class="earn" data-theme="earn">
        {{-- Hero: the promise and the one way in, beside the illustration of who you refer. --}}
        <section class="earn-hero" aria-labelledby="earn-title">
            <div class="earn-wrap earn-hero__grid">
                <div class="earn-hero__text">
                    <h1 id="earn-title" class="earn-display">{{ __('affiliate.hero.title') }}</h1>
                    <p class="earn-lede">{{ __('affiliate.hero.lede') }}</p>
                    <div class="earn-hero__actions">
                        <a class="earn-btn earn-btn--lg" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}</a>
                        <a class="earn-btn earn-btn--quiet earn-btn--lg" href="#programmes">{{ __('affiliate.steps.programme.action') }}</a>
                    </div>
                </div>
                <figure class="earn-hero__art">
                    <img src="{{ asset('media/earn/hero.svg') }}" width="640" height="560" alt="" fetchpriority="high">
                </figure>
            </div>
        </section>

        <section class="earn-section earn-pr-intro" aria-labelledby="pr-intro-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <p class="earn-pr-intro__eyebrow">UGV RICH · PR</p>
                    <h2 id="pr-intro-title" class="earn-h2">{{ __('affiliate.intro.heading') }}</h2>
                    <p>{{ __('affiliate.intro.lede') }}</p>
                </div>
                <ul class="earn-pr-examples" aria-label="{{ __('affiliate.intro.heading') }}">
                    @foreach (__('affiliate.intro.examples') as $index => [$title, $body])
                        <li class="earn-pr-example">
                            <span class="earn-pr-example__number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $body }}</p>
                        </li>
                    @endforeach
                </ul>
                <div class="earn-pr-intro__copy">
                    <p>{{ __('affiliate.intro.connect') }}</p>
                    <p>{{ __('affiliate.intro.platform') }}</p>
                </div>
            </div>
        </section>

        {{-- Programmes, right after the promise: the admission programme leads. --}}
        <section id="programmes" class="earn-section earn-section--tint" aria-labelledby="programmes-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <h2 id="programmes-title" class="earn-h2">{{ __('affiliate.programmes.heading') }}</h2>
                    <p>{{ __('affiliate.programmes.lede') }}</p>
                </div>
                {{-- The admission programme and every RICH service share one set of earning choice cards. --}}
                <ul class="earn-choice-grid mt-10" aria-label="{{ __('affiliate.programmes.heading') }}">
                    @if ($admissionProgramme)
                        <li>
                            <a href="{{ route('affiliate.programme', $admissionProgramme->slug) }}" class="earn-choice-card earn-choice-card--featured">
                                <span class="earn-choice-card__top">
                                    <span class="earn-choice-card__badge"><x-ui-icon name="academic" class="size-4" />{{ __('affiliate.service_list.featured') }}</span>
                                    <span class="earn-choice-card__index">01</span>
                                </span>
                                <x-service-vector-art category="admission" />
                                <span class="earn-choice-card__title">{{ __('affiliate.service_list.admission_title') }}</span>
                                <span class="earn-choice-card__description">{{ __('affiliate.service_list.admission_description') }}</span>
                                <span class="earn-choice-card__action">{{ __('affiliate.service_list.card_action') }} <x-ui-icon name="arrow-up-right" class="size-4" /></span>
                            </a>
                        </li>
                    @endif
                    @foreach ($services as $service)
                        @php($serviceTitle = trans()->has('affiliate.service_cards.'.$service->slug.'.name') ? __('affiliate.service_cards.'.$service->slug.'.name') : $service->name)
                        @php($serviceMotivation = trans()->has('affiliate.service_motivation.'.$service->slug) ? __('affiliate.service_motivation.'.$service->slug) : __('affiliate.service_list.service_description', ['service' => $serviceTitle]))
                        <li>
                            <a href="{{ route('affiliate.service-programme', $service) }}" class="earn-choice-card">
                                <span class="earn-choice-card__top">
                                    <span class="earn-choice-card__category"><x-ui-icon :name="$service->icon ?? 'sparkles'" class="size-3.5 shrink-0" />{{ trans()->has('affiliate.service_categories.'.$service->category->slug) ? __('affiliate.service_categories.'.$service->category->slug) : $service->category->name }}</span>
                                    <span class="earn-choice-card__index">{{ str_pad((string) ($loop->iteration + ($admissionProgramme ? 1 : 0)), 2, '0', STR_PAD_LEFT) }}</span>
                                </span>
                                <x-service-vector-art :category="$service->category->slug" />
                                <span class="earn-choice-card__title">{{ $serviceTitle }}</span>
                                <span class="earn-choice-card__description">{{ $serviceMotivation }}</span>
                                <span class="earn-choice-card__action">{{ __('affiliate.service_list.card_action') }} <x-ui-icon name="arrow-up-right" class="size-4" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section id="how" class="earn-section" aria-labelledby="how-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <h2 id="how-title" class="earn-h2">{{ __('affiliate.how.heading') }}</h2>
                    <p>{{ __('affiliate.how.lede') }}</p>
                </div>
                <ol class="earn-how-grid">
                    @foreach (__('affiliate.how.steps') as $index => [$title, $body])
                        <li class="earn-how-card {{ $loop->last ? 'earn-how-card--last' : '' }}">
                            <span class="earn-how-card__number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $body }}</p>
                        </li>
                    @endforeach
                </ol>
                <p class="earn-how-tagline">{{ __('affiliate.how.tagline') }}</p>
            </div>
        </section>


        {{-- The common rules, folded. --}}
        <section id="policy" class="earn-section" aria-labelledby="policy-title">
            <div class="earn-wrap earn-split">
                <div class="earn-split__head">
                    <h2 id="policy-title" class="earn-h2">{{ __('affiliate.provisions.heading') }}</h2>
                    <p>{{ __('affiliate.provisions.lede') }}</p>
                    <img class="earn-split__art" src="{{ asset('media/earn/terms.svg') }}" width="400" height="340" alt="" loading="lazy">
                </div>
                <div class="earn-terms">
                    @foreach (__('affiliate.provisions.items') as [$title, $body])
                        <details class="earn-term">
                            <summary>{{ $title }}</summary>
                            <p>{{ $body }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Close: the email field is the first registration step itself. --}}
        <section id="join" class="earn-close" aria-labelledby="join-title">
            <div class="earn-wrap">
                <div class="earn-close__panel">
                    <img class="earn-close__art" src="{{ asset('media/earn/plane.svg') }}" width="420" height="300" alt="" loading="lazy">
                    <div class="earn-close__text">
                        <h2 id="join-title" class="earn-h2">{{ __('affiliate.close.heading') }}</h2>
                        <p>{{ __('affiliate.close.lede') }}</p>
                    </div>
                    @auth
                        <div class="earn-close__form">
                            <a class="earn-btn earn-btn--lg" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}</a>
                            <p class="earn-close__note">{{ __('affiliate.close.note') }}</p>
                        </div>
                    @else
                        <form class="earn-close__form" method="POST" action="{{ route('affiliate.join.email') }}">
                            @csrf
                            <label for="close-email">{{ __('affiliate.close.label') }}</label>
                            <div class="earn-inline">
                                <input class="earn-input" id="close-email" name="email" type="email" autocomplete="email" required
                                    @error('email') aria-invalid="true" aria-describedby="close-email-error" @enderror>
                                <button class="earn-btn" type="submit">{{ __('affiliate.close.action') }}</button>
                            </div>
                            @error('email')<p class="earn-error" id="close-email-error">{{ $message }}</p>@enderror
                            <p class="earn-close__note">{{ __('affiliate.close.note') }}</p>
                        </form>
                    @endauth
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
