{{--
 | The hand-off between two slides: a paper plane (the referral) flies across
 | the seam, drawing a dotted trail, while one slide gives way to the next.
 | resources/js/pr-story.js moves the plane along the path as the seam rises
 | up the screen; it is hidden without the scroll presentation.
 | $n: the seam's number, for a unique mask id and to alternate its direction.
--}}
@php
    $d = $n % 2
        ? 'M1060 150 C 820 150, 740 40, 520 70 S 200 170, -60 40'
        : 'M-60 150 C 180 150, 260 40, 480 70 S 800 170, 1060 40';
@endphp
<div class="rx-seam" data-rx-seam aria-hidden="true">
    <svg class="rx-seam__sky" viewBox="0 0 1000 200" preserveAspectRatio="none" focusable="false">
        <defs>
            <mask id="rx-seam-mask-{{ $n }}" maskUnits="userSpaceOnUse" x="-100" y="-20" width="1200" height="240">
                <path class="rx-seam__reveal" d="{{ $d }}" pathLength="100" data-rx-seam-reveal/>
            </mask>
        </defs>
        <path class="rx-seam__trail" d="{{ $d }}" mask="url(#rx-seam-mask-{{ $n }})" vector-effect="non-scaling-stroke" data-rx-seam-path/>
    </svg>
    <span class="rx-seam__plane" data-rx-seam-plane>
        <svg viewBox="0 0 40 32" focusable="false">
            <path class="rx-seam__wing" d="M2 3 38 16 2 29l7-13z"/>
            <path class="rx-seam__fold" d="M9 16h29L13 21z"/>
        </svg>
    </span>
</div>
