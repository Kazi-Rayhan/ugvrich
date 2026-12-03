@props(['title', 'label' => null, 'intro' => null])

<x-layouts.app :title="$title" :description="$intro">
    <div class="rw-page rw-section" lang="en">
        <div class="rw-wrap">
            <div class="rw-section-heading rw-inner-heading">
                @if ($label)
                    <p class="rw-kicker">{{ $label }}</p>
                @endif
                <h1>{{ $title }}</h1>
                @if ($intro)
                    <p class="rw-intro">{{ $intro }}</p>
                @endif
            </div>
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
