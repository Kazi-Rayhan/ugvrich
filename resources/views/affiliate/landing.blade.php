{{--
 | Earn with us: the Professional Representative (PR) story as a scroll presentation.
 |  Slides (pinned, animated in and out as you scroll), told as a story: your network ·
 |  the people around you · four of their stories · so, what a PR is · who does what · how it works.
 |  Then ordinary sections: the Function explorer (#programmes) · trust · join (#join).
 | Styles: resources/css/pr-story.css (scoped to .rx) · behaviour: resources/js/pr-story.js,
 | loaded only when [data-pr-story] is present. Every scene reads in full without
 | JavaScript; the script adds the presentation, the Function tabs and parallax.
--}}
@php
    // The presentation's words: short, one idea per moment (lang: affiliate.story).
    $story = __('affiliate.story');
    $nodes = __('affiliate.intro.nodes');
    $tales = $story['stories'];
    // Every Function, grouped: the admission programme, the other live programmes, then each service category.
    $functionGroups = [];
    if ($admissionProgramme) {
        $functionGroups['education'] = ['label' => __('affiliate.functions.education'), 'icon' => 'cap', 'items' => [[
            'title' => __('affiliate.service_list.admission_title'),
            'text' => __('affiliate.service_list.admission_description'),
            'url' => route('affiliate.programme', $admissionProgramme->slug),
        ]]];
    }
    foreach ($programmes->reject(fn ($programme) => $programme->slug === $admissionProgramme?->slug) as $programme) {
        $functionGroups['consultancy'] ??= ['label' => __('affiliate.functions.consultancy'), 'icon' => 'people', 'items' => []];
        $functionGroups['consultancy']['items'][] = ['title' => $programme->title, 'text' => $programme->summary, 'url' => route('affiliate.programme', $programme->slug)];
    }
    $categoryIcons = ['smart-ict-services' => 'code', 'smart-electrical-systems-automation-services' => 'bolt', 'smart-infrastructure-services' => 'building', 'smart-mechanical-automobile-services' => 'gear', 'language-services' => 'chat', 'business-advisory-income-tax-services' => 'chart'];
    foreach ($services as $service) {
        $slug = $service->category->slug;
        $title = trans()->has('affiliate.service_cards.'.$service->slug.'.name') ? __('affiliate.service_cards.'.$service->slug.'.name') : $service->name;
        $functionGroups[$slug] ??= [
            'label' => trans()->has('affiliate.service_categories.'.$slug) ? __('affiliate.service_categories.'.$slug) : $service->category->name,
            'icon' => $categoryIcons[$slug] ?? 'grid',
            'items' => [],
        ];
        $functionGroups[$slug]['items'][] = [
            'title' => $title,
            'text' => trans()->has('affiliate.service_motivation.'.$service->slug) ? __('affiliate.service_motivation.'.$service->slug) : __('affiliate.service_list.service_description', ['service' => $title]),
            'url' => route('affiliate.service-programme', $service),
        ];
    }
    $functionCount = collect($functionGroups)->sum(fn ($group) => count($group['items']));

    // Hero network: people around the PR, and the services they reach.
    $orbitPeople = [[156, 176], [404, 170], [430, 322], [138, 340], [280, 412], [280, 116]];
    $orbitServices = [[70, 74], [488, 66], [512, 244], [468, 450], [80, 448]];
    $orbitLinks = [[0, 0], [5, 0], [1, 1], [5, 1], [2, 2], [2, 3], [4, 3], [3, 4], [4, 4]];
    $orbitIcons = ['cap', 'cart', 'code', 'board', 'chip'];
@endphp
<x-layouts.app :title="__('affiliate.meta.title')" :description="__('affiliate.meta.description')">
    <div class="earn rx" data-theme="earn" data-pr-story>
        @include('affiliate.partials.pr-story-icons')

        {{--
         | The presentation: each slide is a tall section whose stage pins to the
         | screen while you scroll through it. --p (0 to 1) is how far you are;
         | .rx-a parts animate in when the slide arrives and out as it leaves;
         | .rx-b parts appear once --p passes their data-at. Without the script
         | (or with reduced motion) the slides are ordinary, fully drawn sections.
        --}}

        {{-- ================================================================ slide · network --}}
        <section id="top" class="rx-slide rx-slide--hero rx-dark" data-rx-slide style="--len: 150" aria-labelledby="earn-title">
            <div class="rx-slide__stage">
                <div class="earn-wrap rx-slide__grid">
                    <div class="rx-slide__text">
                        <p class="rx-kicker rx-kicker--light rx-a" style="--s: 0"><span>01</span>{{ $story['hero']['kicker'] }}</p>
                        <h1 id="earn-title" class="rx-slide__title rx-slide__title--xl rx-a" style="--s: 1">{{ $story['hero']['title'] }}</h1>
                        <p class="rx-slide__line rx-a" style="--s: 2">{{ $story['hero']['line'] }}</p>
                        <div class="rx-actions rx-a" style="--s: 3">
                            <a class="rx-btn rx-btn--gold" href="#people">{{ $story['hero']['discover'] }}<svg class="rx-ico" aria-hidden="true"><use href="#rx-i-down"/></svg></a>
                            <a class="rx-btn rx-btn--line" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}</a>
                        </div>
                    </div>
                    <figure class="rx-slide__art rx-a" style="--s: 1" aria-hidden="true">
                        <svg class="rx-net" viewBox="0 0 560 520" focusable="false" data-rx-parallax>
                            <g data-depth="0.3">
                                <circle class="rx-ring" cx="280" cy="260" r="132"/>
                                <circle class="rx-ring rx-ring--outer" cx="280" cy="260" r="222"/>
                            </g>
                            <g data-depth="0.5">
                                @foreach ($orbitPeople as $i => [$x, $y])
                                    <path class="rx-link" d="M280 260 L{{ $x }} {{ $y }}" pathLength="100" style="--d: {{ 0.3 + $i * 0.12 }}s"/>
                                    <path class="rx-spark" d="M280 260 L{{ $x }} {{ $y }}" pathLength="100" style="--d: {{ 2 + $i * 0.55 }}s"/>
                                @endforeach
                                @foreach ($orbitLinks as $i => [$p, $s])
                                    <g class="rx-b" data-at="{{ 0.08 + $s * 0.14 }}">
                                        <path class="rx-link rx-link--faint" d="M{{ $orbitPeople[$p][0] }} {{ $orbitPeople[$p][1] }} L{{ $orbitServices[$s][0] }} {{ $orbitServices[$s][1] }}"/>
                                        <path class="rx-spark rx-spark--gold" d="M{{ $orbitPeople[$p][0] }} {{ $orbitPeople[$p][1] }} L{{ $orbitServices[$s][0] }} {{ $orbitServices[$s][1] }}" pathLength="100" style="--d: {{ 0.4 + $i * 0.45 }}s"/>
                                    </g>
                                @endforeach
                            </g>
                            <g data-depth="0.7">
                                @foreach ($orbitPeople as $i => [$x, $y])
                                    <g transform="translate({{ $x }} {{ $y }})"><g class="rx-node rx-pop" style="--d: {{ 0.5 + $i * 0.12 }}s">
                                        <circle r="20"/><use href="#rx-i-person" x="-11" y="-11" width="22" height="22"/>
                                    </g></g>
                                @endforeach
                            </g>
                            <g data-depth="1">
                                @foreach ($orbitServices as $i => [$x, $y])
                                    <g class="rx-b" data-at="{{ 0.06 + $i * 0.14 }}" transform="translate({{ $x }} {{ $y }})"><g class="rx-tile" style="--b: {{ $i * 0.7 }}s">
                                        <rect x="-28" y="-28" width="56" height="56" rx="16"/>
                                        <use href="#rx-i-{{ $orbitIcons[$i] }}" x="-12" y="-12" width="24" height="24"/>
                                        <text y="48" text-anchor="middle">{{ $nodes[$i] ?? '' }}</text>
                                    </g></g>
                                @endforeach
                            </g>
                            <g data-depth="0.2">
                                <circle class="rx-core__pulse" cx="280" cy="260" r="60"/>
                                <circle class="rx-core" cx="280" cy="260" r="58"/>
                                <use href="#rx-i-person" x="254" y="226" width="52" height="52" class="rx-core__figure"/>
                                <rect class="rx-core__badge" x="255" y="296" width="50" height="22" rx="11"/>
                                <text class="rx-core__label" x="280" y="311.5" text-anchor="middle">PR</text>
                            </g>
                        </svg>
                    </figure>
                </div>
                <p class="rx-scrollcue rx-a" style="--s: 4" aria-hidden="true">{{ $story['scroll'] }}<svg class="rx-ico"><use href="#rx-i-down"/></svg></p>
            </div>
        </section>

        {{-- ================================================================ slide · the people around you --}}
        <section id="people" class="rx-slide rx-slide--people" data-rx-slide style="--len: 170" aria-labelledby="examples-title">
            @include('affiliate.partials.pr-story-seam', ['n' => 1])
            <div class="rx-slide__stage">
                <div class="earn-wrap rx-slide__grid">
                    <div class="rx-slide__text">
                        <p class="rx-kicker rx-a" style="--s: 0"><span>02</span>{{ $story['people']['kicker'] }}</p>
                        <h2 id="examples-title" class="rx-slide__title rx-a" style="--s: 1">{{ $story['people']['title'] }}</h2>
                        <p class="rx-slide__line rx-a" style="--s: 2">{{ $story['people']['line'] }}</p>
                    </div>
                    {{-- Your contacts' messages arrive one by one as you scroll; then your reply. --}}
                    <figure class="rx-slide__art rx-a" style="--s: 1">
                        <div class="rx-phone">
                            <p class="rx-phone__bar" aria-hidden="true"><span class="rx-phone__dots"><i></i><i></i><i></i></span>{{ $story['people']['chat_title'] }}<span class="rx-phone__live"></span></p>
                            <ol class="rx-chat">
                                @foreach ($story['people']['chats'] as $i => [$who, $message])
                                    <li class="rx-msg rx-msg--{{ $i }} rx-b" data-at="{{ 0.06 + $i * 0.14 }}">
                                        <span class="rx-msg__face" aria-hidden="true"><svg class="rx-ico"><use href="#rx-i-{{ ['cap', 'store', 'code', 'board'][$i] ?? 'person' }}"/></svg></span>
                                        <span class="rx-msg__bubble"><b>{{ $who }}</b>{{ $message }}</span>
                                    </li>
                                @endforeach
                                <li class="rx-msg rx-msg--you rx-b" data-at="0.66">
                                    <span class="rx-msg__bubble"><b>{{ $story['people']['you'] }}</b>{{ $story['people']['reply'] }}</span>
                                    <span class="rx-msg__face" aria-hidden="true"><svg class="rx-ico"><use href="#rx-i-person"/></svg></span>
                                </li>
                            </ol>
                        </div>
                    </figure>
                </div>
            </div>
        </section>

        {{-- ================================================================ slides · four stories --}}
        @foreach ($tales as $i => [$tag, $need, $solution])
            @php($kind = ['edu', 'shop', 'code', 'train'][$i] ?? 'edu')
            <section id="story-{{ $i + 1 }}" class="rx-slide rx-slide--story rx-slide--{{ $kind }} {{ $kind === 'code' ? 'rx-dark' : '' }}" data-rx-slide style="--len: 160" aria-labelledby="story-title-{{ $i }}">
                @include('affiliate.partials.pr-story-seam', ['n' => $i + 2])
                <div class="rx-slide__stage">
                    <div class="earn-wrap rx-slide__grid {{ $i % 2 ? 'rx-slide__grid--flip' : '' }}">
                        <div class="rx-slide__text">
                            <p class="rx-kicker {{ $kind === 'code' ? 'rx-kicker--light' : '' }} rx-a" style="--s: 0"><span>{{ $i + 1 }}/{{ count($tales) }}</span>{{ $story['tale'] }} · {{ $tag }}</p>
                            <h2 id="story-title-{{ $i }}" class="rx-slide__title rx-slide__title--md rx-a" style="--s: 1">{{ $need }}</h2>
                            <ol class="rx-beats">
                                <li class="rx-b" data-at="0.36"><svg class="rx-ico" aria-hidden="true"><use href="#rx-i-link"/></svg>{{ $story['you_connect'] }}</li>
                                <li class="rx-b rx-beats__end" data-at="0.74"><svg class="rx-ico" aria-hidden="true"><use href="#rx-i-check"/></svg><span><small>{{ $story['we_deliver'] }}</small>{{ $solution }}</span></li>
                            </ol>
                        </div>
                        <figure class="rx-slide__art rx-a" style="--s: 1" aria-hidden="true">
                            @include('affiliate.partials.pr-story-case', ['kind' => $kind])
                        </figure>
                    </div>
                </div>
            </section>
        @endforeach

        {{-- ================================================================ slide · so, what is a PR? --}}
        <section id="what-is-pr" class="rx-slide rx-slide--define" data-rx-slide style="--len: 170" aria-labelledby="pr-intro-title">
            @include('affiliate.partials.pr-story-seam', ['n' => 6])
            <div class="rx-slide__stage">
                <div class="earn-wrap rx-slide__stack">
                    <div class="rx-slide__text rx-slide__text--center">
                        <p class="rx-kicker rx-a" style="--s: 0"><span>03</span>{{ $story['bridge']['kicker'] }}</p>
                        <h2 id="pr-intro-title" class="rx-slide__title rx-slide__title--xl rx-a" style="--s: 1">{{ $story['bridge']['title'] }}</h2>
                        <p class="rx-slide__line rx-a" style="--s: 2">{{ $story['bridge']['line'] }}</p>
                    </div>
                    <ol class="rx-chain rx-a" style="--s: 3" aria-label="{{ implode(' → ', $story['bridge']['chain']) }}">
                        @foreach ($story['bridge']['chain'] as $i => $label)
                            @php($at = 0.06 + $i * 0.16)
                            <li class="rx-chain__stop rx-chain__stop--{{ $i }} rx-b" data-at="{{ $at }}">
                                <span class="rx-chain__mark" aria-hidden="true">
                                    @if ($i === 2)
                                        <b>RICH</b>
                                    @else
                                        <svg class="rx-ico"><use href="#rx-i-{{ ['people', 'person', '', 'grid', 'coin'][$i] ?? 'grid' }}"/></svg>
                                    @endif
                                </span>
                                <span class="rx-chain__label">{{ $label }}</span>
                                @unless ($loop->last)
                                    <i class="rx-chain__bar" style="--a: {{ $at }}; --b: {{ $at + 0.16 }}" aria-hidden="true"></i>
                                @endunless
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        {{-- ================================================================ slide · you connect, we handle it --}}
        <section id="roles" class="rx-slide rx-slide--roles" data-rx-slide style="--len: 170" aria-labelledby="roles-title">
            @include('affiliate.partials.pr-story-seam', ['n' => 7])
            <div class="rx-slide__stage">
                <div class="rx-roles2">
                    <div class="rx-roles2__head earn-wrap">
                        <p class="rx-kicker rx-a" style="--s: 0"><span>04</span>{{ $story['roles']['kicker'] }}</p>
                        <h2 id="roles-title" class="rx-slide__title rx-slide__title--md rx-a" style="--s: 1">{{ $story['roles']['title'] }}</h2>
                    </div>
                    <div class="rx-roles2__halves">
                        <div class="rx-roles2__half rx-roles2__half--pr rx-a" style="--s: 2">
                            <div class="rx-roles2__who"><span class="rx-roles2__badge" aria-hidden="true"><svg class="rx-ico"><use href="#rx-i-person"/></svg></span><h3>{{ $story['roles']['you'] }}</h3></div>
                            <ol>
                                @foreach ($story['roles']['pr'] as $j => $task)
                                    <li class="rx-b" data-at="{{ 0.06 + $j * 0.1 }}"><svg class="rx-ico" aria-hidden="true"><use href="#rx-i-{{ ['search', 'link', 'send'][$j] ?? 'check' }}"/></svg>{{ $task }}</li>
                                @endforeach
                            </ol>
                        </div>
                        <div class="rx-roles2__half rx-roles2__half--rich rx-a" style="--s: 3">
                            <div class="rx-roles2__who"><span class="rx-roles2__badge rx-roles2__badge--rich" aria-hidden="true">RICH</span><h3>{{ $story['roles']['we'] }}</h3></div>
                            <ol>
                                @foreach ($story['roles']['rich'] as $j => $task)
                                    <li class="rx-b" data-at="{{ 0.5 + $j * 0.1 }}"><svg class="rx-ico" aria-hidden="true"><use href="#rx-i-{{ ['grid', 'gear', 'check'][$j] ?? 'check' }}"/></svg>{{ $task }}</li>
                                @endforeach
                            </ol>
                            <div class="rx-roles2__floor rx-b" data-at="0.78" aria-hidden="true">
                                @foreach (['cap', 'cart', 'code', 'board', 'chip', 'building'] as $icon)
                                    <span><svg class="rx-ico"><use href="#rx-i-{{ $icon }}"/></svg></span>
                                @endforeach
                            </div>
                        </div>
                        {{-- The referral crosses from the PR's side to UGV RICH's as you scroll. --}}
                        <span class="rx-roles2__token" aria-hidden="true"><svg class="rx-ico"><use href="#rx-i-send"/></svg></span>
                    </div>
                    <p class="rx-roles2__foot rx-b" data-at="0.86">{{ $story['roles']['foot'] }}</p>
                </div>
            </div>
        </section>

        {{-- ================================================================ slide · how it works --}}
        <section id="how" class="rx-slide rx-slide--how" data-rx-slide style="--len: 170" aria-labelledby="how-title">
            @include('affiliate.partials.pr-story-seam', ['n' => 8])
            <div class="rx-slide__stage">
                <div class="earn-wrap rx-slide__stack">
                    <div class="rx-slide__text rx-slide__text--center">
                        <p class="rx-kicker rx-a" style="--s: 0"><span>05</span>{{ $story['how']['kicker'] }}</p>
                        <h2 id="how-title" class="rx-slide__title rx-a" style="--s: 1">{{ $story['how']['title'] }}</h2>
                    </div>
                    <div class="rx-journey rx-a" style="--s: 2">
                        <svg class="rx-journey__wave" viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                            <path class="rx-journey__base" d="M125 36 C 250 36, 250 196, 375 196 S 500 36, 625 36 S 750 196, 875 196" vector-effect="non-scaling-stroke"/>
                        </svg>
                        <svg class="rx-journey__wave rx-journey__wave--fill" viewBox="0 0 1000 240" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                            <path d="M125 36 C 250 36, 250 196, 375 196 S 500 36, 625 36 S 750 196, 875 196" vector-effect="non-scaling-stroke"/>
                        </svg>
                        <ol class="rx-journey__steps">
                            @foreach ($story['how']['steps'] as $index => [$title, $body])
                                <li class="rx-stop {{ $loop->last ? 'rx-stop--last' : '' }} rx-b" data-at="{{ 0.08 + $index * 0.22 }}">
                                    <span class="rx-stop__mark" aria-hidden="true"><svg class="rx-ico"><use href="#rx-i-{{ ['search', 'link', 'gear', 'coin'][$index] ?? 'check' }}"/></svg></span>
                                    <span class="rx-stop__num" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <h3>{{ $title }}</h3>
                                    <p>{{ $body }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        {{-- Where you are in the story: one dot per slide, each a link to it. --}}
        <nav class="rx-dots" aria-label="{{ $story['slides'] }}">
            @foreach (array_merge(
                [['top', $story['hero']['title']], ['people', $story['people']['title']]],
                array_map(fn ($tale, $n) => ['story-'.$n, $tale[1]], $tales, range(1, count($tales))),
                [['what-is-pr', $story['bridge']['title']], ['roles', $story['roles']['title']], ['how', $story['how']['title']]]
            ) as [$anchor, $label])
                <a href="#{{ $anchor }}" data-rx-dot><span class="visually-hidden">{{ $label }}</span></a>
            @endforeach
        </nav>

        {{-- ================================================================ 06 · the Functions --}}
        <section id="programmes" class="rx-scene rx-fn" aria-labelledby="programmes-title" data-rx-tabs>
            @include('affiliate.partials.pr-story-seam', ['n' => 9])
            <div class="earn-wrap">
                <header class="rx-fn__head">
                    <span class="rx-fn__count" aria-hidden="true">{{ $functionCount }}</span>
                    <div>
                        <p class="rx-kicker"><span>06</span>{{ $story['functions']['kicker'] }}</p>
                        <h2 id="programmes-title" class="rx-h2">{{ __('affiliate.functions.heading', ['count' => $functionCount]) }}</h2>
                        <p class="rx-sub">{{ $story['functions']['line'] }}</p>
                    </div>
                </header>

                <div class="rx-fn__body">
                    {{-- Shown by the script; without it every category is listed in full. --}}
                    <div class="rx-fn__rail" role="tablist" aria-label="{{ __('affiliate.functions.groups') }}" aria-orientation="vertical" hidden>
                        @foreach ($functionGroups as $key => $group)
                            <button type="button" class="rx-fn__tab" role="tab" id="fn-tab-{{ $key }}" aria-controls="fn-{{ $key }}" aria-selected="false" tabindex="-1">
                                <svg class="rx-ico" aria-hidden="true"><use href="#rx-i-{{ $group['icon'] }}"/></svg>
                                <span class="rx-fn__tab-label">{{ $group['label'] }}</span>
                                <span class="rx-fn__tab-count">{{ count($group['items']) }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="rx-fn__panels">
                        @foreach ($functionGroups as $key => $group)
                            <section class="rx-fn__panel" id="fn-{{ $key }}" role="tabpanel" aria-labelledby="fn-title-{{ $key }}" tabindex="0">
                                <header class="rx-fn__panel-head">
                                    <svg class="rx-ico" aria-hidden="true"><use href="#rx-i-{{ $group['icon'] }}"/></svg>
                                    <h3 id="fn-title-{{ $key }}">{{ $group['label'] }}</h3>
                                    <span>{{ trans_choice('affiliate.functions.count', count($group['items']), ['count' => count($group['items'])]) }}</span>
                                </header>
                                <ol class="rx-fn__list">
                                    @foreach ($group['items'] as $j => $item)
                                        <li style="--j: {{ $j }}">
                                            <a href="{{ $item['url'] }}" class="rx-fn__item">
                                                <span class="rx-fn__item-num" aria-hidden="true">{{ str_pad((string) ($j + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                                <span class="rx-fn__item-text">
                                                    <span class="rx-fn__item-title">{{ $item['title'] }}</span>
                                                    @if ($item['text'])<span class="rx-fn__item-desc">{{ $item['text'] }}</span>@endif
                                                </span>
                                                <span class="rx-fn__item-go"><span class="visually-hidden">{{ __('affiliate.service_list.card_action') }}</span><svg class="rx-ico" aria-hidden="true"><use href="#rx-i-arrow"/></svg></span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ol>
                            </section>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- ================================================================ 07 · trust --}}
        <section id="trust" class="rx-scene rx-trust" aria-labelledby="policy-title">
            <div class="earn-wrap rx-trust__grid">
                <div class="rx-trust__head">
                    <p class="rx-kicker"><span>07</span>{{ $story['trust']['kicker'] }}</p>
                    <h2 id="policy-title" class="rx-h2">{{ $story['trust']['title'] }}</h2>
                    <p class="rx-sub">{{ $story['trust']['line'] }}</p>
                    <svg class="rx-trust__seal" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
                        <circle cx="60" cy="60" r="56"/><circle cx="60" cy="60" r="44"/>
                        <path d="M60 30 84 40v18c0 15-10 26-24 32-14-6-24-17-24-32V40z"/><path d="m48 60 8 8 16-17"/>
                    </svg>
                </div>
                <div class="rx-terms" id="policy">
                    @foreach (__('affiliate.provisions.items') as $i => [$title, $body])
                        <details class="rx-term" @if ($loop->first) open @endif>
                            <summary><span class="rx-term__num">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span><span class="rx-term__title">{{ $title }}</span><span class="rx-term__icon" aria-hidden="true"></span></summary>
                            <p>{{ $body }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ================================================================ 08 · become a PR --}}
        <section id="join" class="rx-close rx-dark" aria-labelledby="join-title">
            <svg class="rx-close__net" viewBox="0 0 1200 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
                @foreach ([[160, 120], [90, 420], [330, 520], [1040, 110], [1120, 380], [880, 540], [600, 60]] as $i => [$x, $y])
                    <path class="rx-link rx-link--faint" d="M600 330 L{{ $x }} {{ $y }}" pathLength="100"/>
                    <path class="rx-spark rx-spark--gold" d="M600 330 L{{ $x }} {{ $y }}" pathLength="100" style="--d: {{ $i * 0.6 }}s"/>
                    <circle class="rx-close__dot" cx="{{ $x }}" cy="{{ $y }}" r="6"/>
                @endforeach
            </svg>
            <div class="earn-wrap rx-close__grid">
                <div class="rx-close__text">
                    <p class="rx-kicker rx-kicker--light"><span>08</span>{{ $story['join']['kicker'] }}</p>
                    <h2 id="join-title" class="rx-close__title reveal">{{ $story['join']['title'] }}</h2>
                    <p class="rx-close__support reveal">{{ $story['join']['line'] }}</p>
                </div>
                <div class="rx-close__action reveal">
                    @auth
                        <a class="rx-btn rx-btn--gold rx-btn--xl" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}<svg class="rx-ico" aria-hidden="true"><use href="#rx-i-arrow"/></svg></a>
                        <p class="rx-close__note">{{ $story['join']['member'] }}</p>
                    @else
                        {{-- The email field is the first registration step itself. --}}
                        <form class="rx-close__form" method="POST" action="{{ route('affiliate.join.email') }}">
                            @csrf
                            <p class="rx-close__lede">{{ $story['join']['lede'] }}</p>
                            <label for="close-email">{{ __('affiliate.close.label') }}</label>
                            <div class="rx-close__inline">
                                <input class="earn-input" id="close-email" name="email" type="email" autocomplete="email" required
                                    @error('email') aria-invalid="true" aria-describedby="close-email-error" @enderror>
                                <button class="earn-btn rx-close__submit" type="submit">{{ __('affiliate.close.action') }}</button>
                            </div>
                            @error('email')<p class="earn-error rx-close__error" id="close-email-error">{{ $message }}</p>@enderror
                            <p class="rx-close__note">{{ $story['join']['note'] }}</p>
                        </form>
                        <a class="rx-btn rx-btn--gold rx-btn--xl" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}<svg class="rx-ico" aria-hidden="true"><use href="#rx-i-arrow"/></svg></a>
                    @endauth
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
