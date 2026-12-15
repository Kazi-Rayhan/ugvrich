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

        {{-- From referral to reward: the whole process, animated. --}}
        <section id="how" class="earn-section earn-section--tight" aria-labelledby="how-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <h2 id="how-title" class="earn-h2">{{ __('affiliate.process.heading') }}</h2>
                    <p>{{ __('affiliate.process.lede') }}</p>
                </div>
                @include('affiliate.partials.process')
            </div>
        </section>

        {{-- Programmes: one card each, the whole card opens its page. --}}
        <section id="programmes" class="earn-section earn-section--tint" aria-labelledby="programmes-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <h2 id="programmes-title" class="earn-h2">{{ __('affiliate.programmes.heading') }}</h2>
                    <p>{{ __('affiliate.programmes.lede') }}</p>
                </div>
                <ul @class(['earn-grid', 'earn-grid--two' => $programmes->count() === 2]) role="list">
                    @foreach ($programmes as $programme)
                        <li class="earn-card earn-pcard">
                            <div class="earn-pcard__media">
                                @if ($thumb = $programme->thumbnailUrl())
                                    <img src="{{ $thumb }}" width="1600" height="800" alt="" loading="lazy">
                                @endif
                                @if (trans()->has('affiliate.categories.'.$programme->category))
                                    <span class="earn-chip">{{ __('affiliate.categories.'.$programme->category) }}</span>
                                @endif
                            </div>
                            <div class="earn-pcard__body">
                                <h3 class="earn-pcard__name">
                                    <a href="{{ route('affiliate.programme', $programme->slug) }}">{{ $programme->title }}</a>
                                </h3>
                                <p class="earn-pcard__tag">{{ $programme->summary }}</p>
                                <div class="earn-pcard__foot">
                                    <span class="earn-pcard__reward">
                                        <x-ui-icon name="check" width="16" height="16" />
                                        @if ($programme->liveChildren->isNotEmpty())
                                            {{ __('affiliate.programmes.at', ['names' => $programme->liveChildren->map(fn ($child) => $child->university())->join(', ', __('affiliate.programmes.and'))]) }}
                                        @else
                                            {{ $programme->reward_minor !== null
                                                ? __('affiliate.reward.amount', ['amount' => \App\Models\Affiliate::taka($programme->reward_minor)])
                                                : __('affiliate.reward.schedule') }}
                                        @endif
                                    </span>
                                    <span class="earn-pcard__more" aria-hidden="true">{{ __('affiliate.programmes.details') }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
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
