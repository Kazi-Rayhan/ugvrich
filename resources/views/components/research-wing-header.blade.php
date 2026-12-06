@php
    $activeRoute = str_replace('en.', '', request()->route()->getName());
    $joinRoute = auth()->check() ? 'researcher.dashboard' : 'researcher.register';
@endphp

<header class="rw-header" lang="en">
    <div class="rw-utility">
        <div class="rw-wrap rw-utility-inner">
            <a href="{{ route('home') }}"><span aria-hidden="true">←</span> UGV RICH main site</a>
            <div class="rw-utility-links">
                <a href="{{ route('research.policies') }}" @if ($activeRoute === 'research.policies') aria-current="page" @endif>Policies & Governance</a>
                <a class="rw-button rw-primary rw-join-link" href="{{ route($joinRoute) }}">
                    {{ auth()->check() ? 'Researcher portal' : 'Join RICH' }}
                    <x-ui-icon name="arrow-right" />
                </a>
            </div>
        </div>
    </div>
    <div class="rw-wrap rw-nav-row">
        <a class="rw-brand" href="{{ route('research') }}">
            <img src="{{ asset('media/logo-mark.png') }}" alt="" width="54" height="54">
            <span><strong>UGV RICH · Research Wing</strong><small>Barishal, Bangladesh</small></span>
        </a>
        <nav class="rw-nav" aria-label="Research Wing">
            @foreach (collect(config('research-wing.navigation'))->except(['research.funding', 'research.membership']) as $name => $label)
                <a href="{{ route($name) }}"
                    @class([
                        'rw-nav-active' => $activeRoute === $name || str_starts_with($activeRoute, $name.'.'),
                        'rw-nav-collaborate' => $name === 'research.collaborate',
                    ])
                    @if ($activeRoute === $name) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>
