{{--
 | Earn with us: the Professional Representative (PR) story.
 | Six scenes told in order: the hero network, what a PR is, four real-life
 | examples, who does what, how it works, and the invitation to join. The
 | programmes and the common rules sit between the steps and the close.
 | Styles: resources/css/pr-story.css · behaviour: resources/js/pr-story.js
 | (loaded only when [data-pr-story] is on the page). Everything reads and
 | works without JavaScript; the script only adds the tabs and step timing.
--}}
@php
    $nodes = __('affiliate.intro.nodes');
    $flow = __('affiliate.intro.flow');
    $diagram = __('affiliate.intro.diagram');
    $examples = __('affiliate.intro.examples');
    $needs = __('affiliate.intro.example_needs');
    $beats = __('affiliate.intro.story_beats');
    $steps = __('affiliate.how.steps');

    // The definition stays word for word; its key phrases are marked, not rewritten.
    $definition = e(__('affiliate.intro.lede'));
    foreach (__('affiliate.intro.highlights') as $i => $phrase) {
        $definition = preg_replace('/'.preg_quote(e($phrase), '/').'/u', '<mark class="prs-mark" style="--i: '.$i.'">$0</mark>', $definition, 1);
    }

    $kinds = ['edu', 'shop', 'code', 'train'];
    $needIcons = ['cap', 'store', 'phone', 'board'];
    $stepIcons = ['search', 'link', 'gear', 'coin'];

    // The closing network: hubs (people) and the services they reach.
    $hubs = [[600, 300], [330, 200], [870, 190], [300, 420], [900, 410]];
    $ends = [[120, 90, 'cap'], [110, 300, 'cart'], [150, 500, 'code'], [1080, 80, 'board'], [1100, 290, 'chip'], [1060, 500, 'spark'], [480, 60, 'people'], [720, 520, 'coin']];
    $endHub = [1, 1, 3, 2, 4, 4, 1, 3];
