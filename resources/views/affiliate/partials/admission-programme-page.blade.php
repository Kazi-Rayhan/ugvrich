{{--
    One institution's admission programme on the public site (UGV or Kingston),
    a page of its own beside the group page (ambassador-page): the institution,
    what each admission earns, how points work, what every programme or class
    earns, how earnings add up, then the shared lower half (ambassador-sections).
    Wrap it in .earn[data-theme="earn"].
--}}
@php
    use App\Models\Affiliate;

    $dashboard = false;
    $digits = fn ($n) => Affiliate::digits((string) $n);
    $points = fn (int $n) => __('affiliate.reward.points', ['points' => $digits(number_format($n))]);
    $bn = app()->getLocale() === 'bn';

    $rules = $programme;
    $logo = config('rich.admission_logos.'.$programme->slug);
    $institution = 'affiliate.ambassador.institutions.'.$programme->slug;
    $hasInstitution = trans()->has($institution.'.name');

    // What each level earns, and the programmes (UGV) or classes (Kingston) at that level.
    $catalogue = match (true) {
        $programme->asks_course => config('rich.ugv_courses', []),
        $programme->slug === 'kingston-ambassador' => collect(config('rich.kingston_classes', []))
            ->map(fn ($rows) => array_map(fn ($row) => [
                'name' => $bn ? $row[1] : $row[0],
                'note' => __('affiliate.ambassador.page.equivalent', ['class' => $bn ? $row[5] : $row[4]]),
                'tag' => $row[2],
                'age' => __('affiliate.ambassador.page.age', ['age' => $digits($row[3])]),
            ], $rows))->all(),
        default => [],
    };
    // A UGV programme is just its name; a Kingston class also has its code, age and equivalent.
    $catalogue = array_map(fn ($items) => array_map(fn ($item) => is_array($item) ? $item : ['name' => $item], $items), $catalogue);
    $levels = collect($programme->hasTiers() ? $programme->tiers() : [])
        ->map(fn ($tier, $key) => $tier + [
            'key' => $key,
            'amount' => $programme->rewardForPoints($tier['points']),
            'items' => $catalogue[$key] ?? [],
        ]);
    $best = $levels->sortByDesc('amount')->first();
    $listed = $levels->sum(fn ($level) => count($level['items']));
    $examples = [1, 5, 10, 25];
    $pointValue = Affiliate::money((int) $programme->point_value_minor);
    $tableKey = $programme->asks_course ? 'courses' : 'classes';

    // The lower half: the full conditions (the reward is public on this page).
    $conditions = (array) $programme->incentive;
    $eligibility = $programme->eligibility ?: $family->eligibility;
    $rulesList = preg_split('/(?<=[.।])\s+/u', trim((string) ($programme->conduct ?: $family->conduct)), -1, PREG_SPLIT_NO_EMPTY);
    $joinedHere = $universities->filter(fn ($u) => in_array($u->slug, $joined, true));
    [$mainFor, $mainHref, $mainText] = [$programme, null, null];
    $others = $universities->reject(fn ($u) => $u->is($programme));
