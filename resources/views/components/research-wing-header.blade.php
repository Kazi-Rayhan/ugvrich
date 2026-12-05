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
                <a href="{{ route(auth()->check() ? 'researcher.dashboard' : 'login') }}">{{ auth()->check() ? 'Researcher portal' : 'Sign in' }}</a>
                @if ($activeRoute !== 'research')
                    <a class="rw-button rw-primary" href="{{ route($joinRoute) }}">Join RICH</a>
                @endif
            </div>
        </div>
    </div>
    <div class="rw-wrap rw-nav-row">
        <a class="rw-brand" href="{{ route('research') }}">
            <img src="{{ asset('media/logo-mark.png') }}" alt="" width="54" height="54">
            <span><strong>UGV RICH · Research Wing</strong><small>Barishal, Bangladesh</small></span>
        </a>
        <nav class="rw-nav" aria-label="Research Wing">
            @foreach (config('research-wing.navigation') as $name => $label)
                <a href="{{ route($name) }}"
                    @class(['rw-nav-active' => $activeRoute === $name || str_starts_with($activeRoute, $name.'.') || ($name === 'research.funding' && $activeRoute === 'research.call')])
                    @if ($activeRoute === $name) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>