@endphp
<x-layouts.app :title="__('affiliate.meta.title')" :description="__('affiliate.meta.description')">
    <div class="earn prs" data-theme="earn" data-pr-story>
        {{-- One icon sprite for the whole page: stroke icons on a 24 grid. --}}
        <svg class="prs-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <symbol id="prs-i-cap" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9.5 12 4.5l10 5-10 5z"/><path d="M6 11.5v4.8c0 1.4 2.7 2.9 6 2.9s6-1.5 6-2.9v-4.8M22 9.5v5.5"/></g></symbol>
                <symbol id="prs-i-store" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.5 5.6 4h12.8L20 9.5M4.5 10.5V20h15v-9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0M10 20v-5h4v5"/></g></symbol>
                <symbol id="prs-i-cart" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2.2l2.3 10.5h10.7L20.5 7H6.3"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></g></symbol>
                <symbol id="prs-i-code" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5.5l-3 13"/></g></symbol>
                <symbol id="prs-i-phone" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18h3M9.5 8.5 8 10l1.5 1.5M14.5 8.5 16 10l-1.5 1.5"/></g></symbol>
                <symbol id="prs-i-board" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h18M4 4v10.5h16V4M12 14.5V18M8 21l4-3 4 3M8 11V9M12 11V7.5M16 11V8.5"/></g></symbol>
                <symbol id="prs-i-chip" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9.5 9.5h5v5h-5zM9 2.5V6M15 2.5V6M9 18v3.5M15 18v3.5M2.5 9H6M2.5 15H6M18 9h3.5M18 15h3.5"/></g></symbol>
                <symbol id="prs-i-spark" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c.6 4.6 2.9 7.2 7.5 8-4.6.8-6.9 3.4-7.5 8-.6-4.6-2.9-7.2-7.5-8 4.6-.8 6.9-3.4 7.5-8z"/><path d="M19 3v3M17.5 4.5h3"/></g></symbol>
                <symbol id="prs-i-person" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7.5" r="4"/><path d="M4 21c0-4.2 3.6-7.2 8-7.2s8 3 8 7.2"/></g></symbol>
                <symbol id="prs-i-people" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6.2 6.5-6.2s6.5 2.6 6.5 6.2M15.5 4.6a3.5 3.5 0 0 1 0 6.8M17.8 14.2c2.2.7 3.7 2.8 3.7 5.8"/></g></symbol>
                <symbol id="prs-i-grid" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><path d="M17 13.5v7M13.5 17h7"/></g></symbol>
                <symbol id="prs-i-search" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></g></symbol>
                <symbol id="prs-i-link" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4.2 4.2 0 0 0 6 0l3-3a4.2 4.2 0 0 0-6-6l-1 1M14 10a4.2 4.2 0 0 0-6 0l-3 3a4.2 4.2 0 0 0 6 6l1-1"/></g></symbol>
                <symbol id="prs-i-send" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/></g></symbol>
                <symbol id="prs-i-eye" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></g></symbol>
                <symbol id="prs-i-gear" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1"/></g></symbol>
                <symbol id="prs-i-coin" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 6.5v11M14.8 9.2c-.4-.9-1.5-1.5-2.8-1.5-1.6 0-2.8.9-2.8 2.1 0 2.8 5.8 1.6 5.8 4.4 0 1.2-1.3 2.1-3 2.1-1.4 0-2.6-.6-3-1.6"/></g></symbol>
                <symbol id="prs-i-check" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></g></symbol>
                <symbol id="prs-i-arrow" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></g></symbol>
                <symbol id="prs-i-down" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M6 13l6 6 6-6"/></g></symbol>
                <radialGradient id="prs-g-core" cx="35%" cy="30%" r="80%"><stop offset="0" stop-color="#5fa35a"/><stop offset="1" stop-color="#1f4f22"/></radialGradient>
                <linearGradient id="prs-g-line" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#8fbf8b"/><stop offset="1" stop-color="#f2cd6b"/></linearGradient>
                <linearGradient id="prs-g-gold" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#f7dc8f"/><stop offset="1" stop-color="#e3b33f"/></linearGradient>
            </defs>
        </svg>

        {{-- ============================================== Scene 1 · hero --}}
        <section class="prs-hero" aria-labelledby="earn-title">
            <div class="prs-hero__sky" aria-hidden="true"></div>
            <div class="earn-wrap prs-hero__grid">
                <div class="prs-hero__text">
                    <p class="prs-eyebrow prs-eyebrow--light"><span class="prs-eyebrow__dot"></span>UGV RICH · PR</p>
                    <h1 id="earn-title" class="prs-display">{{ __('affiliate.hero.title') }}</h1>
                    <p class="prs-hero__lede">{{ __('affiliate.hero.lede') }}</p>
                    <div class="prs-actions">
                        <a class="prs-btn prs-btn--gold" href="#what-is-pr">{{ __('affiliate.hero.discover') }}<svg class="prs-ico" aria-hidden="true"><use href="#prs-i-down"/></svg></a>
                        <a class="prs-btn prs-btn--ghost" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}</a>
                    </div>
                </div>

                {{-- One person at the centre, the people they know around them, and the services those people need beyond. --}}
                <figure class="prs-orbit" data-prs-parallax>
                    <svg viewBox="0 0 560 520" role="img" aria-labelledby="prs-orbit-title" focusable="false">
                        <title id="prs-orbit-title">{{ implode(' · ', $nodes) }}</title>
                        <g class="prs-orbit__rings" data-depth="0.3">
                            <circle cx="280" cy="260" r="132"/>
                            <circle cx="280" cy="260" r="222" class="prs-orbit__ring--outer"/>
                        </g>
                        @php
                            $orbitPeople = [[156, 176], [404, 170], [430, 322], [138, 340], [280, 412], [280, 116]];
                            $orbitServices = [[70, 74], [488, 66], [512, 244], [468, 450], [80, 448]];
                            $orbitLinks = [[0, 0], [5, 0], [1, 1], [5, 1], [2, 2], [2, 3], [4, 3], [3, 4], [4, 4]];
                            $serviceIcons = ['cap', 'cart', 'code', 'board', 'chip'];
                        @endphp
                        <g class="prs-orbit__links" data-depth="0.5">
                            @foreach ($orbitPeople as $i => [$x, $y])
                                <path class="prs-line" d="M280 260 L{{ $x }} {{ $y }}" pathLength="100"/>
                                <path class="prs-spark" d="M280 260 L{{ $x }} {{ $y }}" pathLength="100" style="--d: {{ $i * 0.55 }}s"/>
                            @endforeach
                            @foreach ($orbitLinks as $i => [$p, $s])
                                <path class="prs-line prs-line--faint" d="M{{ $orbitPeople[$p][0] }} {{ $orbitPeople[$p][1] }} L{{ $orbitServices[$s][0] }} {{ $orbitServices[$s][1] }}" pathLength="100"/>
                                <path class="prs-spark prs-spark--gold" d="M{{ $orbitPeople[$p][0] }} {{ $orbitPeople[$p][1] }} L{{ $orbitServices[$s][0] }} {{ $orbitServices[$s][1] }}" pathLength="100" style="--d: {{ 0.8 + $i * 0.45 }}s"/>
                            @endforeach
                        </g>
                        <g class="prs-orbit__people" data-depth="0.7">
                            @foreach ($orbitPeople as $i => [$x, $y])
                                <g class="prs-person" transform="translate({{ $x }} {{ $y }})" style="--d: {{ 0.2 + $i * 0.08 }}s">
                                    <circle r="21"/>
                                    <use href="#prs-i-person" x="-11" y="-11" width="22" height="22"/>
                                </g>
                            @endforeach
                        </g>
                        <g class="prs-orbit__services" data-depth="1">
                            @foreach ($orbitServices as $i => [$x, $y])
                                <g transform="translate({{ $x }} {{ $y }})">
                                    <g class="prs-service" style="--d: {{ $i * 0.7 }}s">
                                        <rect x="-30" y="-30" width="60" height="60" rx="18"/>
                                        <use href="#prs-i-{{ $serviceIcons[$i] }}" x="-13" y="-13" width="26" height="26"/>
                                        <text y="50" text-anchor="middle">{{ $nodes[$i] ?? '' }}</text>
                                    </g>
                                </g>
                            @endforeach
                        </g>
                        <g class="prs-orbit__core" data-depth="0.2">
                            <circle class="prs-core__pulse" cx="280" cy="260" r="64"/>
                            <circle class="prs-core__halo" cx="280" cy="260" r="80"/>
                            <circle class="prs-core__disc" cx="280" cy="260" r="62"/>
                            <use href="#prs-i-person" x="252" y="222" width="56" height="56" class="prs-core__figure"/>
                            <rect class="prs-core__badge" x="254" y="300" width="52" height="24" rx="12"/>
                            <text class="prs-core__label" x="280" y="317" text-anchor="middle">PR</text>
                        </g>
                    </svg>
                </figure>
            </div>
        </section>

        {{-- ============================================== Scene 2 · what is a PR --}}
        <section id="what-is-pr" class="prs-define" aria-labelledby="pr-intro-title">
            <div class="earn-wrap">
                <div class="prs-head prs-head--center reveal">
                    <p class="prs-eyebrow"><span class="prs-eyebrow__num">01</span>PR</p>
                    <h2 id="pr-intro-title" class="prs-h2">{{ __('affiliate.intro.heading') }}</h2>
                </div>
                <blockquote class="prs-statement reveal">
                    <span class="prs-statement__quote" aria-hidden="true">“</span>
                    <p>{!! $definition !!}</p>
                </blockquote>

                <ol class="prs-chain reveal" aria-label="{{ implode(' → ', $diagram) }}">
                    @foreach ($diagram as $i => $label)
                        <li class="prs-chain__node prs-chain__node--{{ $i }}" style="--i: {{ $i }}">
                            <span class="prs-chain__icon" aria-hidden="true">
                                @if ($i === 2)
                                    <span class="prs-chain__mono">RICH</span>
                                @else
                                    <svg class="prs-ico"><use href="#prs-i-{{ ['people', 'person', '', 'grid'][$i] }}"/></svg>
                                @endif
                            </span>
                            <span class="prs-chain__label">{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ============================================== Scene 3 · real-life examples --}}
        <section id="examples" class="prs-stories" aria-labelledby="examples-title" data-prs-stories>
            <div class="earn-wrap">
                <div class="prs-head reveal">
                    <p class="prs-eyebrow"><span class="prs-eyebrow__num">02</span>{{ implode(' · ', array_slice($flow, 0, 3)) }}</p>
                    <h2 id="examples-title" class="prs-h2">{{ __('affiliate.intro.examples_lede') }}</h2>
                    <p class="prs-sub">{{ __('affiliate.intro.examples_full') }}</p>
                </div>

                <div class="prs-stories__body">
                    {{-- Shown by the script; without it every story is listed in full below. --}}
                    <div class="prs-tabs" role="tablist" aria-label="{{ __('affiliate.intro.examples_lede') }}" hidden>
                        @foreach ($examples as $i => [$title])
                            <button type="button" class="prs-tab prs-tab--{{ $kinds[$i] }}" role="tab" id="story-tab-{{ $i }}" aria-controls="story-{{ $i }}" aria-selected="false" tabindex="-1">
                                <span class="prs-tab__icon" aria-hidden="true"><svg class="prs-ico"><use href="#prs-i-{{ $needIcons[$i] }}"/></svg></span>
                                <span class="prs-tab__title">{{ $title }}</span>
                                <span class="prs-tab__bar" aria-hidden="true"><i></i></span>
                            </button>
                        @endforeach
                    </div>

                    <div class="prs-stage">
                        @foreach ($examples as $i => [$title, $solution])
                            <article class="prs-story prs-story--{{ $kinds[$i] }}" id="story-{{ $i }}" role="tabpanel" aria-labelledby="story-tab-{{ $i }}">
                                <header class="prs-story__head">
                                    <span class="prs-story__num">0{{ $i + 1 }}</span>
                                    <h3>{{ $title }}</h3>
                                </header>

                                <svg class="prs-story__art" viewBox="0 0 600 270" aria-hidden="true" focusable="false">
                                    <ellipse class="prs-art__floor" cx="300" cy="248" rx="270" ry="14"/>
                                    {{-- The return arc: the solution finds its way back to the person. --}}
                                    <path class="prs-art__return" d="M454 60 C 390 4, 250 4, 180 52" pathLength="100"/>

                                    {{-- The person and their need. --}}
                                    <g class="prs-art__seeker">
                                        <circle cx="100" cy="150" r="17"/>
                                        <path d="M66 228c0-25 15-42 34-42s34 17 34 42z"/>
                                    </g>
                                    <g class="prs-art__bubble">
                                        <circle cx="116" cy="124" r="4"/><circle cx="128" cy="110" r="6"/>
                                        <rect x="88" y="26" width="92" height="66" rx="22"/>
                                        <use href="#prs-i-{{ $needIcons[$i] }}" x="116" y="41" width="36" height="36"/>
                                    </g>

                                    <path class="prs-art__path prs-art__path--1" d="M140 206 C 190 206, 214 206, 260 206" pathLength="100"/>

                                    {{-- You, the PR. --}}
                                    <g class="prs-art__pr">
                                        <circle class="prs-art__pr-halo" cx="300" cy="206" r="50"/>
                                        <circle cx="300" cy="206" r="38"/>
                                        <use href="#prs-i-person" x="282" y="186" width="36" height="36"/>
                                        <rect x="282" y="236" width="36" height="20" rx="10"/>
                                        <text x="300" y="250" text-anchor="middle">PR</text>
                                    </g>

                                    <path class="prs-art__path prs-art__path--2" d="M340 206 C 386 206, 410 206, 452 206" pathLength="100"/>

                                    {{-- UGV RICH. --}}
                                    <g class="prs-art__rich">
                                        <rect x="452" y="170" width="104" height="72" rx="20"/>
                                        <text x="504" y="200" text-anchor="middle" class="prs-art__rich-small">UGV</text>
                                        <text x="504" y="222" text-anchor="middle">RICH</text>
                                    </g>

                                    {{-- The solution, drawn for each example. --}}
                                    <g transform="translate(454 30)"><g class="prs-art__solution">
                                        <rect class="prs-art__card" width="100" height="104" rx="18"/>
                                        @if ($kinds[$i] === 'edu')
                                                <path class="prs-art__ink" d="M18 42 50 22l32 20z"/>
                                                <rect class="prs-art__ink-2" x="24" y="46" width="7" height="30" rx="2"/><rect class="prs-art__ink-2" x="38" y="46" width="7" height="30" rx="2"/>
                                                <rect class="prs-art__ink-2" x="55" y="46" width="7" height="30" rx="2"/><rect class="prs-art__ink-2" x="69" y="46" width="7" height="30" rx="2"/>
                                                <rect class="prs-art__ink" x="16" y="78" width="68" height="8" rx="3"/>
                                                <circle class="prs-art__accent" cx="50" cy="34" r="4"/>
                                            @elseif ($kinds[$i] === 'shop')
                                                <rect class="prs-art__frame" x="12" y="18" width="76" height="66" rx="8"/>
                                                <path class="prs-art__frame" d="M12 31h76"/>
                                                <circle class="prs-art__accent" cx="20" cy="24.5" r="2"/><circle class="prs-art__ink-2" cx="27" cy="24.5" r="2"/>
                                                <rect class="prs-art__ink-2" x="20" y="38" width="18" height="16" rx="4"/><rect class="prs-art__ink-2" x="41" y="38" width="18" height="16" rx="4"/><rect class="prs-art__ink-2" x="62" y="38" width="18" height="16" rx="4"/>
                                                <rect class="prs-art__accent" x="20" y="62" width="34" height="14" rx="7"/>
                                                <use href="#prs-i-cart" x="58" y="58" width="22" height="22" class="prs-art__ink-use"/>
                                            @elseif ($kinds[$i] === 'code')
                                                <rect class="prs-art__frame" x="30" y="10" width="42" height="80" rx="10"/>
                                                <rect class="prs-art__ink" x="38" y="22" width="20" height="5" rx="2.5"/>
                                                <rect class="prs-art__accent" x="42" y="32" width="22" height="5" rx="2.5"/>
                                                <rect class="prs-art__ink-2" x="42" y="42" width="16" height="5" rx="2.5"/>
                                                <rect class="prs-art__ink" x="38" y="52" width="24" height="5" rx="2.5"/>
                                                <rect class="prs-art__ink-2" x="38" y="66" width="26" height="12" rx="6"/>
                                                <use href="#prs-i-code" x="4" y="38" width="24" height="24" class="prs-art__ink-use"/>
                                            @elseif ($kinds[$i] === 'train')
                                                <rect class="prs-art__frame" x="10" y="14" width="80" height="54" rx="6"/>
                                                <rect class="prs-art__ink-2" x="22" y="44" width="10" height="14" rx="2"/>
                                                <rect class="prs-art__ink" x="37" y="34" width="10" height="24" rx="2"/>
                                                <rect class="prs-art__accent" x="52" y="26" width="10" height="32" rx="2"/>
                                                <rect class="prs-art__ink-2" x="67" y="38" width="10" height="20" rx="2"/>
                                                <path class="prs-art__frame" d="M50 68v14M38 92l12-8 12 8"/>
                                        @endif
                                        <g class="prs-art__tick" transform="translate(92 6)">
                                            <circle r="13"/>
                                            <use href="#prs-i-check" x="-8" y="-8" width="16" height="16"/>
                                        </g>
                                    </g></g>
                                </svg>

                                <ol class="prs-beats">
                                    <li class="prs-beat prs-beat--1"><span class="prs-beat__tag">{{ $beats[0] }}</span><p>{{ $needs[$i] ?? '' }}</p></li>
                                    <li class="prs-beat prs-beat--2"><span class="prs-beat__tag">{{ $beats[1] }}</span><p>{{ $steps[1][1] }}</p></li>
                                    <li class="prs-beat prs-beat--3"><span class="prs-beat__tag">{{ $beats[2] }}</span><p>{{ $solution }}</p></li>
                                </ol>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================== Scene 4 · you connect, we handle it --}}
        <section class="prs-roles" aria-labelledby="roles-title">
            <div class="earn-wrap">
                <div class="prs-head prs-head--center reveal">
                    <p class="prs-eyebrow"><span class="prs-eyebrow__num">03</span>PR + UGV RICH</p>
                    <h2 id="roles-title" class="prs-h2 prs-h2--xl">{{ __('affiliate.intro.roles_heading') }}</h2>
                </div>

                <div class="prs-roles__split">
                    <article class="prs-role prs-role--pr reveal">
                        <header class="prs-role__head">
                            <span class="prs-role__avatar" aria-hidden="true"><svg class="prs-ico"><use href="#prs-i-person"/></svg></span>
                            <div><span class="prs-role__label">PR</span><h3>{{ $flow[1] }}</h3></div>
                        </header>
                        <ol class="prs-role__list">
                            @foreach (__('affiliate.intro.pr_role') as $j => $task)
                                <li style="--j: {{ $j }}"><svg class="prs-ico" aria-hidden="true"><use href="#prs-i-{{ ['search', 'link', 'send'][$j] ?? 'check' }}"/></svg><span>{{ $task }}</span></li>
                            @endforeach
                        </ol>
                    </article>

                    <div class="prs-roles__bridge" aria-hidden="true">
                        <span class="prs-roles__track"><i></i><i></i><i></i></span>
                        <svg class="prs-ico"><use href="#prs-i-arrow"/></svg>
                    </div>

                    <article class="prs-role prs-role--rich reveal">
                        <header class="prs-role__head">
                            <span class="prs-role__avatar prs-role__avatar--rich" aria-hidden="true">RICH</span>
                            <div><span class="prs-role__label">UGV RICH</span><h3>{{ $flow[2] }}</h3></div>
                        </header>
                        <ol class="prs-role__list">
                            @foreach (__('affiliate.intro.rich_role') as $j => $task)
                                <li style="--j: {{ $j }}"><svg class="prs-ico" aria-hidden="true"><use href="#prs-i-{{ ['eye', 'gear', 'spark'][$j] ?? 'check' }}"/></svg><span>{{ $task }}</span></li>
                            @endforeach
                        </ol>
                    </article>
                </div>

                <p class="prs-roles__note reveal">{{ __('affiliate.intro.connect') }}</p>
            </div>
        </section>

        {{-- ============================================== Scene 5 · how it works --}}
        <section id="how" class="prs-how" aria-labelledby="how-title">
            <div class="earn-wrap">
                <div class="prs-head reveal">
                    <p class="prs-eyebrow"><span class="prs-eyebrow__num">04</span>{{ __('affiliate.steps.label') }}</p>
                    <h2 id="how-title" class="prs-h2">{{ __('affiliate.how.heading') }}</h2>
                    <p class="prs-sub">{{ __('affiliate.how.lede') }}</p>
                </div>
                <ol class="prs-steps" data-prs-steps style="--count: {{ count($steps) }}">
                    @foreach ($steps as $index => [$title, $body])
                        <li class="prs-step {{ $loop->last ? 'prs-step--last' : '' }}">
                            <span class="prs-step__marker" aria-hidden="true">
                                <svg class="prs-ico"><use href="#prs-i-{{ $stepIcons[$index] ?? 'check' }}"/></svg>
                            </span>
                            <span class="prs-step__num" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $body }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Programmes: where a new PR starts. The admission programme leads. --}}
        <section id="programmes" class="earn-section earn-section--tint" aria-labelledby="programmes-title">
            <div class="earn-wrap">
                <div class="earn-head">
                    <h2 id="programmes-title" class="earn-h2">{{ __('affiliate.programmes.heading') }}</h2>
                    <p>{{ __('affiliate.programmes.lede') }}</p>
                    <p class="prs-platform-copy">{{ __('affiliate.intro.platform') }}</p>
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

        {{-- ============================================== Scene 6 · the opportunity --}}
        <section id="join" class="prs-close" aria-labelledby="join-title">
            {{-- Many connections fanning out to many services: the network at full size. --}}
            <svg class="prs-close__net" viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
                @foreach (array_slice($hubs, 1) as $i => [$x, $y])
                    <path class="prs-line" d="M600 300 L{{ $x }} {{ $y }}" pathLength="100"/>
                    <path class="prs-spark" d="M600 300 L{{ $x }} {{ $y }}" pathLength="100" style="--d: {{ $i * 0.6 }}s"/>
                @endforeach
                @foreach ($ends as $i => [$x, $y, $icon])
                    @php([$hx, $hy] = $hubs[$endHub[$i]])
                    <path class="prs-line prs-line--faint" d="M{{ $hx }} {{ $hy }} L{{ $x }} {{ $y }}" pathLength="100"/>
                    <path class="prs-spark prs-spark--gold" d="M{{ $hx }} {{ $hy }} L{{ $x }} {{ $y }}" pathLength="100" style="--d: {{ 1 + $i * 0.4 }}s"/>
                    <g transform="translate({{ $x }} {{ $y }})"><g class="prs-service" style="--d: {{ $i * 0.5 }}s">
                        <rect x="-26" y="-26" width="52" height="52" rx="16"/>
                        <use href="#prs-i-{{ $icon }}" x="-12" y="-12" width="24" height="24"/>
                    </g></g>
                @endforeach
                @foreach (array_slice($hubs, 1) as [$x, $y])
                    <g class="prs-person" transform="translate({{ $x }} {{ $y }})"><circle r="20"/><use href="#prs-i-person" x="-11" y="-11" width="22" height="22"/></g>
                @endforeach
                <circle class="prs-core__pulse" cx="600" cy="300" r="56"/>
            </svg>

            <div class="earn-wrap prs-close__inner">
                <p class="prs-eyebrow prs-eyebrow--light"><span class="prs-eyebrow__num">05</span>PR</p>
                <h2 id="join-title" class="prs-close__title reveal">{{ __('affiliate.how.tagline') }}</h2>
                <p class="prs-close__support reveal">{{ __('affiliate.close.heading') }}</p>
                <a class="prs-btn prs-btn--gold prs-btn--xl reveal" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}<svg class="prs-ico" aria-hidden="true"><use href="#prs-i-arrow"/></svg></a>

                @auth
                    <p class="prs-close__note">{{ __('affiliate.close.note') }}</p>
                @else
                    {{-- The email field is the first registration step itself. --}}
                    <form class="prs-close__form" method="POST" action="{{ route('affiliate.join.email') }}">
                        @csrf
                        <p class="prs-close__lede">{{ __('affiliate.close.lede') }}</p>
                        <label for="close-email">{{ __('affiliate.close.label') }}</label>
                        <div class="prs-close__inline">
                            <input class="earn-input" id="close-email" name="email" type="email" autocomplete="email" required
                                @error('email') aria-invalid="true" aria-describedby="close-email-error" @enderror>
                            <button class="earn-btn" type="submit">{{ __('affiliate.close.action') }}</button>
                        </div>
                        @error('email')<p class="earn-error prs-close__error" id="close-email-error">{{ $message }}</p>@enderror
                        <p class="prs-close__note">{{ __('affiliate.close.note') }}</p>
                    </form>
                @endauth
            </div>
        </section>
    </div>
</x-layouts.app>
