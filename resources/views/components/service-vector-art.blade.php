@props(['category' => '', 'icon' => 'sparkles'])

@php
    $scene = match (true) {
        $category === 'smart-ict-services' => 'ict',
        $category === 'smart-electrical-systems-automation-services' => 'electrical',
        $category === 'smart-infrastructure-services' => 'infrastructure',
        $category === 'smart-mechanical-automobile-services' => 'mechanical',
        $category === 'business-advisory-income-tax-services' => 'business',
        $category === 'language-services' => 'language',
        default => 'education',
    };
@endphp

<span @class(['service-vector-art', 'service-vector-art--'.$scene]) aria-hidden="true">
    <svg class="service-vector-art__scene" viewBox="0 0 240 132" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path class="service-vector-art__wash" d="M17 87C22 45 60 13 108 17c37 3 48 23 83 21 15-1 27-7 34-12v83H19c-2-7-3-14-2-22Z" />
        <circle class="service-vector-art__sun" cx="194" cy="30" r="12" />
        <path class="service-vector-art__orbit" d="M24 107c36-23 61-17 94-1 32 15 64 17 101-8" />

        @switch ($scene)
            @case('ict')
                <rect class="service-vector-art__panel" x="57" y="28" width="116" height="67" rx="9" />
                <rect class="service-vector-art__screen" x="65" y="36" width="100" height="51" rx="4" />
                <path class="service-vector-art__line" d="M89 105h52m-35-10-4 10m25-10 4 10" />
                <path class="service-vector-art__accent-line" d="m80 68 15-12 17 12 20-17" />
                <circle class="service-vector-art__node" cx="80" cy="68" r="3" /><circle class="service-vector-art__node" cx="95" cy="56" r="3" /><circle class="service-vector-art__node" cx="112" cy="68" r="3" /><circle class="service-vector-art__node" cx="132" cy="51" r="3" />
                <rect class="service-vector-art__float" x="171" y="54" width="37" height="29" rx="6" /><path class="service-vector-art__line" d="M180 64h18m-18 7h12" />
                @break
            @case('electrical')
                <circle class="service-vector-art__sun" cx="119" cy="59" r="25" />
                <path class="service-vector-art__ray" d="M119 18v-7m0 96v-7m-48-41h-8m120 0h-8m-89-34-6-6m78 78-6-6m0-66 6-6m-78 78 6-6" />
                <path class="service-vector-art__panel" d="m50 83 75-15 54 16-77 17-52-18Z" />
                <path class="service-vector-art__grid-line" d="m75 78 51 17m-28-21 4 31m25-36 4 31m-55-24 76-16" />
                <path class="service-vector-art__line" d="m105 101-8 13h47l-17-13" />
                <path class="service-vector-art__accent-line" d="m121 42-12 18h11l-5 15 17-22h-11l6-11Z" />
                @break
            @case('infrastructure')
                <path class="service-vector-art__building" d="M73 104V42l47-25 47 25v62H73Z" />
                <path class="service-vector-art__roof" d="m65 43 55-30 55 30" />
                <path class="service-vector-art__window" d="M86 51h15v15H86zm25 0h18v15h-18zm28 0h15v15h-15zM86 76h15v15H86zm25 0h18v28h-18zm28 0h15v15h-15z" />
                <path class="service-vector-art__line" d="M58 105h125m-106 7h88" />
                <path class="service-vector-art__accent-line" d="m40 68 18-10m-16 23 13-4" />
                @break
            @case('mechanical')
                <circle class="service-vector-art__gear" cx="118" cy="65" r="35" />
                <circle class="service-vector-art__gear-inner" cx="118" cy="65" r="23" />
                <circle class="service-vector-art__gear-core" cx="118" cy="65" r="9" />
                <path class="service-vector-art__line" d="M118 20v10m0 70v10m45-45h-10m-70 0H73m77-32-7 7m-50 50-7 7m64 0-7-7m-50-50-7-7" />
                <rect class="service-vector-art__float" x="161" y="26" width="34" height="26" rx="7" /><path class="service-vector-art__accent-line" d="m171 39 6 6 11-13" />
                @break
            @case('business')
                <rect class="service-vector-art__panel" x="60" y="24" width="121" height="80" rx="10" />
                <path class="service-vector-art__grid-line" d="M77 83h88m-88 10h88" />
                <rect class="service-vector-art__bar" x="83" y="62" width="15" height="21" rx="3" /><rect class="service-vector-art__bar" x="108" y="49" width="15" height="34" rx="3" /><rect class="service-vector-art__bar" x="133" y="39" width="15" height="44" rx="3" />
                <path class="service-vector-art__accent-line" d="m80 54 24-15 23 4 30-20" />
                <circle class="service-vector-art__float" cx="174" cy="35" r="15" /><path class="service-vector-art__line" d="M174 27v16m5-12c-2-3-10-3-10 1 0 6 11 2 11 7 0 4-8 5-12 2" />
                @break
            @case('language')
                <path class="service-vector-art__book" d="M58 37c25-8 44-4 61 9v58c-17-13-36-17-61-9V37Z" />
                <path class="service-vector-art__book-right" d="M119 46c17-13 36-17 61-9v58c-25-8-44-4-61 9V46Z" />
                <path class="service-vector-art__line" d="M119 46v58M72 53c14-3 26-1 36 5m-36 9c14-3 26-1 36 5m26-14c10-6 22-8 36-5m-36 20c10-6 22-8 36-5" />
                <path class="service-vector-art__float" d="M157 15h38a8 8 0 0 1 8 8v13a8 8 0 0 1-8 8h-13l-9 8v-8h-16a8 8 0 0 1-8-8V23a8 8 0 0 1 8-8Z" />
                <circle class="service-vector-art__dot" cx="166" cy="30" r="2" /><circle class="service-vector-art__dot" cx="177" cy="30" r="2" /><circle class="service-vector-art__dot" cx="188" cy="30" r="2" />
                @break
            @default
                <path class="service-vector-art__cap" d="m47 54 72-31 74 31-74 31-72-31Z" />
                <path class="service-vector-art__cap-base" d="M75 66v26c27 20 62 20 89 0V66l-45 19-44-19Z" />
                <path class="service-vector-art__accent-line" d="M192 54v32m0 0c-8 6-8 15 0 20 8-5 8-14 0-20Z" />
                <circle class="service-vector-art__dot" cx="119" cy="54" r="5" />
        @endswitch
    </svg>
    <span class="service-vector-art__stamp"><x-ui-icon :name="$icon" class="size-5" /></span>
</span>
