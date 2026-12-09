{{--
    The earning process, drawn and animated: sign up, join a programme, refer,
    RICH verifies, get paid. One CSS loop (earn-with-us.css, "process") plays
    the stages in turn; the captions below light up in step with the drawing.
    With reduced motion the drawing rests on its finished frame.
--}}
@php
    $stages = __('affiliate.process.stages');
    $digits = app()->getLocale() === 'bn' ? ['১', '২', '৩', '৪', '৫'] : ['1', '2', '3', '4', '5'];
    $tiles = [96, 288, 480, 672, 864];
@endphp

<div class="earn-proc">
    <svg class="earn-proc__art" viewBox="0 84 960 252" role="img" aria-labelledby="earn-proc-title" focusable="false">
        <title id="earn-proc-title">{{ __('affiliate.process.alt') }}</title>

        {{-- Tiles, the dashes between them, and the lit outline that walks along them. --}}
        @foreach ($tiles as $i => $x)
            <rect class="pp-surface pp-edge" x="{{ $x - 72 }}" y="104" width="144" height="144" rx="24" />
            <rect class="pp-hl" style="--i: {{ $i }}" x="{{ $x - 72 }}" y="104" width="144" height="144" rx="24" />
            @unless ($loop->last)
                <path class="pp-dash" d="M{{ $x + 80 }} 176H{{ $x + 112 }}" />
            @endunless
        @endforeach

        {{-- 1 · Sign up: the form fills, then a check. --}}
        <circle class="pp-wash" cx="96" cy="146" r="18" />
        <circle class="pp-accent" cx="96" cy="141" r="7" />
        <path class="pp-accent" d="M84 158a12 12 0 0 1 24 0Z" />
        <rect class="pp-line pp-grow" x="60" y="176" width="72" height="8" rx="4" />
        <rect class="pp-rule pp-grow pp-grow--late" x="60" y="192" width="50" height="8" rx="4" />
        <rect class="pp-accent" x="60" y="210" width="72" height="20" rx="10" />
        <g class="pp-pop pp-pop--1">
            <circle class="pp-accent" cx="158" cy="110" r="16" />
            <path class="pp-tick" d="m150 110 5 5 10-10" />
        </g>

        {{-- 2 · Join a programme: one card rises from the fan. --}}
        <rect class="pp-paper" x="238" y="134" width="70" height="88" rx="10" transform="rotate(-10 273 178)" />
        <rect class="pp-paper" x="268" y="134" width="70" height="88" rx="10" transform="rotate(10 303 178)" />
        <g class="pp-lift">
            <rect class="pp-surface pp-edge" x="250" y="124" width="76" height="100" rx="12" />
            <rect class="pp-navy" x="258" y="132" width="60" height="34" rx="7" />
            <circle class="pp-gold" cx="304" cy="142" r="5" />
            <path class="pp-line" d="m264 160 12-14 8 9 6-5 12 10Z" />
            <rect class="pp-muted" x="258" y="174" width="48" height="7" rx="3.5" />
            <rect class="pp-rule" x="258" y="187" width="34" height="6" rx="3" />
            <rect class="pp-accent" x="258" y="202" width="40" height="14" rx="7" />
            <rect class="pp-ring" x="250" y="124" width="76" height="100" rx="12" />
        </g>

        {{-- 3 · Refer: the client or student, a check once the referral arrives. --}}
        <circle class="pp-paper3" cx="480" cy="168" r="34" />
        <path class="pp-navy2" d="M456 200a24 24 0 0 1 48 0Z" />
        <circle class="pp-skin" cx="480" cy="163" r="12" />
        <path class="pp-navy" d="m460 150 20-9 20 9-20 9Z" />
        <path class="pp-cord" d="M497 152v12" />
        <rect class="pp-rule" x="450" y="214" width="60" height="7" rx="3.5" />
        <g class="pp-pop pp-pop--3">
            <circle class="pp-accent" cx="542" cy="110" r="16" />
            <path class="pp-tick" d="m534 110 5 5 10-10" />
        </g>

        {{-- 4 · RICH verifies: the shield, its check and one pulse. --}}
        <circle class="pp-pulse" cx="672" cy="176" r="58" />
        <path class="pp-accent" d="M672 118l44 16v36c0 30-19 52-44 62-25-10-44-32-44-62v-36Z" />
        <path class="pp-shine" d="M672 130l34 12v28c0 23-15 41-34 49Z" />
        <path class="pp-tick pp-tick--big pp-pop pp-pop--4" d="m654 174 12 12 24-26" />

        {{-- 5 · Get paid: a coin drops into the wallet and the balance fills. --}}
        <g class="pp-coin">
            <circle class="pp-gold pp-coin-edge" cx="852" cy="150" r="18" />
            <text class="pp-coin-sign" x="852" y="157" text-anchor="middle">৳</text>
        </g>
        <rect class="pp-navy" x="818" y="164" width="92" height="62" rx="12" />
        <rect class="pp-navy2" x="818" y="164" width="92" height="18" rx="9" />
        <rect class="pp-surface" x="878" y="186" width="36" height="22" rx="8" />
        <circle class="pp-accent" cx="890" cy="197" r="4" />
        <rect class="pp-navy2" x="830" y="208" width="40" height="6" rx="3" />
        <rect class="pp-line pp-bar" x="830" y="208" width="40" height="6" rx="3" />

        {{-- The referral in flight, from the programme to the client. --}}
        <g class="pp-env">
            <rect class="pp-gold" x="312" y="118" width="38" height="28" rx="5" />
            <path class="pp-flap" d="m312 123 19 13 19-13" />
        </g>

        {{-- The track: it fills as the stages pass, each dot lighting on its turn. --}}
        <path class="pp-track-bed" d="M96 316H864" />
        <path class="pp-track" d="M96 316H864" />
        @foreach ($tiles as $i => $x)
            <circle class="pp-dot-bed" cx="{{ $x }}" cy="316" r="9" />
            <circle class="pp-dot pp-dot--{{ $i + 1 }}" cx="{{ $x }}" cy="316" r="9" />
        @endforeach
    </svg>

    <ol class="earn-proc__list">
        @foreach ($stages as [$title, $body])
            <li class="earn-proc__stage" style="--i: {{ $loop->index }}">
                <span class="earn-proc__num" aria-hidden="true">{{ $digits[$loop->index] ?? $loop->iteration }}</span>
                <h3 class="earn-proc__title">{{ $title }}</h3>
                <p>{{ $body }}</p>
            </li>
        @endforeach
    </ol>
</div>
