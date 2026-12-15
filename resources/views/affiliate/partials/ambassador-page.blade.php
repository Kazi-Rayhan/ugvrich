{{--
    The Admission Ambassador Programme (proposal sections 4 to 13), shared by
    the public page (affiliate/ambassador) and the PR's dashboard copy
    (affiliate/dashboard/ambassador, $dashboard). The group page and each
    university's or school's page share it. $rules is the programme whose
    steps and conditions are shown: the first one on the group page, the
    programme itself on its own page. Wrap it in .earn[data-theme="earn"].
--}}
@php
    use App\Models\Affiliate;

    $isFamily = $programme->is($family);

    // Points and their taka value are for members: shown only once the PR has
    // joined. A programme's page shows its own rates; the group page lists the
    // rates of each programme the PR joined, since UGV and Kingston differ.
    $member = ! $isFamily && in_array($programme->slug, $joined, true);
    $sources = $isFamily ? $family->liveChildren->filter(fn ($child) => in_array($child->slug, $joined, true)) : collect($member ? [$programme] : []);
    $rows = $sources->flatMap(fn ($p) => collect($p->tiers())->map(fn ($tier) => $tier + [
        'where' => $isFamily ? $p->university() : null,
        'amount' => $p->rewardForPoints($tier['points']),
    ])->values());
    $tiers = $member ? $programme->tiers() : [];
    $conditions = $member ? (array) $rules->incentive : $rules->conditionsWithoutReward();
    // The group page speaks for both, a university and a school; each programme for itself.
    $eligibility = ($isFamily ? $family->eligibility : null) ?: $rules->eligibility;
    $digits = fn ($n) => Affiliate::digits((string) $n);

    $dashboard ??= false;
    $heading = $dashboard ? 'h2' : 'h1';
    // A programme's page: on the public site, or the PR's own copy in the dashboard.
    $pageOf = fn ($p) => $dashboard ? route('affiliate.programmes.show', $p->slug) : route('affiliate.programme', $p->slug);
    $back = match (true) {
        ! $isFamily => [$pageOf($family), $family->title],
        $dashboard => [route('affiliate.programmes.index'), __('affiliate.dashboard.back')],
        default => [route('affiliate.landing').'#programmes', __('affiliate.programmes.all')],
    };
    // The page's main action: on a programme's own page, that programme's action;
    // on the group page, sign up (visitor), choose where to join, or send a lead.
    $joinedHere = $universities->filter(fn ($u) => in_array($u->slug, $joined, true));
    $mainFor = $isFamily ? null : $programme;
    if ($isFamily && $dashboard && $joinedHere->isNotEmpty()) {
        $mainFor = $joinedHere->first();
    }
    [$mainHref, $mainText] = match (true) {
        ! $isFamily => [null, null],
        ! $affiliate => [route('affiliate.join'), __('affiliate.ambassador.join')],
        $dashboard && $joinedHere->isEmpty() => ['#universities', __('affiliate.ambassador.choose_join')],
        default => ['#universities', __('affiliate.ambassador.universities')],
    };

    $conduct = $rules->conduct ?: $family->conduct;
    $rulesList = preg_split('/(?<=[.।])\s+/u', trim((string) $conduct), -1, PREG_SPLIT_NO_EMPTY);
