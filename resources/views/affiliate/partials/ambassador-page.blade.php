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
                            @php
                                $here = $university->is($programme);
                                $logo = config('rich.admission_logos.'.$university->slug);
                                $kindKey = 'affiliate.ambassador.institutions.'.$university->slug.'.kind';
                            @endphp
                            <li @class(['earn-card amb-uni', 'amb-uni--here' => $here])>
                                <div class="amb-uni__head">
                                    @if ($logo)
                                        <span class="amb-uni__logo"><img src="{{ asset($logo) }}" alt="" width="56" height="56" loading="lazy" decoding="async"></span>
                                    @endif
                                    <div class="amb-uni__id">
                                        @if (trans()->has($kindKey))
                                            <p class="amb-uni__kind">{{ __($kindKey) }}</p>
                                        @endif
                                        <h3 class="amb-uni__name">
                                            @if ($here)
                                                <span aria-current="page">{{ $university->title }}</span>
                                            @else
                                                <a href="{{ $pageOf($university) }}">{{ $university->title }}</a>
                                            @endif
                                        </h3>
                                    </div>
                                </div>
                                <p class="amb-uni__text">{{ $university->summary }}</p>
                                @if ($university->hasTiers())
                                    <dl class="amb-uni__rates">
                                        @foreach ($university->tiers() as $tier)
                                            <div class="amb-uni__rate">
                                                <dt>{{ $tier['label'] }}</dt>
                                                <dd>
                                                    <strong>{{ Affiliate::money($university->rewardForPoints($tier['points'])) }}</strong>
                                                    <span>{{ __('affiliate.reward.points', ['points' => $digits(number_format($tier['points']))]) }}</span>
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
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
                                        <a class="earn-link amb-uni__more" href="{{ $pageOf($university) }}">
                                            {{ __('affiliate.ambassador.card_details') }}<span class="visually-hidden">: {{ $university->title }}</span>
                                            <x-ui-icon name="arrow-right" width="16" height="16" />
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

        @include('affiliate.partials.ambassador-sections')
