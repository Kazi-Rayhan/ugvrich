{{--
    The lower half of an admission programme page, shared by the group page
    (ambassador-page) and each institution's own page (admission-programme-page):
    the steps, the stages a lead moves through, who can join and when an
    admission counts, the code of conduct, the questions and the closing action.
    Expects $rules, $digits, $eligibility, $conditions, $rulesList, $dashboard,
    $joinedHere, $mainFor, $mainHref and $mainText from the page that includes it.
--}}
        {{-- How you earn: the programme's steps as a journey, from a name to money in the wallet.
             A step written "Title: text" shows its title above the text. --}}
        @if (filled($rules->instructions))
            @php
                $journey = collect($rules->instructions)->values()->map(function ($line) {
                    [$title, $text] = str_contains($line, ': ') ? explode(': ', $line, 2) : [null, $line];

                    return ['title' => $title, 'text' => $text];
                });
                $journeyIcons = ['phone', 'key', 'academic', 'shield', 'wallet'];
            @endphp
            <section id="how" class="earn-section amb-journey-section" aria-labelledby="how-title">
                <div class="earn-wrap">
                    <div class="earn-head">
                        <h2 id="how-title" class="earn-h2">{{ __('affiliate.ambassador.steps_heading') }}</h2>
                        <p>{{ __('affiliate.ambassador.steps_lede') }}</p>
                    </div>
                    <ol class="amb-journey" role="list" style="--steps: {{ $journey->count() }}">
                        @foreach ($journey as $i => $step)
                            <li @class(['amb-journey__step', 'amb-journey__step--last' => $loop->last])>
                                <span class="amb-journey__icon" aria-hidden="true">
                                    <x-ui-icon :name="$loop->last ? 'wallet' : ($journeyIcons[$i] ?? 'check')" width="28" height="28" />
                                    <span class="amb-journey__num">{{ $digits($i + 1) }}</span>
                                </span>
                                <div class="amb-journey__body">
                                    @if ($step['title'])
                                        <h3 class="amb-journey__title">{{ $step['title'] }}</h3>
                                    @endif
                                    <p>{{ $step['text'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        {{-- The stages a lead moves through, as the dashboard shows them. --}}
        <section class="earn-section earn-section--navy" aria-labelledby="stages-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <h2 id="stages-title" class="earn-h2">{{ __('affiliate.ambassador.stages_heading') }}</h2>
                    <p>{{ __('affiliate.ambassador.stages_lede') }}</p>
                </div>
                <ol class="amb-stages" role="list">
                    @foreach (__('affiliate.ambassador.stages') as $i => [$title, $body])
                        <li class="amb-stage">
                            <span class="amb-stage__num" aria-hidden="true"><x-ui-icon :name="['document', 'academic', 'shield', 'wallet', 'check'][$i] ?? 'check'" width="20" height="20" /></span>
                            <h3 class="amb-stage__title">{{ $title }}</h3>
                            <p>{{ $body }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Who can join, and the conditions every admission must meet. --}}
        @if (filled($eligibility) || $conditions)
            <section class="earn-section" aria-labelledby="who-title">
                <div class="earn-wrap amb-rules">
                    @if (filled($eligibility))
                        <div>
                            <h2 id="who-title" class="earn-h2">{{ __('affiliate.programmes.who') }}</h2>
                            <p class="amb-rules__lede">{{ $eligibility }}</p>
                            <img class="amb-rules__art" src="{{ asset('media/earn/ambassador-people.svg') }}" width="520" height="320" alt="" loading="lazy">
                        </div>
                    @endif
                    @if ($conditions)
                        <div>
                            <h2 class="amb-h3">{{ __('affiliate.ambassador.conditions_heading') }}</h2>
                            <ul class="amb-list" role="list">
                                @foreach ($conditions as $line)
                                    <li><x-ui-icon name="check" width="18" height="18" /><span>{{ $line }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- The code of conduct: the consent box in the PR details links here. --}}
        @if ($rulesList)
            <section id="conduct" class="earn-section earn-section--tint" aria-labelledby="conduct-title">
                <div class="earn-wrap earn-split">
                    <div class="earn-split__head">
                        <h2 id="conduct-title" class="earn-h2">{{ __('affiliate.programmes.conduct') }}</h2>
                        <p>{{ __('affiliate.ambassador.conduct_lede') }}</p>
                        <img class="earn-split__art" src="{{ asset('media/earn/terms.svg') }}" width="400" height="340" alt="" loading="lazy">
                    </div>
                    <ol class="amb-conduct" role="list">
                        @foreach ($rulesList as $i => $line)
                            <li><span class="amb-conduct__num" aria-hidden="true">{{ $digits($i + 1) }}</span><p>{{ $line }}</p></li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        {{-- Questions, folded. --}}
        <section id="faq" class="earn-section" aria-labelledby="faq-title">
            <div class="earn-wrap earn-split">
                <div class="earn-split__head">
                    <h2 id="faq-title" class="earn-h2">{{ __('affiliate.ambassador.faq_heading') }}</h2>
                    <img class="earn-split__art" src="{{ asset('media/earn/ambassador-faq.svg') }}" width="400" height="340" alt="" loading="lazy">
                </div>
                <div class="earn-terms">
                    @foreach (__('affiliate.ambassador.faq') as [$question, $answer])
                        <details class="earn-term">
                            <summary>{{ $question }}</summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Close: the one action again. --}}
        <section class="earn-close" aria-labelledby="close-title">
            <div class="earn-wrap">
                <div class="earn-close__panel">
                    <img class="earn-close__art" src="{{ asset('media/earn/plane.svg') }}" width="420" height="300" alt="" loading="lazy">
                    <div class="earn-close__text">
                        @if ($dashboard)
                            <h2 id="close-title" class="earn-h2">{{ __('affiliate.ambassador.dash_close_heading') }}</h2>
                            <p>{{ $joinedHere->isNotEmpty() ? __('affiliate.ambassador.dash_close_lede') : __('affiliate.ambassador.dash_close_join') }}</p>
                        @else
                            <h2 id="close-title" class="earn-h2">{{ __('affiliate.ambassador.close_heading') }}</h2>
                            <p>{{ __('affiliate.ambassador.close_lede') }}</p>
                        @endif
                    </div>
                    <div class="earn-close__form">
                        @if ($mainFor)
                            @include('affiliate.partials.ambassador-action', ['p' => $mainFor, 'large' => true])
                        @else
                            <a class="earn-btn earn-btn--lg" href="{{ $mainHref }}">{{ $mainText }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
