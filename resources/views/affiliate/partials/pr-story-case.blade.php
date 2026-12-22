{{--
 | One drawn composition per real-life example on the PR story page.
 | Parts marked .rx-b appear in order as the slide scrolls (data-at is the
 | slide progress, 0 to 1, at which each appears): the person and their need,
 | the PR making the connection, UGV RICH and its solution, then the tick.
 | Purely decorative: the text beside it carries the meaning.
--}}
@if ($kind === 'edu')
    <svg viewBox="0 0 640 420" focusable="false">
        <circle class="c-sun rx-b" data-at="0.54" cx="540" cy="80" r="46"/>
        <path class="c-ground" d="M10 372H630"/>
        <g class="c-person rx-b" data-at="0.05" transform="translate(96 300)">
            <circle cy="-40" r="16"/><path d="M-26 46c0-30 11-54 26-54s26 24 26 54z"/>
            <path class="c-ink" d="M-20 -56 0 -66l20 10-20 10z"/>
        </g>
        <g class="c-bubble rx-b" data-at="0.12" transform="translate(150 190)">
            <rect x="-6" y="-44" width="76" height="56" rx="20"/><use href="#rx-i-cap" x="14" y="-34" width="36" height="36"/>
        </g>
        <path class="c-route rx-b" data-at="0.29" d="M118 344 C 160 372, 190 372, 214 346"/>
        <g class="c-pr rx-b" data-at="0.36" transform="translate(238 336)">
            <circle class="c-pr__halo" r="40"/><circle r="28"/>
            <use href="#rx-i-person" x="-14" y="-15" width="28" height="28"/>
            <rect x="-17" y="20" width="34" height="18" rx="9"/><text y="33" text-anchor="middle">PR</text>
        </g>
        <path class="c-route rx-b" data-at="0.48" d="M262 346 C 330 392, 420 392, 470 346"/>
        <g class="c-building rx-b" data-at="0.55">
            <path class="c-ink" d="M330 190 470 120l140 70z"/>
            <rect class="c-ink" x="330" y="190" width="280" height="12" rx="3"/>
            @foreach ([348, 394, 532, 578] as $x)
                <rect class="c-col" x="{{ $x }}" y="208" width="18" height="132" rx="4"/>
            @endforeach
            <rect class="c-door" x="446" y="256" width="48" height="84" rx="24"/>
            <rect class="c-ink" x="320" y="340" width="300" height="12" rx="3"/>
            <rect class="c-ink" x="306" y="352" width="328" height="12" rx="3"/>
            <circle class="c-accent" cx="470" cy="164" r="8"/>
        </g>
        <g class="c-tick rx-b" data-at="0.74" transform="translate(470 230)"><circle r="16"/><use href="#rx-i-check" x="-9" y="-9" width="18" height="18"/></g>
    </svg>
@elseif ($kind === 'shop')
    <svg viewBox="0 0 640 420" focusable="false">
        <g class="c-stall rx-b" data-at="0.05">
            <path class="c-accent" d="M24 250h170l-14-40H38z"/>
            <path class="c-awning" d="M24 250c14 18 28 18 42 0 14 18 28 18 42 0 14 18 28 18 42 0 14 18 28 18 44 0"/>
            <rect class="c-soft" x="34" y="262" width="150" height="92" rx="6"/>
            <rect class="c-ink-2" x="52" y="284" width="36" height="28" rx="5"/><rect class="c-ink-2" x="98" y="284" width="36" height="28" rx="5"/>
            <g class="c-person" transform="translate(150 300)"><circle cy="-6" r="12"/><path d="M-20 52c0-24 9-40 20-40s20 16 20 40z"/></g>
        </g>
        <g class="c-bubble rx-b" data-at="0.12" transform="translate(60 120)">
            <rect x="0" y="0" width="76" height="56" rx="20"/><use href="#rx-i-store" x="20" y="10" width="36" height="36"/>
        </g>
        <g class="c-pr rx-b" data-at="0.36" transform="translate(236 252)">
            <circle class="c-pr__halo" r="34"/><circle r="24"/>
            <use href="#rx-i-person" x="-12" y="-13" width="24" height="24"/>
            <rect x="-15" y="17" width="30" height="16" rx="8"/><text y="29" text-anchor="middle">PR</text>
        </g>
        <path class="c-route rx-b" data-at="0.46" d="M250 216 C 262 170, 270 158, 286 150"/>
        <g class="c-window rx-b" data-at="0.53">
            <rect class="c-card" x="290" y="40" width="330" height="320" rx="18"/>
            <path class="c-line" d="M290 82h330"/>
            <circle class="c-accent" cx="314" cy="61" r="6"/><circle class="c-ink-2" cx="334" cy="61" r="6"/><circle class="c-ink-2" cx="354" cy="61" r="6"/>
            <rect class="c-ink" x="314" y="102" width="150" height="16" rx="8"/>
            <rect class="c-ink-2" x="314" y="128" width="210" height="10" rx="5"/>
        </g>
        @foreach ([314, 416, 518] as $k => $x)
            <g class="c-product rx-b" data-at="{{ round((0.5 + $k * 0.04) * 1.2, 2) }}">
                <rect class="c-soft" x="{{ $x }}" y="160" width="86" height="94" rx="12"/>
                <rect class="c-ink-2" x="{{ $x + 10 }}" y="266" width="66" height="9" rx="4.5"/>
                <rect class="c-accent" x="{{ $x + 10 }}" y="284" width="40" height="18" rx="9"/>
            </g>
        @endforeach
        <g class="rx-b" data-at="0.7" transform="translate(578 106)"><circle class="c-accent" r="22"/><use href="#rx-i-cart" x="-12" y="-12" width="24" height="24" class="c-on-accent"/></g>
        <g class="c-tick rx-b" data-at="0.77" transform="translate(612 44)"><circle r="16"/><use href="#rx-i-check" x="-9" y="-9" width="18" height="18"/></g>
    </svg>