@endphp

        {{-- Hero: the institution and the programme, beside what an admission earns. --}}
        <section class="earn-hero amb-hero apg-hero" aria-labelledby="amb-title">
            <div class="earn-wrap apg-hero__grid">
                <div class="earn-hero__text">
                    <a class="amb-back earn-link" href="{{ route('affiliate.programme', $family->slug) }}">
                        <x-ui-icon name="arrow-left" width="16" height="16" />
                        <span>{{ $family->title }}</span>
                    </a>
                    @if ($logo || $hasInstitution)
                        <div class="apg-inst">
                            @if ($logo)
                                <span class="apg-inst__logo"><img src="{{ asset($logo) }}" alt="" width="72" height="72" fetchpriority="high"></span>
                            @endif
                            @if ($hasInstitution)
                                <p class="apg-inst__text">
                                    <strong>{{ __($institution.'.name') }}</strong>
                                    <span>{{ __($institution.'.kind') }}</span>
                                </p>
                            @endif
                        </div>
                    @endif
                    <h1 id="amb-title" class="earn-display amb-title">{{ $programme->title }}</h1>
                    <p class="earn-lede">{{ $programme->summary }}</p>
                    <div class="earn-hero__actions">
                        @include('affiliate.partials.ambassador-action', ['p' => $programme, 'large' => true])
                        @if ($levels->isNotEmpty())
                            <a class="earn-btn earn-btn--quiet earn-btn--lg" href="#earnings">{{ __('affiliate.ambassador.page.see_earnings') }}</a>
                        @endif
                    </div>
                </div>

                @if ($best)
                    <aside class="earn-card apg-earn" aria-labelledby="apg-earn-title">
                        <p id="apg-earn-title" class="apg-earn__eyebrow">{{ $levels->count() > 1 ? __('affiliate.ambassador.page.up_to') : __('affiliate.ambassador.page.each') }}</p>
                        <p class="apg-earn__amount">{{ Affiliate::money($best['amount']) }}</p>
                        <p class="apg-earn__per">{{ __('affiliate.ambassador.page.per_admission') }}</p>
                        <ul class="apg-earn__levels" role="list">
                            @foreach ($levels as $level)
                                <li>
                                    <span>{{ $level['label'] }}</span>
                                    <span class="apg-earn__pts">{{ $points($level['points']) }}</span>
                                    <strong>{{ Affiliate::money($level['amount']) }}</strong>
                                </li>
                            @endforeach
                        </ul>
                        <p class="apg-earn__foot">
                            <x-ui-icon name="wallet" width="16" height="16" />
                            {{ __('affiliate.ambassador.page.foot', ['value' => $pointValue]) }}
                        </p>
                    </aside>
                @endif
            </div>
        </section>

        @if ($levels->isNotEmpty())
            {{-- The point system: how a recommendation becomes points, and points become money. --}}
            <section id="points" class="earn-section earn-section--tint" aria-labelledby="points-title">
                <div class="earn-wrap">
                    <div class="earn-head">
                        <h2 id="points-title" class="earn-h2">{{ __('affiliate.ambassador.page.points_heading') }}</h2>
                        <p>{{ __('affiliate.ambassador.page.points_lede') }}</p>
                    </div>
                    <ol class="apg-system" role="list">
                        @foreach (__('affiliate.ambassador.page.system') as $i => [$title, $body])
                            <li class="earn-card apg-system__item">
                                <span class="apg-system__icon" aria-hidden="true"><x-ui-icon :name="['academic', 'star', 'shield', 'wallet'][$i] ?? 'check'" width="22" height="22" /></span>
                                <span class="apg-system__step">{{ __('affiliate.ambassador.page.step', ['n' => $digits($i + 1)]) }}</span>
                                <h3 class="apg-system__title">{{ str_replace(':value', $pointValue, $title) }}</h3>
                                <p>{{ str_replace(':value', $pointValue, $body) }}</p>
                            </li>
                        @endforeach
                    </ol>

                    <div class="apg-rates">
                        @foreach ($levels as $level)
                            <div class="apg-rate">
                                <p class="apg-rate__label">{{ $level['label'] }}</p>
                                <p class="apg-rate__sum">
                                    <span class="apg-rate__pts">{{ $points($level['points']) }}</span>
                                    <span class="apg-rate__op" aria-hidden="true">×</span>
                                    <span>{{ $pointValue }}</span>
                                    <span class="apg-rate__op" aria-hidden="true">=</span>
                                    <strong>{{ Affiliate::money($level['amount']) }}</strong>
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Every programme (UGV) or class (Kingston), and what an admission to it earns. --}}
            @if ($listed > 0)
                <section id="earnings" class="earn-section" aria-labelledby="earnings-title">
                    <div class="earn-wrap">
                        <div class="earn-head">
                            <h2 id="earnings-title" class="earn-h2">{{ __('affiliate.ambassador.page.'.$tableKey.'_heading') }}</h2>
                            <p>{{ __('affiliate.ambassador.page.'.$tableKey.'_lede', ['count' => $digits($listed)]) }}</p>
                        </div>
                        <div class="earn-card apg-table-wrap">
                            <table class="apg-table">
                                <caption class="visually-hidden">{{ __('affiliate.ambassador.page.'.$tableKey.'_heading') }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('affiliate.ambassador.page.'.$tableKey.'_col') }}</th>
                                        <th scope="col">{{ __('affiliate.ambassador.page.'.$tableKey.'_col2') }}</th>
                                        <th scope="col" class="apg-table__num">{{ __('affiliate.ambassador.points') }}</th>
                                        <th scope="col" class="apg-table__num">{{ __('affiliate.ambassador.value') }}</th>
                                    </tr>
                                </thead>
                                @foreach ($levels as $level)
                                    @continue(empty($level['items']))
                                    <tbody>
                                        @if ($levels->count() > 1)
                                            <tr class="apg-table__group">
                                                <th scope="rowgroup" colspan="4">
                                                    {{ $level['label'] }}
                                                    <span>{{ __('affiliate.ambassador.page.group_note', ['points' => $points($level['points']), 'amount' => Affiliate::money($level['amount'])]) }}</span>
                                                </th>
                                            </tr>
                                        @endif
                                        @foreach ($level['items'] as $item)
                                            <tr>
                                                <th scope="row">
                                                    {{ $item['name'] }}
                                                    @isset($item['note'])<span class="apg-table__sub">{{ $item['note'] }}</span>@endisset
                                                </th>
                                                <td>
                                                    <span class="apg-tag">{{ $item['tag'] ?? $level['label'] }}</span>
                                                    @isset($item['age'])<span class="apg-table__age">{{ $item['age'] }}</span>@endisset
                                                </td>
                                                <td class="apg-table__num">{{ $points($level['points']) }}</td>
                                                <td class="apg-table__num apg-table__money">{{ Affiliate::money($level['amount']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                            </table>
                        </div>
                        <p class="apg-note">{{ __('affiliate.ambassador.page.table_note', ['value' => $pointValue]) }}</p>
                    </div>
                </section>
            @endif

            {{-- How it adds up: a few admissions at each level. --}}
            <section class="earn-section earn-section--tint" aria-labelledby="adds-title">
                <div class="earn-wrap">
                    <div class="earn-head">
                        <h2 id="adds-title" class="earn-h2">{{ __('affiliate.ambassador.page.adds_heading') }}</h2>
                        <p>{{ __('affiliate.ambassador.page.adds_lede') }}</p>
                    </div>
                    <div class="earn-card apg-table-wrap">
                        <table class="apg-table apg-table--ladder">
                            <caption class="visually-hidden">{{ __('affiliate.ambassador.page.adds_heading') }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('affiliate.ambassador.page.level_col') }}</th>
                                    @foreach ($examples as $n)
                                        <th scope="col" class="apg-table__num">{{ trans_choice('affiliate.ambassador.page.admissions', $n, ['n' => $digits($n)]) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($levels as $level)
                                    <tr>
                                        <th scope="row">{{ $level['label'] }}</th>
                                        @foreach ($examples as $n)
                                            <td class="apg-table__num apg-table__money">{{ Affiliate::money($level['amount'] * $n) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        {{-- The other institution in the group, one step away. --}}
        @if ($others->isNotEmpty())
            <section class="earn-section earn-section--tight" aria-labelledby="also-title">
                <div class="earn-wrap">
                    <h2 id="also-title" class="amb-h3">{{ __('affiliate.ambassador.page.also') }}</h2>
                    <ul class="apg-also" role="list">
                        @foreach ($others as $other)
                            @php $otherLogo = config('rich.admission_logos.'.$other->slug); @endphp
                            <li>
                                <a class="earn-card apg-also__card" href="{{ route('affiliate.programme', $other->slug) }}">
                                    @if ($otherLogo)
                                        <span class="amb-uni__logo"><img src="{{ asset($otherLogo) }}" alt="" width="48" height="48" loading="lazy" decoding="async"></span>
                                    @endif
                                    <span class="apg-also__text">
                                        <strong>{{ $other->title }}</strong>
                                        <span>{{ $other->summary }}</span>
                                    </span>
                                    <x-ui-icon name="arrow-right" width="20" height="20" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @include('affiliate.partials.ambassador-sections')