@endphp

        {{-- Hero: the programme and its one action; members also see what each admission earns. --}}
        <section class="earn-hero amb-hero" aria-labelledby="amb-title">
            <div class="earn-wrap earn-hero__grid">
                <div class="earn-hero__text">
                    <a class="amb-back earn-link" href="{{ $back[0] }}">
                        <x-ui-icon name="arrow-left" width="16" height="16" />
                        <span>{{ $back[1] }}</span>
                    </a>
                    <{{ $heading }} id="amb-title" class="earn-display amb-title">{{ $programme->title }}</{{ $heading }}>
                    <p class="earn-lede">{{ $programme->summary }}</p>
                    <div class="earn-hero__actions">
                        @if ($mainFor)
                            @include('affiliate.partials.ambassador-action', ['p' => $mainFor, 'large' => true])
                            <a class="earn-btn earn-btn--quiet earn-btn--lg" href="#universities">{{ __('affiliate.ambassador.universities') }}</a>
                        @else
                            <a class="earn-btn earn-btn--lg" href="{{ $mainHref }}">{{ $mainText }}</a>
                        @endif
                    </div>
                </div>
                <figure class="earn-hero__art amb-hero__art">
                    <img src="{{ asset('media/earn/ambassador.svg') }}" width="640" height="560" alt="" fetchpriority="high">
                </figure>
            </div>

            @if ($tiers)
                <div class="earn-wrap">
                    <dl class="amb-facts">
                        @foreach ($tiers as $key => $tier)
                            <div class="amb-fact">
                                <dt>{{ trans()->has('affiliate.ambassador.facts.'.$key) ? __('affiliate.ambassador.facts.'.$key) : $tier['label'] }}</dt>
                                <dd>{{ __('affiliate.reward.points', ['points' => $digits(number_format($tier['points']))]) }}</dd>
                            </div>
                        @endforeach
                        @if ($tiers && $rules->point_value_minor)
                            <div class="amb-fact">
                                <dt>{{ __('affiliate.ambassador.facts.point') }}</dt>
                                <dd>{{ Affiliate::money($rules->point_value_minor) }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            @endif
        </section>

        {{-- The universities: each runs the programme on the same rules. --}}
        @if ($universities->isNotEmpty())
            <section id="universities" class="earn-section earn-section--tight" aria-labelledby="uni-title">
                <div class="earn-wrap">
                    <div class="earn-head">
                        <h2 id="uni-title" class="earn-h2">{{ __('affiliate.ambassador.universities_heading') }}</h2>
                        <p>{{ __('affiliate.ambassador.universities_lede') }}</p>
                    </div>
                    <ul class="amb-unis" role="list">
                        @foreach ($universities as $university)
                            @php $here = $university->is($programme); @endphp
                            <li @class(['earn-card amb-uni', 'amb-uni--here' => $here])>
                                <h3 class="amb-uni__name">
                                    @if ($here)
                                        <span aria-current="page">{{ $university->title }}</span>
                                    @else
                                        <a href="{{ $pageOf($university) }}">{{ $university->title }}</a>
                                    @endif
                                </h3>
                                <p class="amb-uni__text">{{ $university->summary }}</p>
                                @if ($dashboard && in_array($university->slug, $joined, true))
                                    <p class="amb-uni__here">
                                        <x-ui-icon name="check" width="16" height="16" />
                                        {{ __('affiliate.ambassador.joined') }}
                                    </p>
                                @elseif ($here)
                                    <p class="amb-uni__here">
                                        <x-ui-icon name="check" width="16" height="16" />
                                        {{ __('affiliate.ambassador.current') }}
                                    </p>
                                @endif
                                <div class="amb-uni__actions">
                                    @include('affiliate.partials.ambassador-action', ['p' => $university])
                                    @unless ($here)
                                        <a class="earn-link" href="{{ $pageOf($university) }}">
                                            {{ __('affiliate.programmes.details') }}<span class="visually-hidden">: {{ $university->title }}</span>
                                        </a>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- What it is, beside what each admission is worth (members) or the portal it runs on. --}}
        <section class="earn-section earn-section--tint" aria-labelledby="about-title">
            <div class="earn-wrap amb-about">
                <div class="amb-about__text">
                    @include('affiliate.partials.programme-about', ['programme' => $family])
                </div>
                @if ($rows->isNotEmpty())
                    <div class="earn-card amb-points">
                        <h2 id="points-title" class="amb-h3">{{ __('affiliate.ambassador.points_heading') }}</h2>
                        <p class="amb-points__lede">{{ __('affiliate.ambassador.points_lede', ['value' => Affiliate::money($rules->point_value_minor)]) }}</p>
                        <table class="amb-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('affiliate.ambassador.level') }}</th>
                                    <th scope="col">{{ __('affiliate.ambassador.points') }}</th>
                                    <th scope="col">{{ __('affiliate.ambassador.value') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <th scope="row">
                                            @if ($row['where'])<span class="amb-table__where">{{ $row['where'] }}</span>@endif
                                            {{ $row['label'] }}
                                        </th>
                                        <td>{{ $digits(number_format($row['points'])) }}</td>
                                        <td>{{ Affiliate::money($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <figure class="amb-art amb-art--about">
                        <img src="{{ asset('media/earn/ambassador-digital.svg') }}" width="560" height="460" alt="" loading="lazy">
                    </figure>
                @endif
            </div>
        </section>

        {{-- How it works: the programme's steps, beside the lead's way to a payout. --}}
        @if (filled($rules->instructions))
            <section id="how" class="earn-section" aria-labelledby="how-title">
                <div class="earn-wrap amb-how">
                    <div class="amb-how__steps">
                        <h2 id="how-title" class="earn-h2">{{ __('affiliate.ambassador.steps_heading') }}</h2>
                        <ol class="earn-path amb-path" role="list">
                            @foreach ($rules->instructions ?? [] as $i => $line)
                                <li class="earn-step">
                                    <span class="earn-step__num" aria-hidden="true">{{ $digits($i + 1) }}</span>
                                    <p class="earn-step__body amb-step">{{ $line }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <figure class="amb-art amb-art--how">
                        <img src="{{ asset('media/earn/ambassador-journey.svg') }}" width="440" height="560" alt="" loading="lazy">
                    </figure>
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