@elseif ($kind === 'code')
    <svg viewBox="0 0 640 420" focusable="false">
        <g class="c-bubble c-bubble--dark rx-b" data-at="0.07" transform="translate(30 330)">
            <rect x="0" y="0" width="76" height="56" rx="20"/><use href="#rx-i-code" x="20" y="10" width="36" height="36"/>
        </g>
        <g class="c-laptop rx-b" data-at="0.05">
            <rect class="c-screen" x="70" y="90" width="360" height="230" rx="14"/>
            <path class="c-base" d="M40 320h420l-26 26H66z"/>
        </g>
        <g class="c-pr c-pr--dark rx-b" data-at="0.36" transform="translate(445 378)">
            <circle r="22"/><use href="#rx-i-person" x="-11" y="-12" width="22" height="22"/>
        </g>
        @foreach ([[96, 120, 140, 'a'], [120, 146, 210, 'b'], [120, 172, 120, 'c'], [144, 198, 180, 'a'], [144, 224, 90, 'b'], [120, 250, 150, 'c'], [96, 276, 70, 'a']] as $k => [$x, $y, $w, $tone])
            <rect class="c-code c-code--{{ $tone }} rx-b" data-at="{{ round((0.4 + $k * 0.03) * 1.2, 2) }}" x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="10" rx="5"/>
        @endforeach
        <g class="c-phone rx-b" data-at="0.62">
            <rect class="c-phone__body" x="460" y="70" width="140" height="280" rx="26"/>
            <rect class="c-phone__screen" x="472" y="92" width="116" height="232" rx="14"/>
            <rect class="c-code c-code--b" x="486" y="112" width="70" height="10" rx="5"/>
            <rect class="c-phone__card" x="486" y="134" width="88" height="64" rx="10"/>
            <rect class="c-code c-code--a" x="486" y="212" width="88" height="10" rx="5"/>
            <rect class="c-code c-code--c" x="486" y="232" width="60" height="10" rx="5"/>
            <rect class="c-phone__btn" x="486" y="282" width="88" height="26" rx="13"/>
        </g>
        <g class="c-tick rx-b" data-at="0.77" transform="translate(596 74)"><circle r="16"/><use href="#rx-i-check" x="-9" y="-9" width="18" height="18"/></g>
    </svg>
@else
    <svg viewBox="0 0 640 420" focusable="false">
        @foreach ([150, 250, 370, 470] as $k => $x)
            <g class="c-learner rx-b" data-at="{{ round((0.03 + $k * 0.03) * 1.2, 2) }}" transform="translate({{ $x }} 372)"><circle cy="-30" r="18"/><path d="M-34 48c0-34 15-56 34-56s34 22 34 56z"/></g>
        @endforeach
        <g class="c-bubble rx-b" data-at="0.19" transform="translate(212 260)">
            <rect x="0" y="0" width="76" height="56" rx="20"/><use href="#rx-i-board" x="20" y="10" width="36" height="36"/>
        </g>
        <g class="c-pr rx-b" data-at="0.36" transform="translate(60 338)">
            <circle class="c-pr__halo" r="34"/><circle r="24"/>
            <use href="#rx-i-person" x="-12" y="-13" width="24" height="24"/>
            <rect x="-15" y="17" width="30" height="16" rx="8"/><text y="29" text-anchor="middle">PR</text>
        </g>
        <g class="rx-b" data-at="0.5">
            <rect class="c-card" x="110" y="30" width="420" height="230" rx="16"/>
            <path class="c-line" d="M140 220h360"/>
            <path class="c-ink" d="M318 260v34M290 314l28-20 28 20"/>
        </g>
        @foreach ([[160, 60], [220, 96], [280, 80], [340, 128], [400, 112], [460, 160]] as $k => [$x, $h])
            <rect class="c-bar {{ $k === 5 ? 'c-bar--top' : '' }} rx-b" data-at="{{ round((0.46 + $k * 0.025) * 1.2, 2) }}" x="{{ $x }}" y="{{ 220 - $h }}" width="34" height="{{ $h }}" rx="6"/>
        @endforeach
        <path class="c-route c-route--solid rx-b" data-at="0.72" d="M177 150 237 118 297 132 357 86 417 100 477 52"/>
        <g class="c-person c-person--trainer rx-b" data-at="0.53" transform="translate(576 300)"><circle cy="-40" r="16"/><path d="M-26 74c0-38 11-64 26-64s26 26 26 64z"/><path class="c-arm" d="M-14 -4-62 -52"/></g>
        <g class="c-gear rx-b" data-at="0.6" transform="translate(566 62)"><use href="#rx-i-gear" x="-34" y="-34" width="68" height="68"/></g>
        <g class="c-tick rx-b" data-at="0.79" transform="translate(526 36)"><circle r="16"/><use href="#rx-i-check" x="-9" y="-9" width="18" height="18"/></g>
    </svg>
@endif
